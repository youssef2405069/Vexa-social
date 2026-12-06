<?php
// Add a comment to a post
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $post = getPostById($conn, (int)($_POST['post_id'] ?? 0), (int)$_SESSION['user_id']);
    if ($post) {
        try {
            addPostComment($conn, $post, (int)$_SESSION['user_id'], trim((string)($_POST['content'] ?? '')), (int)($_POST['parent_id'] ?? 0));
        } catch (InvalidArgumentException $error) {
            http_response_code(422);
            echo e($error->getMessage());
            exit;
        }
    }
}
redirectBack('pages/home.php');
