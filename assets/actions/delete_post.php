<?php
// Delete a post. Only the owner of the post or the admin can do it (authorization, Lab 4)
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$deleted = false;
$sectionId = 0;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    verifyCsrf();
    $postId = (int)$_POST['post_id'];
    $post = getPostById($conn, $postId, $_SESSION['user_id']);

    if ($post != null && ($post['user_id'] == $_SESSION['user_id'] || isAdmin())) {
        $stmt = $conn->prepare("DELETE FROM posts WHERE id = ?");
        $stmt->bind_param("i", $postId);
        $stmt->execute();

        removeUpload($post['video_path']);
        removeUpload($post['image_path']);
        $deleted = true;
        $sectionId = $post['section_id'];
    }
}

// If we were on the page of the deleted post, that page does not exist any more
$back = isset($_POST['back']) ? $_POST['back'] : '';
if ($deleted && strpos($back, "pages/post.php") !== false) {
    header("Location: " . BASE_URL . "pages/section.php?id=" . $sectionId);
    exit;
}

redirectBack("pages/home.php");
