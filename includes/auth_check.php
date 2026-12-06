<?php
require_once __DIR__ . '/../config/config.php';
if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'auth/login.php'); exit;
}
if (isset($_SESSION['LAST_ACTIVITY']) && time() - $_SESSION['LAST_ACTIVITY'] > SESSION_TIMEOUT) {
    session_unset(); session_destroy();
    header('Location: ' . BASE_URL . 'auth/login.php?expired=1'); exit;
}
// Re-read access every request: deleted/suspended users and admin role changes take effect immediately.
$stmt = $conn->prepare('SELECT username, usertype_id, is_suspended FROM users WHERE id = ?');
$sessionId = (int)$_SESSION['user_id'];
$stmt->bind_param('i', $sessionId); $stmt->execute();
$currentUser = $stmt->get_result()->fetch_assoc();
if (!$currentUser || (int)$currentUser['is_suspended'] === 1) {
    session_unset(); session_destroy();
    header('Location: ' . BASE_URL . 'auth/login.php?disabled=1'); exit;
}
$_SESSION['username'] = $currentUser['username'];
$_SESSION['usertype'] = (int)$currentUser['usertype_id'];
$_SESSION['LAST_ACTIVITY'] = time();

if (!isAdmin() && basename($_SERVER['SCRIPT_NAME']) !== 'interests.php') {
    $stmt = $conn->prepare('SELECT 1 FROM user_interests WHERE user_id = ? LIMIT 1');
    $stmt->bind_param('i', $sessionId);
    $stmt->execute();
    if (!$stmt->get_result()->num_rows) {
        header('Location: ' . BASE_URL . 'pages/interests.php');
        exit();
    }
}
