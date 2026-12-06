<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$json = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
if ($json) header('Content-Type: application/json');

$myId = (int)$_SESSION['user_id'];
$postId = (int)($_POST['post_id'] ?? $_GET['post_id'] ?? 0);
$post = getPostById($conn, $postId, $myId);
if (!$post) {
    http_response_code(404);
    echo $json ? json_encode(['error' => 'Post not found.']) : 'Post not found.';
    exit();
}

$action = (string)($_POST['action'] ?? 'comments');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if ($action === 'like' || $action === 'save') {
        $table = $action === 'like' ? 'likes' : 'post_saves';
        $stmt = $conn->prepare("SELECT 1 FROM $table WHERE user_id = ? AND post_id = ?");
        $stmt->bind_param('ii', $myId, $postId);
        $stmt->execute();
        $adding = $stmt->get_result()->num_rows === 0;
        if ($adding) {
            $stmt = $conn->prepare("INSERT IGNORE INTO $table (user_id, post_id) VALUES (?, ?)");
        } else {
            $stmt = $conn->prepare("DELETE FROM $table WHERE user_id = ? AND post_id = ?");
        }
        $stmt->bind_param('ii', $myId, $postId);
        $stmt->execute();
        if ($action === 'like' && $adding && $stmt->affected_rows) {
            sendNotification($conn, (int)$post['user_id'], $myId, 'like', $postId);
        }
        $stmt = $conn->prepare('SELECT COUNT(*) total FROM likes WHERE post_id = ?');
        $stmt->bind_param('i', $postId);
        $stmt->execute();
        $data = ['active' => $adding, 'likes' => (int)$stmt->get_result()->fetch_assoc()['total']];
    } elseif ($action === 'comment') {
        $content = trim((string)($_POST['content'] ?? ''));
        try {
            $commentId = addPostComment($conn, $post, $myId, $content, (int)($_POST['parent_id'] ?? 0));
        } catch (InvalidArgumentException $error) {
            http_response_code(422);
            echo json_encode(['error' => $error->getMessage()]);
            exit;
        }
        $stmt = $conn->prepare(commentSelectSql() . ' WHERE c.id = ?');
        $stmt->bind_param('i', $commentId);
        $stmt->execute();
        $comment = $stmt->get_result()->fetch_assoc();
        $comment['can_delete'] = true;
        $comment['avatar_html'] = userAvatar($comment);
        $comment['time_label'] = timeAgo($comment['created_at']);
        $data = ['comment' => $comment];
    } elseif ($action === 'delete_comment') {
        $id = (int)($_POST['comment_id'] ?? 0);
        $admin = isAdmin() ? 1 : 0;
        $stmt = $conn->prepare('DELETE FROM comments WHERE id = ? AND post_id = ? AND (user_id = ? OR ? = 1)');
        $stmt->bind_param('iiii', $id, $postId, $myId, $admin);
        $stmt->execute();
        if (!$stmt->affected_rows) {
            http_response_code(403);
            echo json_encode(['error' => 'This comment cannot be removed.']);
            exit();
        }
        $data = ['ok' => true];
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Unknown interaction.']);
        exit();
    }
    $stmt = $conn->prepare('SELECT COUNT(*) total FROM comments WHERE post_id = ?');
    $stmt->bind_param('i', $postId);
    $stmt->execute();
    $data['comment_count'] = (int)$stmt->get_result()->fetch_assoc()['total'];
    if (!$json) redirectBack('pages/home.php');
    echo json_encode($data);
    exit();
}

$before = (int)($_GET['before'] ?? PHP_INT_MAX);
// Page main comments, then include complete reply trees for those roots.
$stmt = $conn->prepare(commentSelectSql() . ' WHERE c.post_id = ? AND c.parent_id IS NULL AND c.id < ? ORDER BY c.id DESC LIMIT 31');
$stmt->bind_param('ii', $postId, $before);
$stmt->execute();
$comments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$hasMore = count($comments) > 30;
if ($hasMore) array_pop($comments);
$next = $hasMore ? (int)end($comments)['id'] : null;
$included = array_fill_keys(array_column($comments, 'id'), true);
$stmt = $conn->prepare(commentSelectSql() . ' WHERE c.post_id = ? AND c.parent_id IS NOT NULL ORDER BY c.id ASC');
$stmt->bind_param('i', $postId);
$stmt->execute();
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $reply) {
    if (isset($included[$reply['parent_id']])) {
        $comments[] = $reply;
        $included[$reply['id']] = true;
    }
}
usort($comments, function ($a, $b) { return (int)$a['id'] <=> (int)$b['id']; });
foreach ($comments as &$comment) {
    $comment['can_delete'] = (int)$comment['user_id'] === $myId || isAdmin();
    $comment['avatar_html'] = userAvatar($comment);
    $comment['time_label'] = timeAgo($comment['created_at']);
}
unset($comment);
echo json_encode(['items' => $comments, 'next' => $next]);
