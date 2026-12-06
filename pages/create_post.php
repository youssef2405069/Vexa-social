<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Post.php';
$sectionId = (int)($_POST['section_id'] ?? $_GET['section_id'] ?? 0);
$sections = $conn->query('SELECT id, name FROM sections ORDER BY name')->fetch_all(MYSQLI_ASSOC);
if (!$sectionId && $sections) $sectionId = (int)$sections[0]['id'];
$stmt = $conn->prepare('SELECT id, name, description FROM sections WHERE id = ?');
$stmt->bind_param('i', $sectionId); $stmt->execute();
$section = $stmt->get_result()->fetch_assoc();
if (!$section) { header('Location: ' . BASE_URL . 'pages/explore.php'); exit; }
$stmt = $conn->prepare('SELECT id, name FROM section_attributes WHERE section_id = ? ORDER BY id');
$stmt->bind_param('i', $sectionId); $stmt->execute();
$attributes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$allAttributes = $conn->query('SELECT id, section_id, name FROM section_attributes ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$error = '';
$postingOpen = siteSetting($conn, 'posting_open', '1') === '1';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $content = trim((string)($_POST['content'] ?? ''));
    $title = trim((string)($_POST['title'] ?? ''));
    if (!$postingOpen && !isAdmin()) $error = 'Posting is temporarily paused by the administrator.';
    elseif ($title === '' || preg_match_all('/./us', $title) > 300) $error = 'Add a title of up to 300 characters.';
    elseif (strlen($content) > MAX_POST_LENGTH) $error = 'Text is too long (maximum ' . MAX_POST_LENGTH . ' characters).';
    
    if ($error === '') {
        $imagePath = null; $videoPath = null;
        try {
            $imagePath = saveUpload($_FILES['image'] ?? null, 'image');
            $videoPath = saveUpload($_FILES['video'] ?? null, 'video');
            $conn->begin_transaction();
            $post = new Post((int)$_SESSION['user_id'], $sectionId, $content, $videoPath);
            $postId = $post->save($conn);
            $stmt = $conn->prepare('UPDATE posts SET title = ? WHERE id = ?');
            $stmt->bind_param('si', $title, $postId);
            $stmt->execute();
            if ($imagePath !== null) {
                $stmt = $conn->prepare('UPDATE posts SET image_path = ? WHERE id = ?');
                $stmt->bind_param('si', $imagePath, $postId); $stmt->execute();
            }
            $post->saveHashtags($conn, $postId);
            $values = [];
            foreach ($attributes as $attr) {
                $value = trim((string)($_POST['attr_' . $attr['id']] ?? ''));
                if ($value !== '') $values[$attr['id']] = substr($value, 0, 255);
            }
            $post->saveAttributes($conn, $postId, $values);
            $conn->commit();
            setFlash('Your post is live!');
            if (isset($_GET['embed'])) {
                echo '<script>window.parent.postMessage({type:"vexa-post-created"}, window.location.origin);</script>';
                exit();
            }
            header('Location: ' . BASE_URL . 'pages/post.php?id=' . $postId); exit;
        } catch (Throwable $ex) {
            $conn->rollback(); removeUpload($imagePath); removeUpload($videoPath);
            $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Could not publish. Check your database and try again.';
        }
    }
}
$pageTitle = 'Create post'; include __DIR__ . '/../includes/header.php';
?>
<div class="card rev-compose" data-compose-page>
    <header class="compose-heading"><h2>Create Post</h2><button type="button" data-compose-close class="compose-close" aria-label="Close Create Post">×</button></header>
    <?php if ($error) { ?><div class="error" role="alert"><?php echo e($error); ?></div><?php } ?>
    <?php if (!$postingOpen && !isAdmin()) { ?><div class="notice notice-error">Posting has been paused by the administrator.</div><?php } else { ?>
    <form method="post" action="<?php echo BASE_URL; ?>pages/create_post.php<?php if (isset($_GET['embed'])) echo '?embed=1'; ?>" enctype="multipart/form-data" id="compose-form">
        <?php echo csrfField(); ?>
        <label for="compose-community">COMMUNITY</label>
        <select id="compose-community" name="section_id"><?php foreach ($sections as $item) { ?><option value="<?php echo (int)$item['id']; ?>" <?php if ((int)$item['id'] === $sectionId) echo 'selected'; ?>><?php echo e($item['name']); ?></option><?php } ?></select>
        <label for="post-title">TITLE <span class="required">*</span></label>
        <input id="post-title" name="title" maxlength="300" required placeholder="Give your post a title..." value="<?php echo e($_POST['title'] ?? ''); ?>">
        <small class="compose-counter" data-compose-count="title">0 / 300</small>
        <label for="post-content">BODY <span class="muted">(OPTIONAL)</span></label>
        <textarea id="post-content" name="content" rows="6" maxlength="<?php echo MAX_POST_LENGTH; ?>" placeholder="Share your thoughts, questions, or tips..."><?php echo e($_POST['content'] ?? ''); ?></textarea>
        <small class="compose-counter" data-compose-count="content">0 / <?php echo MAX_POST_LENGTH; ?></small>
        <details class="compose-details" <?php if (!$attributes) echo 'hidden'; ?>><summary>Community details</summary><div class="community-fields"><?php foreach ($attributes as $attr) { ?><label for="attr_<?php echo (int)$attr['id']; ?>"><?php echo e($attr['name']); ?></label><input id="attr_<?php echo (int)$attr['id']; ?>" name="attr_<?php echo (int)$attr['id']; ?>" maxlength="255" value="<?php echo e($_POST['attr_' . $attr['id']] ?? ''); ?>"><?php } ?></div></details>
        <div class="compose-media">
            <label class="media-picker"><span>▧</span> Add Photos<input type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-label="Add photo"></label>
            <label class="media-picker"><span>▷</span> Add Video<input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" aria-label="Add video"></label>
        </div>
        <div class="compose-preview" aria-live="polite"></div>
        <div class="compose-actions"><button type="button" data-compose-close class="compose-cancel">Cancel</button><button type="submit" class="compose-publish">Post</button></div>
    </form>
    <script id="compose-attributes" type="application/json"><?php echo json_encode($allAttributes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
    <?php } ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
