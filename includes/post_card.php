<?php
$attrStmt = $conn->prepare('SELECT section_attributes.name, post_attribute_values.value FROM post_attribute_values JOIN section_attributes ON post_attribute_values.attribute_id = section_attributes.id WHERE post_attribute_values.post_id = ?');
$attrStmt->bind_param('i', $post['id']);
$attrStmt->execute();
$attrResult = $attrStmt->get_result();
$backUrl = $_SERVER['REQUEST_URI'];
$me = (int)$_SESSION['user_id'];
$saveStmt = $conn->prepare('SELECT 1 FROM post_saves WHERE user_id = ? AND post_id = ?');
$saveStmt->bind_param('ii', $me, $post['id']);
$saveStmt->execute();
$isSaved = $saveStmt->get_result()->num_rows > 0;
$canEdit = (int)$post['user_id'] === $me || isAdmin();
?>
<article class="post source-post" data-post="<?php echo (int)$post['id']; ?>" data-endpoint="<?php echo BASE_URL; ?>actions/post_interaction.php" data-token="<?php echo e(csrfToken()); ?>">
  <div class="post-top">
    <a href="<?php echo BASE_URL; ?>pages/profile.php?id=<?php echo (int)$post['user_id']; ?>"><?php echo userAvatar($post); ?></a>
    <div class="post-author">
      <a class="post-author-name" href="<?php echo BASE_URL; ?>pages/profile.php?id=<?php echo (int)$post['user_id']; ?>"><?php echo e($post['username']); ?></a>
      <div class="post-meta"><a href="<?php echo BASE_URL; ?>pages/section.php?id=<?php echo (int)$post['section_id']; ?>"><?php echo e($post['section_name']); ?></a><span>·</span><time datetime="<?php echo e($post['created_at']); ?>" title="<?php echo e($post['created_at']); ?>"><?php echo e(timeAgo($post['created_at'])); ?></time></div>
    </div>
    <?php if ($post['is_hidden']) { ?><span class="pill">Hidden from public feed</span><?php } ?><a class="source-post-link" href="<?php echo BASE_URL; ?>pages/post.php?id=<?php echo (int)$post['id']; ?>" aria-label="Open post">View</a>
    <?php if ($canEdit) { ?><details class="post-menu"><summary aria-label="Post options">···</summary><div><a href="<?php echo BASE_URL; ?>pages/edit_post.php?id=<?php echo (int)$post['id']; ?>">Edit post</a><form method="post" action="<?php echo BASE_URL; ?>actions/delete_post.php" onsubmit="return confirm('Delete this post permanently?');"><?php echo csrfField(); ?><input type="hidden" name="post_id" value="<?php echo (int)$post['id']; ?>"><input type="hidden" name="back" value="<?php echo e($backUrl); ?>"><button type="submit" class="danger">Delete post</button></form></div></details><?php } ?>
  </div>
  <div class="post-body">
    <?php if (!empty($post['title'])) { ?><h3 class="post-title"><?php echo e($post['title']); ?></h3><?php } ?>
    <p><?php echo nl2br(showContentWithHashtags($post['content'], $post['section_id'])); ?></p>
    <?php if ($attrResult->num_rows > 0) { ?><ul class="attributes"><?php while ($attr = $attrResult->fetch_assoc()) { ?><li><b><?php echo e($attr['name']); ?>:</b> <?php echo e($attr['value']); ?></li><?php } ?></ul><?php } ?>
  </div>
  <?php if (!empty($post['image_path'])) { ?><img class="post-image" loading="lazy" src="<?php echo BASE_URL . e($post['image_path']); ?>" alt="Photo shared by <?php echo e($post['username']); ?>"><?php } ?>
  <?php if (!empty($post['video_path'])) { ?><video controls preload="metadata" playsinline src="<?php echo BASE_URL . e($post['video_path']); ?>"></video><?php } ?>
  <footer class="post-actions">
    <form method="post" action="<?php echo BASE_URL; ?>actions/like.php" class="source-like-form">
        <?php echo csrfField(); ?><input type="hidden" name="post_id" value="<?php echo (int)$post['id']; ?>"><input type="hidden" name="back" value="<?php echo e($backUrl); ?>">
        <button type="submit" class="<?php echo $post['liked_by_me'] ? 'liked' : ''; ?>" data-interaction="like" aria-label="Like post" aria-pressed="<?php echo $post['liked_by_me'] ? 'true' : 'false'; ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8"/></svg><span><?php echo (int)$post['like_count'] ?: 'Like'; ?></span></button>
    </form>
    <button type="button" data-interaction="comments" aria-expanded="false" aria-controls="comments-<?php echo (int)$post['id']; ?>" aria-label="Comments"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11a9 9 0 0 1-9 9 10 10 0 0 1-4-.8L3 21l1.8-5A9 9 0 1 1 21 11"/></svg><span data-comment-count><?php echo (int)$post['comment_count'] ?: 'Comment'; ?></span></button>
    <button type="button" class="share-button" data-share-id="<?php echo (int)$post['id']; ?>" data-share-token="<?php echo e(csrfToken()); ?>" data-share-endpoint="<?php echo BASE_URL; ?>actions/share.php" data-share-path="<?php echo BASE_URL; ?>pages/post.php?id=<?php echo (int)$post['id']; ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3l7 6-7 6V10C6 10 4 15 3 20 2 9 6 5 14 5Z"/></svg><span>Share</span></button>
    <form method="post" action="<?php echo BASE_URL; ?>actions/post_interaction.php" class="source-save-form save-button">
        <?php echo csrfField(); ?><input type="hidden" name="post_id" value="<?php echo (int)$post['id']; ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="back" value="<?php echo e($backUrl); ?>">
        <button type="submit" class="<?php echo $isSaved ? 'saved' : ''; ?>" data-interaction="save" aria-label="<?php echo $isSaved ? 'Unsave' : 'Save'; ?> post" aria-pressed="<?php echo $isSaved ? 'true' : 'false'; ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg></button>
    </form>
  </footer>
  <p class="interaction-message" role="status" hidden></p>
  <div id="comments-<?php echo (int)$post['id']; ?>" class="comments" hidden>
    <span class="comment-target">Comment on the post</span>
    <div class="reply-context" hidden><span></span><button type="button" class="link cancel-reply">Cancel reply</button></div>
    <form class="comment-form" method="post" action="<?php echo BASE_URL; ?>actions/comment.php"><input type="hidden" name="parent_id" value="">
        <?php echo csrfField(); ?><input type="hidden" name="post_id" value="<?php echo (int)$post['id']; ?>"><input type="hidden" name="back" value="<?php echo e($backUrl); ?>">
        <input name="content" maxlength="<?php echo MAX_COMMENT_LENGTH; ?>" placeholder="Add your perspective…" required aria-label="Your comment"><button type="submit" class="link">Post</button>
    </form>
    <div class="comment-items" aria-live="polite"></div>
    <div class="comment-more"></div>
    <a class="source-discussion-link" href="<?php echo BASE_URL; ?>pages/post.php?id=<?php echo (int)$post['id']; ?>">Open full discussion</a>
  </div>
</article>
