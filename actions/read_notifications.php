<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
verifyCsrf();
header('Content-Type: application/json');
$myId = (int)$_SESSION['user_id'];
$through = max(0, (int)($_POST['through'] ?? 0));
$stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND id <= ?');
$stmt->bind_param('ii', $myId, $through);
$stmt->execute();
$stmt = $conn->prepare('SELECT COUNT(*) total FROM notifications WHERE user_id = ? AND is_read = 0');
$stmt->bind_param('i', $myId);
$stmt->execute();
echo json_encode(['unread' => (int)$stmt->get_result()->fetch_assoc()['total']]);
