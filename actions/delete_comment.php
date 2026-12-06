<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
verifyCsrf();
$id = (int)($_POST['comment_id'] ?? 0);
$stmt = $conn->prepare('DELETE FROM comments WHERE id = ? AND (user_id = ? OR ? = 1)');
$me = (int)$_SESSION['user_id']; $admin = isAdmin() ? 1 : 0;
$stmt->bind_param('iii', $id, $me, $admin); $stmt->execute();
redirectBack('pages/home.php');
