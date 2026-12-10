<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
$myId = (int)$_SESSION['user_id']; $error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $bio = trim((string)($_POST['bio'] ?? ''));
    $name = trim((string)($_POST['display_name'] ?? ''));
    $favorites = trim((string)($_POST['favorites'] ?? ''));
    $newPassword = (string)($_POST['new_password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $error = 'Enter a valid email.';
    elseif (strlen($name) > 80 || strlen($favorites) > 200) $error = 'Name or favorites are too long.';
    elseif (strlen($bio) > 255) $error = 'Bio must be 255 characters or fewer.';
    elseif ($newPassword !== '' && strlen($newPassword) < MIN_PASSWORD_LENGTH) $error = 'The new password is too short.';
    else {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $stmt->bind_param('si', $email, $myId); $stmt->execute();
        if ($stmt->get_result()->num_rows) $error = 'That email is already used.';
    }
    if (!$error) {
        $avatarPath = null;
        try {
            $avatarPath = saveUpload($_FILES['avatar'] ?? null, 'image');
            $stmt = $conn->prepare('SELECT avatar_path FROM users WHERE id = ?');
            $stmt->bind_param('i', $myId); $stmt->execute(); $old = $stmt->get_result()->fetch_assoc()['avatar_path'];
            $stmt = $conn->prepare('UPDATE users SET email = ?, bio = ?, display_name = ?, favorites = ? WHERE id = ?');
            $stmt->bind_param('ssssi', $email, $bio, $name, $favorites, $myId); $stmt->execute();
            if ($avatarPath) { $stmt = $conn->prepare('UPDATE users SET avatar_path = ? WHERE id = ?'); $stmt->bind_param('si', $avatarPath, $myId); $stmt->execute(); removeUpload($old); }
            if ($newPassword !== '') { $hash = password_hash($newPassword, PASSWORD_DEFAULT); $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?'); $stmt->bind_param('si', $hash, $myId); $stmt->execute(); }
            $success = 'Your profile has been updated.';
        } catch (Throwable $ex) { removeUpload($avatarPath); $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Could not save profile changes.'; }
    }
}
$stmt = $conn->prepare('SELECT id, username, email, display_name, favorites, bio, avatar_path FROM users WHERE id = ?');
$stmt->bind_param('i', $myId); $stmt->execute(); $user = $stmt->get_result()->fetch_assoc();
$pageTitle = 'Edit profile'; include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow"><span class="eyebrow">YOUR SPACE, YOUR WAY</span><h2>Profile settings</h2><p class="muted">Tell the community a little about yourself.</p><?php if ($error) { ?><div class="error"><?php echo e($error); ?></div><?php } ?><?php if ($success) { ?><div class="success"><?php echo e($success); ?></div><?php } ?>
<div style="display:flex;align-items:center;gap:14px;padding:12px 0"><?php echo userAvatar($user,'avatar-lg'); ?><div><b><?php echo e($user['username']); ?></b><div class="muted">Your public identity</div></div></div>
<form method="POST" action="edit_profile.php" enctype="multipart/form-data"><?php echo csrfField(); ?><label>Display name</label><input name="display_name" maxlength="80" value="<?php echo e($user['display_name']); ?>"><label>Currently into</label><input name="favorites" maxlength="200" value="<?php echo e($user['favorites']); ?>"><a href="interests.php">Update your interests →</a><label>Email address</label><input type="email" maxlength="100" name="email" required value="<?php echo e($user['email']); ?>"><label>About you</label><textarea name="bio" maxlength="255" rows="4" placeholder="Your story in a few words..."><?php echo e($user['bio']); ?></textarea><label>Profile picture <span class="muted">(JPG, PNG, WebP; 5 MB)</span></label><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"><div class="divider"></div><h3>Security</h3><label>New password <span class="muted">(leave blank to keep current password)</span></label><input type="password" name="new_password" autocomplete="new-password"><div class="form-actions"><button type="submit">Save profile</button><a class="button button-ghost" href="profile.php">Back to profile</a></div></form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
