<?php
// Like / unlike a post (the same button does both)
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    verifyCsrf();
    $postId = (int)$_POST['post_id'];
    $userId = $_SESSION['user_id'];

    $post = getPostById($conn, $postId, $userId);
    if ($post != null) {
        $stmt = $conn->prepare("SELECT id FROM likes WHERE post_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $postId, $userId);
        $stmt->execute();

        $adding = $stmt->get_result()->num_rows === 0;
        if (!$adding) {
            $stmt = $conn->prepare("DELETE FROM likes WHERE post_id = ? AND user_id = ?");
        } else {
            $stmt = $conn->prepare("INSERT INTO likes (post_id, user_id) VALUES (?, ?)");
        }
        $stmt->bind_param("ii", $postId, $userId);
        $stmt->execute();
        if ($adding && $stmt->affected_rows > 0) {
            sendNotification($conn, (int)$post['user_id'], (int)$userId, 'like', $postId);
        }
    }
}

redirectBack("pages/home.php");
