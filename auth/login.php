<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
if (isset($_SESSION['user_id'])) { header('Location: ' . BASE_URL . 'pages/home.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $userName = trim((string)($_POST['username'] ?? ''));
    $userPass = (string)($_POST['password'] ?? '');
    $stmt = $conn->prepare('SELECT id, username, password, usertype_id, is_suspended FROM users WHERE username = ?');
    $stmt->bind_param('s', $userName); $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user && (int)$user['is_suspended'] === 0 && password_verify($userPass, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['usertype'] = (int)$user['usertype_id'];
        $_SESSION['LAST_ACTIVITY'] = time();
        if (isAdmin()) {
            $destination = 'admin/index.php';
        } else {
            $stmt = $conn->prepare('SELECT 1 FROM user_interests WHERE user_id = ? LIMIT 1');
            $stmt->bind_param('i', $_SESSION['user_id']);
            $stmt->execute();
            $destination = $stmt->get_result()->num_rows ? 'pages/home.php' : 'pages/interests.php';
        }
        header('Location: ' . BASE_URL . $destination); exit;
    }
    $error = 'Incorrect username or password.';
}
$pageTitle = 'Log in'; include __DIR__ . '/../includes/header.php';
?>
<div class="auth-layout"><div class="auth-art"><span class="eyebrow">WELCOME BACK</span><h2>Your world is right where you left it.</h2><p>Good conversations. Fresh perspectives. Your favorite communities are waiting.</p></div><div class="auth-form"><span class="eyebrow">MEMBER ACCESS</span><h2>Log in to Vexa</h2><p>Continue exploring everything you're into.</p>
<?php if (isset($_GET['registered'])) { ?><div class="success">Account created. You're ready to log in.</div><?php } ?><?php if (isset($_GET['disabled'])) { ?><div class="error">This account is unavailable. Contact an administrator.</div><?php } ?><?php if (isset($_GET['expired'])) { ?><div class="error">Your session expired. Please log in again.</div><?php } ?><?php if ($error) { ?><div class="error"><?php echo e($error); ?></div><?php } ?>
<form action="login.php" method="POST"><?php echo csrfField(); ?><label for="username">Username</label><input id="username" type="text" name="username" autocomplete="username" required autofocus value="<?php echo e($_POST['username'] ?? ''); ?>"><label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required><input type="submit" value="Log in →"></form><p style="margin-top:24px">New to Vexa? <a href="signup.php"><b>Create an account</b></a></p></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
