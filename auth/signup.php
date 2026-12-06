<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
if (isset($_SESSION['user_id'])) { header('Location: ' . BASE_URL . 'pages/home.php'); exit; }
$open = siteSetting($conn, 'registration_open', '1') === '1';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $userName = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if (!$open) $error = 'New registrations are currently paused.';
    elseif (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $userName)) $error = 'Choose a username of 3–50 letters, numbers or underscores.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $error = 'Enter a valid email of 100 characters or fewer.';
    elseif (strlen($password) < MIN_PASSWORD_LENGTH) $error = 'Password must be at least ' . MIN_PASSWORD_LENGTH . ' characters.';
    elseif ($password !== $confirm) $error = 'Passwords do not match.';
    else {
        $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->bind_param('ss', $userName, $email); $stmt->execute();
        if ($stmt->get_result()->num_rows) $error = 'That username or email is already registered.';
        else {
            $hash = password_hash($password, PASSWORD_DEFAULT); $role = USER_TYPE_USER;
            $stmt = $conn->prepare('INSERT INTO users (username,email,password,usertype_id) VALUES (?,?,?,?)');
            $stmt->bind_param('sssi', $userName, $email, $hash, $role); $stmt->execute();
            header('Location: ' . BASE_URL . 'auth/login.php?registered=1'); exit;
        }
    }
}
$pageTitle = 'Join Vexa'; include __DIR__ . '/../includes/header.php';
?>
<div class="auth-layout"><div class="auth-art"><span class="eyebrow">YOUR NEXT CHAPTER</span><h2>There's a community for every side of you.</h2><p>Create one account, discover the things you love and meet the people who love them too.</p></div><div class="auth-form"><span class="eyebrow">JOIN THE COMMUNITY</span><h2>Create an account</h2><p>Your social universe starts here.</p>
<?php if ($error) { ?><div class="error"><?php echo e($error); ?></div><?php } ?>
<?php if (!$open) { ?><div class="error">Registration is currently closed. Check back later.</div><?php } else { ?>
<form action="signup.php" method="POST"><?php echo csrfField(); ?><label>Username</label><input type="text" name="username" maxlength="50" minlength="3" pattern="[A-Za-z0-9_]{3,50}" autocomplete="username" value="<?php echo e($_POST['username'] ?? ''); ?>" required><label>Email address</label><input type="email" name="email" maxlength="100" autocomplete="email" value="<?php echo e($_POST['email'] ?? ''); ?>" required><label>Password</label><input type="password" name="password" minlength="<?php echo MIN_PASSWORD_LENGTH; ?>" autocomplete="new-password" required><label>Confirm password</label><input type="password" name="confirm_password" autocomplete="new-password" required><input type="submit" value="Join vexaA →"></form>
<?php } ?><p style="margin-top:24px">Already a member? <a href="login.php"><b>Log in</b></a></p></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
