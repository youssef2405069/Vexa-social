<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
verifyCsrf();

$followerId = (int)$_SESSION['user_id'];
$followedId = (int)($_POST['followed_id'] ?? 0);
$action = (string)($_POST['follow_action'] ?? '');
if ($followedId < 1 || $followerId === $followedId || !in_array($action, ['follow', 'unfollow'], true)) {
    setFlash('Please refresh the page and choose a valid member.', 'error');
    redirectBack('pages/explore.php');
}

$conn->begin_transaction();
try {
    $stmt = $conn->prepare('SELECT id, is_suspended FROM users WHERE id IN (?, ?) ORDER BY id FOR UPDATE');
    $stmt->bind_param('ii', $followerId, $followedId);
    $stmt->execute();
    $users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $target = null;
    foreach ($users as $user) {
        if ((int)$user['id'] === $followedId) $target = $user;
    }
    if (count($users) !== 2 || !$target || ($action === 'follow' && (int)$target['is_suspended'] === 1)) {
        $conn->rollback();
        setFlash('This member is unavailable.', 'error');
        redirectBack('pages/explore.php');
    }
    if ($action === 'follow') {
        $stmt = $conn->prepare('INSERT INTO follows (follower_id, followed_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE id = id');
    } else {
        $stmt = $conn->prepare('DELETE FROM follows WHERE follower_id = ? AND followed_id = ?');
    }
    $stmt->bind_param('ii', $followerId, $followedId);
    $stmt->execute();
    if ($action === 'follow' && $stmt->affected_rows === 1) {
        sendNotification($conn, $followedId, $followerId, 'follow');
    }
    $conn->commit();
} catch (Throwable $ex) {
    $conn->rollback();
    setFlash('Could not update following. Please try again.', 'error');
}
redirectBack('pages/home.php');
