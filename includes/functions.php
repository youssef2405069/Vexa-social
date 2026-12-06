<?php
require_once __DIR__ . '/../config/config.php';

function e($text) { return htmlspecialchars((string)($text ?? ''), ENT_QUOTES, 'UTF-8'); }
function isAdmin() { return isset($_SESSION['usertype']) && (int)$_SESSION['usertype'] === USER_TYPE_ADMIN; }
function redirectBack($fallbackPage) {
    $back = isset($_POST['back']) ? (string)$_POST['back'] : '';
    if (strpos($back, BASE_URL) === 0 && strpos($back, '//') !== 0 && !preg_match('/[\r\n]/', $back)) {
        header('Location: ' . $back);
    } else { header('Location: ' . BASE_URL . $fallbackPage); }
    exit;
}
function extractHashtags($text) {
    preg_match_all('/(?<!\w)#([A-Za-z0-9_]{1,50})/', $text, $matches);
    return array_values(array_unique(array_map('strtolower', $matches[1])));
}
function showContentWithHashtags($text, $sectionId) {
    $safe = e($text);
    $link = '<a href="' . BASE_URL . 'pages/section.php?id=' . (int)$sectionId . '&amp;tag=$1">#$1</a>';
    return preg_replace('/(?<![&\w])#([A-Za-z0-9_]{1,50})/', $link, $safe);
}
function getPostSelectSql() {
    return "SELECT posts.*, users.username, users.avatar_path, sections.name AS section_name,
            (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id) AS like_count,
            (SELECT COUNT(*) FROM comments WHERE comments.post_id = posts.id) AS comment_count,
            (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id AND likes.user_id = ?) AS liked_by_me
            FROM posts JOIN users ON posts.user_id = users.id JOIN sections ON posts.section_id = sections.id ";
}
function getPostById($conn, $postId, $myId) {
    $stmt = $conn->prepare(getPostSelectSql() . 'WHERE posts.id = ?');
    $stmt->bind_param('ii', $myId, $postId);
    $stmt->execute();
    $post = $stmt->get_result()->fetch_assoc() ?: null;
    if ($post && (int)$post['is_hidden'] === 1 && (int)$post['user_id'] !== (int)$myId && !isAdmin()) return null;
    return $post;
}
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf_token'];
}
function csrfField() { return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">'; }
function verifyCsrf() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['csrf_token']) ||
        !hash_equals(csrfToken(), (string)$_POST['csrf_token'])) {
        http_response_code(403);
        exit('Request rejected. Refresh the page and try again.');
    }
}
function setFlash($message, $type = 'success') { $_SESSION['flash'] = ['message' => $message, 'type' => $type]; }
function showFlash() {
    if (empty($_SESSION['flash'])) { return; }
    $flash = $_SESSION['flash']; unset($_SESSION['flash']);
    echo '<div class="notice ' . ($flash['type'] === 'error' ? 'notice-error' : 'notice-success') . '">' . e($flash['message']) . '</div>';
}
function siteSetting($conn, $key, $fallback = '') {
    static $cache = [];
    if (!$conn) { return $fallback; }
    if (!array_key_exists($key, $cache)) {
        $stmt = $conn->prepare('SELECT setting_value FROM platform_settings WHERE setting_key = ?');
        $stmt->bind_param('s', $key); $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $cache[$key] = $row ? $row['setting_value'] : null;
    }
    return $cache[$key] === null ? $fallback : $cache[$key];
}
function initials($name) { return strtoupper(substr((string)$name, 0, 2)); }
function userAvatar($user, $size = 'avatar') {
    $name = $user['username'] ?? 'User';
    if (!empty($user['avatar_path'])) {
        return '<span class="' . e($size) . ' avatar-photo"><img src="' . BASE_URL . e($user['avatar_path']) . '" alt=""></span>';
    }
    $palette = (int)($user['id'] ?? $user['user_id'] ?? 0) % 6;
    return '<span class="' . e($size) . ' avatar-color-' . $palette . '">' . e(initials($name)) . '</span>';
}
function timeAgo($date) {
    $seconds = max(0, time() - strtotime($date));
    if ($seconds < 60) return 'Just now';
    if ($seconds < 3600) return floor($seconds / 60) . 'm ago';
    if ($seconds < 86400) return floor($seconds / 3600) . 'h ago';
    if ($seconds < 604800) return floor($seconds / 86400) . 'd ago';
    return date('M j, Y', strtotime($date));
}
function removeUpload($path) {
    if (!$path) return;
    $file = basename($path);
    $full = UPLOAD_DIR . $file;
    if (is_file($full)) { @unlink($full); }
}
function deletePostMedia($conn, $id) {
    $stmt = $conn->prepare('SELECT image_path, video_path FROM posts WHERE id = ?');
    $stmt->bind_param('i', $id); $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) { removeUpload($row['image_path']); removeUpload($row['video_path']); }
}
function saveUpload($file, $kind) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The file could not be uploaded.');
    }
    $allowed = $kind === 'image'
        ? ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']
        : ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];
    $limit = $kind === 'image' ? 5 * 1024 * 1024 : MAX_VIDEO_SIZE;
    if ($file['size'] < 1 || $file['size'] > $limit) {
        throw new RuntimeException('File size exceeds the ' . ($kind === 'image' ? '5 MB' : '20 MB') . ' limit.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) throw new RuntimeException('Unsupported ' . $kind . ' format.');
    if ($kind === 'image' && !@getimagesize($file['tmp_name'])) {
        throw new RuntimeException('Invalid image file.');
    }
    $filename = $kind . '_' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        throw new RuntimeException('Upload folder is missing or not writable.');
    }
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
        throw new RuntimeException('Could not save the uploaded file.');
    }
    return UPLOAD_URL_PATH . $filename;
}
function syncPostHashtags($conn, $postId, $content) {
    $stmt = $conn->prepare('DELETE FROM post_hashtags WHERE post_id = ?');
    $stmt->bind_param('i', $postId); $stmt->execute();
    foreach (extractHashtags($content) as $tag) {
        $stmt = $conn->prepare('INSERT IGNORE INTO hashtags (tag) VALUES (?)');
        $stmt->bind_param('s', $tag); $stmt->execute();
        $stmt = $conn->prepare('SELECT id FROM hashtags WHERE tag = ?');
        $stmt->bind_param('s', $tag); $stmt->execute();
        $tagId = (int)$stmt->get_result()->fetch_assoc()['id'];
        $stmt = $conn->prepare('INSERT IGNORE INTO post_hashtags (post_id, hashtag_id) VALUES (?, ?)');
        $stmt->bind_param('ii', $postId, $tagId); $stmt->execute();
    }
}

function sendNotification($conn, $recipientId, $actorId, $kind, $postId = null, $sectionId = null) {
    if ((int)$recipientId <= 0 || (int)$recipientId === (int)$actorId) return;
    $stmt = $conn->prepare('INSERT INTO notifications (user_id,actor_id,post_id,section_id,event_type) VALUES (?,?,?,?,?)');
    $stmt->bind_param('iiiis', $recipientId, $actorId, $postId, $sectionId, $kind);
    $stmt->execute();
}

function socialIcon($name) {
    $paths = [
        'bookmark' => 'M6 3h12v18l-6-4-6 4Z',
        'user' => 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M4 21v-2a8 8 0 0 1 16 0v2',
        'interests' => 'M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8',
        'heart' => 'M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8',
        'comment' => 'M21 11a9 9 0 0 1-9 9 10 10 0 0 1-4-.8L3 21l1.8-5A9 9 0 1 1 21 11',
        'share' => 'M14 3l7 6-7 6V10C6 10 4 15 3 20 2 9 6 5 14 5Z',
        'repost' => 'M4 8h14l-4-4 M18 8V4 M20 16H6l4 4 M6 16v4',
        'shield' => 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z',
        'logout' => 'M9 21H5V3h4 M12 12h10 M17 7l5 5-5 5',
        'home' => 'M3 10 12 3l9 7v10H3Z M9 20v-7h6v7',
        'video' => 'M5 3h14v18H5Z M10 8l6 4-6 4Z',
        'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M16 3a4 4 0 0 1 0 8 M22 21v-2a4 4 0 0 0-3-4 M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
        'search' => 'M21 21l-5-5 M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0',
        'bell' => 'M6 9a6 6 0 0 1 12 0v6l2 3H4l2-3Z M10 21h4',
        'plus' => 'M12 5v14 M5 12h14',
        'moon' => 'M21 13A9 9 0 0 1 11 3a7 7 0 1 0 10 10Z',
        'sun' => 'M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M12 1v3 M12 20v3 M1 12h3 M20 12h3 M4 4l2 2 M18 18l2 2 M4 20l2-2 M18 6l2-2',
        'sparkles' => 'M12 3l2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5Z',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . ($paths[$name] ?? $paths['sparkles']) . '"/></svg>';
}


// Shared by normal forms and inline comments so both paths validate replies.
function commentSelectSql() {
    return 'SELECT c.id, c.post_id, c.parent_id, c.user_id, c.content, c.created_at,
        u.username, u.avatar_path, pu.username AS parent_username
        FROM comments c JOIN users u ON u.id = c.user_id
        LEFT JOIN comments pc ON pc.id = c.parent_id
        LEFT JOIN users pu ON pu.id = pc.user_id';
}

function addPostComment($conn, $post, $userId, $content, $parentId = null) {
    if ($content === '' || mb_strlen($content, 'UTF-8') > MAX_COMMENT_LENGTH) {
        throw new InvalidArgumentException('Write a comment of up to ' . MAX_COMMENT_LENGTH . ' characters.');
    }
    $postId = (int)$post['id'];
    $parentId = $parentId > 0 ? (int)$parentId : null;
    $conn->begin_transaction();
    try {
        $parent = null;
        if ($parentId !== null) {
            $stmt = $conn->prepare('SELECT user_id FROM comments WHERE id = ? AND post_id = ? FOR UPDATE');
            $stmt->bind_param('ii', $parentId, $postId);
            $stmt->execute();
            $parent = $stmt->get_result()->fetch_assoc();
            if (!$parent) throw new InvalidArgumentException('That comment is no longer available. Comment on the post or choose another reply.');
        }
        $stmt = $conn->prepare('INSERT INTO comments (post_id, user_id, content, parent_id) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('iisi', $postId, $userId, $content, $parentId);
        $stmt->execute();
        $id = (int)$conn->insert_id;
        if ($parent) {
            sendNotification($conn, (int)$parent['user_id'], $userId, 'reply', $postId);
        }
        if (!$parent || (int)$parent['user_id'] !== (int)$post['user_id']) {
            sendNotification($conn, (int)$post['user_id'], $userId, 'comment', $postId);
        }
        $conn->commit();
        return $id;
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}
