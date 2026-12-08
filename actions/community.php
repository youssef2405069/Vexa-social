<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
verifyCsrf();
$myId = (int)$_SESSION['user_id'];
$sectionId = (int)($_POST['section_id'] ?? 0);
$stmt = $conn->prepare('SELECT id FROM sections WHERE id = ?');
$stmt->bind_param('i', $sectionId);
$stmt->execute();
if (!$stmt->get_result()->num_rows) {
    http_response_code(404);
    exit('Community not found.');
}
if (($_POST['membership'] ?? '') === 'leave') {
    $stmt = $conn->prepare('DELETE FROM community_members WHERE user_id = ? AND section_id = ?');
} else {
    $stmt = $conn->prepare('INSERT IGNORE INTO community_members (user_id, section_id) VALUES (?, ?)');
}
$stmt->bind_param('ii', $myId, $sectionId);
$stmt->execute();
redirectBack('pages/communities.php');
