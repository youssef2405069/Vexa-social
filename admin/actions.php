<?php
require_once __DIR__ . '/_bootstrap.php';
verifyCsrf();
$action = (string)($_POST['action'] ?? '');
$target = 'index.php';
$positive = '';
$error = '';
try {
    switch ($action) {
        case 'create_user':
        case 'save_user':
            $target = 'users.php';
            $id = (int)($_POST['id'] ?? 0);
            $username = trim((string)($_POST['username'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $bio = trim((string)($_POST['bio'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $role = (int)($_POST['role'] ?? USER_TYPE_USER);
            if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) throw new RuntimeException('Username must be 3–50 letters, numbers or underscores.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) throw new RuntimeException('Enter a valid email address.');
            if (strlen($bio) > 255) throw new RuntimeException('Bio must be 255 characters or fewer.');
            if (!in_array($role, [USER_TYPE_ADMIN, USER_TYPE_USER], true)) throw new RuntimeException('Invalid account role.');
            if ($password !== '' && strlen($password) < MIN_PASSWORD_LENGTH) throw new RuntimeException('Password is too short.');
            $stmt = $conn->prepare('SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ?');
            $stmt->bind_param('ssi', $username, $email, $id); $stmt->execute();
            if ($stmt->get_result()->num_rows) throw new RuntimeException('That username or email is already in use.');
            if ($id > 0) {
                $stmt = $conn->prepare('SELECT id, usertype_id, is_suspended FROM users WHERE id = ?');
                $stmt->bind_param('i', $id); $stmt->execute(); $old = $stmt->get_result()->fetch_assoc();
                if (!$old) throw new RuntimeException('User no longer exists.');
                if ($id === (int)$_SESSION['user_id'] && $role !== USER_TYPE_ADMIN) throw new RuntimeException('You cannot remove your own admin role.');
                if ((int)$old['usertype_id'] === USER_TYPE_ADMIN && $role !== USER_TYPE_ADMIN && (int)$old['is_suspended'] === 0) {
                    $admins = (int)$conn->query('SELECT COUNT(*) total FROM users WHERE usertype_id = 1 AND is_suspended = 0')->fetch_assoc()['total'];
                    if ($admins < 2) throw new RuntimeException('At least one administrator must remain.');
                }
                $stmt = $conn->prepare('UPDATE users SET username = ?, email = ?, bio = ?, usertype_id = ? WHERE id = ?');
                $stmt->bind_param('sssii', $username, $email, $bio, $role, $id); $stmt->execute();
                if ($password !== '') { $hash = password_hash($password, PASSWORD_DEFAULT); $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?'); $stmt->bind_param('si', $hash, $id); $stmt->execute(); }
                if ($id === (int)$_SESSION['user_id']) { $_SESSION['username'] = $username; $_SESSION['usertype'] = $role; }
                $positive = 'Member updated.';
            } else {
                if (strlen($password) < MIN_PASSWORD_LENGTH) throw new RuntimeException('New users need a password of at least ' . MIN_PASSWORD_LENGTH . ' characters.');
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('INSERT INTO users (username,email,bio,password,usertype_id) VALUES (?,?,?,?,?)');
                $stmt->bind_param('ssssi', $username, $email, $bio, $hash, $role); $stmt->execute();
                $positive = 'New member created.';
            }
            break;
        case 'toggle_user_suspension':
            $target = 'users.php'; $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0 || $id === (int)$_SESSION['user_id']) throw new RuntimeException('You cannot suspend your own account.');
            $stmt = $conn->prepare('SELECT usertype_id, is_suspended FROM users WHERE id = ?');
            $stmt->bind_param('i', $id); $stmt->execute(); $member = $stmt->get_result()->fetch_assoc();
            if (!$member) throw new RuntimeException('User not found.');
            $new = (int)$member['is_suspended'] === 1 ? 0 : 1;
            if ($new === 1 && (int)$member['usertype_id'] === USER_TYPE_ADMIN) {
                $activeAdmins = (int)$conn->query('SELECT COUNT(*) total FROM users WHERE usertype_id = 1 AND is_suspended = 0 AND is_suspended = 0')->fetch_assoc()['total'];
                if ($activeAdmins < 2) throw new RuntimeException('You cannot suspend the last active administrator.');
            }
            $stmt = $conn->prepare('UPDATE users SET is_suspended = ? WHERE id = ?');
            $stmt->bind_param('ii', $new, $id); $stmt->execute();
            $positive = $new ? 'Member suspended. Their session will be ended.' : 'Member reactivated.';
            break;
        case 'delete_user':
            $target = 'users.php'; $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0 || $id === (int)$_SESSION['user_id']) throw new RuntimeException('You cannot delete your own account from the admin panel.');
            $stmt = $conn->prepare('SELECT avatar_path, usertype_id, is_suspended FROM users WHERE id = ?');
            $stmt->bind_param('i', $id); $stmt->execute(); $user = $stmt->get_result()->fetch_assoc();
            if (!$user) throw new RuntimeException('User not found.');
            if ((int)$user['usertype_id'] === USER_TYPE_ADMIN && (int)$user['is_suspended'] === 0) {
                $admins = (int)$conn->query('SELECT COUNT(*) total FROM users WHERE usertype_id = 1 AND is_suspended = 0')->fetch_assoc()['total'];
                if ($admins < 2) throw new RuntimeException('Cannot delete the last administrator.');
            }
            $stmt = $conn->prepare('SELECT image_path, video_path FROM posts WHERE user_id = ?');
            $stmt->bind_param('i', $id); $stmt->execute(); $media = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
            $stmt->bind_param('i', $id); $stmt->execute();
            foreach ($media as $item) { removeUpload($item['image_path']); removeUpload($item['video_path']); }
            removeUpload($user['avatar_path']); $positive = 'Member and associated content deleted.';
            break;
        case 'save_section':
            $target = 'sections.php'; $id = (int)($_POST['id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? '')); $description = trim((string)($_POST['description'] ?? ''));
            if (strlen($name) < 2 || strlen($name) > 50 || strlen($description) > 255) throw new RuntimeException('Name must be 2–50 characters and description at most 255.');
            if ($id > 0) {
                $stmt = $conn->prepare('UPDATE sections SET name = ?, description = ? WHERE id = ?');
                $stmt->bind_param('ssi', $name, $description, $id); $stmt->execute();
                $positive = 'Community updated.';
            } else {
                $stmt = $conn->prepare('INSERT INTO sections (name,description) VALUES (?,?)');
                $stmt->bind_param('ss', $name, $description); $stmt->execute();
                $positive = 'Community created. You can now add custom fields.';
            }
            break;
        case 'delete_section':
            $target = 'sections.php'; $id = (int)($_POST['id'] ?? 0);
            $stmt = $conn->prepare('SELECT COUNT(*) total FROM posts WHERE section_id = ?');
            $stmt->bind_param('i', $id); $stmt->execute();
            if ((int)$stmt->get_result()->fetch_assoc()['total'] > 0) throw new RuntimeException('Remove or move this community’s posts before deleting it.');
            $stmt = $conn->prepare('DELETE FROM sections WHERE id = ?');
            $stmt->bind_param('i', $id); $stmt->execute(); $positive = 'Community deleted.';
            break;
        case 'add_attribute':
            $target = 'sections.php'; $id = (int)($_POST['section_id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            if (strlen($name) < 2 || strlen($name) > 50) throw new RuntimeException('Field name must contain 2–50 characters.');
            $stmt = $conn->prepare('SELECT id FROM sections WHERE id = ?');
            $stmt->bind_param('i', $id); $stmt->execute();
            if (!$stmt->get_result()->num_rows) throw new RuntimeException('Community no longer exists.');
            $stmt = $conn->prepare('SELECT id FROM section_attributes WHERE section_id = ? AND name = ?');
            $stmt->bind_param('is', $id, $name); $stmt->execute();
            if ($stmt->get_result()->num_rows) throw new RuntimeException('That field already exists in this community.');
            $stmt = $conn->prepare('INSERT INTO section_attributes (section_id,name) VALUES (?,?)');
            $stmt->bind_param('is', $id, $name); $stmt->execute(); $positive = 'New community field added.';
            break;
        case 'delete_attribute':
            $target = 'sections.php'; $id = (int)($_POST['id'] ?? 0);
            $stmt = $conn->prepare('DELETE FROM section_attributes WHERE id = ?');
            $stmt->bind_param('i', $id); $stmt->execute(); $positive = 'Custom field removed from the community.';
            break;
        case 'save_post':
            $target = 'posts.php'; $id = (int)($_POST['id'] ?? 0);
            $content = trim((string)($_POST['content'] ?? ''));
            $sectionId = (int)($_POST['section_id'] ?? 0);
            if (!$id || strlen($content) > MAX_POST_LENGTH) throw new RuntimeException('Invalid post or text exceeds ' . MAX_POST_LENGTH . ' characters.');
            $stmt = $conn->prepare('SELECT section_id, image_path, video_path FROM posts WHERE id = ?');
            $stmt->bind_param('i', $id); $stmt->execute(); $old = $stmt->get_result()->fetch_assoc();
            if (!$old) throw new RuntimeException('Post no longer exists.');
            if (!$content && !$old['image_path'] && !$old['video_path']) throw new RuntimeException('A post must contain text or media.');
            $stmt = $conn->prepare('SELECT id FROM sections WHERE id = ?');
            $stmt->bind_param('i', $sectionId); $stmt->execute();
            if (!$stmt->get_result()->num_rows) throw new RuntimeException('Choose an existing community.');
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare('UPDATE posts SET content = ?, section_id = ? WHERE id = ?');
                $stmt->bind_param('sii', $content, $sectionId, $id); $stmt->execute();
                if ((int)$old['section_id'] !== $sectionId) {
                    $stmt = $conn->prepare('DELETE FROM post_attribute_values WHERE post_id = ?');
                    $stmt->bind_param('i', $id); $stmt->execute();
                }
                syncPostHashtags($conn, $id, $content);
                $conn->commit();
            } catch (Throwable $exception) { $conn->rollback(); throw $exception; }
            $positive = 'Post updated.';
            break;
        case 'toggle_post_visibility':
            $target = 'posts.php'; $id = (int)($_POST['id'] ?? 0);
            $stmt = $conn->prepare('UPDATE posts SET is_hidden = IF(is_hidden = 1, 0, 1) WHERE id = ?');
            $stmt->bind_param('i', $id); $stmt->execute();
            $positive = 'Post visibility updated.';
            break;
        case 'delete_post':
            $target = 'posts.php'; $id = (int)($_POST['id'] ?? 0);
            $stmt = $conn->prepare('SELECT image_path, video_path FROM posts WHERE id = ?');
            $stmt->bind_param('i', $id); $stmt->execute(); $old = $stmt->get_result()->fetch_assoc();
            if (!$old) throw new RuntimeException('Post no longer exists.');
            $stmt = $conn->prepare('DELETE FROM posts WHERE id = ?');
            $stmt->bind_param('i', $id); $stmt->execute();
            removeUpload($old['image_path']); removeUpload($old['video_path']); $positive = 'Post deleted.';
            break;
        case 'save_comment':
            $target = 'comments.php'; $id = (int)($_POST['id'] ?? 0);
            $content = trim((string)($_POST['content'] ?? ''));
            if (!$id || !$content || strlen($content) > MAX_COMMENT_LENGTH) throw new RuntimeException('Comment must be 1–500 characters.');
            $stmt = $conn->prepare('UPDATE comments SET content = ? WHERE id = ?');
            $stmt->bind_param('si', $content, $id); $stmt->execute(); $positive = 'Comment updated.';
            break;
        case 'delete_comment':
            $target = 'comments.php'; $id = (int)($_POST['id'] ?? 0);
            $stmt = $conn->prepare('DELETE FROM comments WHERE id = ?');
            $stmt->bind_param('i', $id); $stmt->execute(); $positive = 'Comment removed.';
            break;
        case 'save_settings':
            $target = 'settings.php';
            $settings = [
                'site_tagline' => substr(trim((string)($_POST['site_tagline'] ?? '')), 0, 180),
                'site_announcement' => substr(trim((string)($_POST['site_announcement'] ?? '')), 0, 250),
                'registration_open' => isset($_POST['registration_open']) ? '1' : '0',
                'posting_open' => isset($_POST['posting_open']) ? '1' : '0'
            ];
            foreach ($settings as $key => $value) {
                $stmt = $conn->prepare('INSERT INTO platform_settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                $stmt->bind_param('ss', $key, $value); $stmt->execute();
            }
            $positive = 'Platform settings updated.';
            break;
        default: throw new RuntimeException('Unknown management action.');
    }
} catch (Throwable $exception) {
    $error = $exception instanceof RuntimeException ? $exception->getMessage() : 'Action could not be completed. Check for duplicate names or missing database tables.';
}
setFlash($error ?: $positive, $error ? 'error' : 'success');
header('Location: ' . BASE_URL . 'admin/' . $target);
exit;
