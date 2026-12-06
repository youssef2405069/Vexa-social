<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
verifyCsrf();
header('Content-Type: application/json');
$myId = (int)$_SESSION['user_id'];
$postId = (int)($_POST['post_id'] ?? 0);
$post = getPostById($conn, $postId, $myId);
if (!$post) {
    http_response_code(404);
    echo json_encode(['error' => 'Post not found.']);
    exit();
}
$stmt = $conn->prepare('INSERT IGNORE INTO post_shares (user_id, post_id) VALUES (?, ?)');
$stmt->bind_param('ii', $myId, $postId);
$stmt->execute();
if ($stmt->affected_rows) sendNotification($conn, (int)$post['user_id'], $myId, 'share', $postId);
echo json_encode(['ok' => true]);
