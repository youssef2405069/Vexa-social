<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$post = getPostById($conn, $id, (int)$_SESSION['user_id']);
if (!$post || ((int)$post['user_id'] !== (int)$_SESSION['user_id'] && !isAdmin())) {
    http_response_code(403); exit('Post not found or access denied.');
}
$stmt = $conn->prepare("SELECT sa.id, sa.name, COALESCE(pav.value, '') AS value FROM section_attributes sa LEFT JOIN post_attribute_values pav ON pav.attribute_id = sa.id AND pav.post_id = ? WHERE sa.section_id = ? ORDER BY sa.id");
$stmt->bind_param('ii', $id, $post['section_id']); $stmt->execute();
$attributes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $content = trim((string)($_POST['content'] ?? ''));
    $title = trim((string)($_POST['title'] ?? ''));
    $titleLength = preg_match_all('/./us', $title);
    $removePhoto = !empty($_POST['remove_photo']);
    $removeVideo = !empty($_POST['remove_video']);
    if ($titleLength > 300) $error = 'Title must be 300 characters or fewer.';
    elseif (strlen($content) > MAX_POST_LENGTH) $error = 'Post text is too long.';
    elseif ($title === '' && $content === '' && (!$post['image_path'] || $removePhoto) && (!$post['video_path'] || $removeVideo) && empty($_FILES['image']['name']) && empty($_FILES['video']['name'])) {
        $error = 'A post needs text, a photo, or a video.';
    } else {
        $newImage = null; $newVideo = null;
        try {
            $newImage = saveUpload($_FILES['image'] ?? null, 'image');
            $newVideo = saveUpload($_FILES['video'] ?? null, 'video');
            $imagePath = $newImage ?: ($removePhoto ? null : $post['image_path']);
            $videoPath = $newVideo ?: ($removeVideo ? null : $post['video_path']);
            if ($title === '' && $content === '' && !$imagePath && !$videoPath) throw new RuntimeException('A post needs text or media.');
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare('UPDATE posts SET title = ?, content = ?, image_path = ?, video_path = ? WHERE id = ?');
                $stmt->bind_param('ssssi', $title, $content, $imagePath, $videoPath, $id); $stmt->execute();
                syncPostHashtags($conn, $id, $content);
                $stmt = $conn->prepare('DELETE FROM post_attribute_values WHERE post_id = ?');
                $stmt->bind_param('i', $id); $stmt->execute();
                foreach ($attributes as $attr) {
                    $value = trim((string)($_POST['attr_' . $attr['id']] ?? ''));
                    if ($value !== '') {
                        $value = substr($value, 0, 255);
                        $attrId = (int)$attr['id'];
                        $stmt = $conn->prepare('INSERT INTO post_attribute_values (post_id, attribute_id, value) VALUES (?, ?, ?)');
                        $stmt->bind_param('iis', $id, $attrId, $value); $stmt->execute();
                    }
                }
                $conn->commit();
            } catch (Throwable $ex) { $conn->rollback(); throw $ex; }
            if ($post['image_path'] && $imagePath !== $post['image_path']) removeUpload($post['image_path']);
            if ($post['video_path'] && $videoPath !== $post['video_path']) removeUpload($post['video_path']);
            setFlash('Post updated.');
            header('Location: ' . BASE_URL . 'pages/post.php?id=' . $id); exit;
        } catch (Throwable $ex) {
            removeUpload($newImage); removeUpload($newVideo);
            $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Could not update the post.';
        }
    }
}
$pageTitle = 'Edit post'; include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow" style="max-width:720px"><span class="eyebrow">POST EDITOR</span><h2>Edit your post</h2><p class="muted">Update your story, community details or attached media.</p>
<?php if ($error) { ?><p class="error"><?php echo e($error); ?></p><?php } ?>
<form method="POST" action="edit_post.php" enctype="multipart/form-data"><input type="hidden" name="id" value="<?php echo $id; ?>"><?php echo csrfField(); ?><label>Title</label><input name="title" maxlength="300" value="<?php echo e($_POST['title'] ?? $post['title']); ?>"><label>Post text</label><textarea name="content" rows="6" maxlength="<?php echo MAX_POST_LENGTH; ?>"><?php echo e($_POST['content'] ?? $post['content']); ?></textarea>
<?php if ($attributes) { ?><div class="divider"></div><h3>Community details</h3><div class="field-row"><?php foreach ($attributes as $attr) { ?><div><label><?php echo e($attr['name']); ?></label><input type="text" maxlength="255" name="attr_<?php echo (int)$attr['id']; ?>" value="<?php echo e($_POST['attr_' . $attr['id']] ?? $attr['value']); ?>"></div><?php } ?></div><?php } ?>
<div class="divider"></div><h3>Photos & videos</h3>
<?php if ($post['image_path']) { ?><p><img src="<?php echo BASE_URL . e($post['image_path']); ?>" alt="Current post photo" style="max-width:100%;border-radius:12px"></p><label><input type="checkbox" name="remove_photo" value="1"> Remove existing photo</label><?php } ?>
<label><?php echo $post['image_path'] ? 'Replace' : 'Add'; ?> photo</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview-image="edit-photo-preview"><img id="edit-photo-preview" hidden alt="New image preview" style="max-width:100%;margin-top:12px;border-radius:12px">
<?php if ($post['video_path']) { ?><p class="muted">This post has an attached video.</p><label><input type="checkbox" name="remove_video" value="1"> Remove existing video</label><?php } ?>
<label><?php echo $post['video_path'] ? 'Replace' : 'Add'; ?> video</label><input type="file" name="video" accept="video/mp4,video/webm,video/quicktime">
<div class="form-actions"><button type="submit">Save changes</button><a class="button button-ghost" href="post.php?id=<?php echo $id; ?>">Cancel</a></div></form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
