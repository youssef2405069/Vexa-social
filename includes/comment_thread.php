<?php
// Normal form replies also work when JavaScript is unavailable.
function renderCommentThread($comment, $children, $myId, $postId) {
    $id = (int)$comment['id'];
    $back = BASE_URL . 'pages/post.php?id=' . $postId;
?>
<div class="discussion-thread" id="comment-<?php echo $id; ?>">
  <div class="comment">
    <div class="comment-head"><?php echo userAvatar($comment, 'avatar-sm'); ?><div>
      <a class="post-author-name" href="profile.php?id=<?php echo (int)$comment['user_id']; ?>"><?php echo e($comment['username']); ?></a>
      <small><?php echo e(timeAgo($comment['created_at'])); ?></small>
    </div></div>
    <?php if ($comment['parent_username']) { ?><small class="muted">Replying to @<?php echo e($comment['parent_username']); ?></small><?php } ?>
    <p><?php echo e($comment['content']); ?></p>
    <details><summary>Reply</summary>
      <form method="post" action="<?php echo BASE_URL; ?>actions/comment.php">
        <?php echo csrfField(); ?>
        <input type="hidden" name="post_id" value="<?php echo $postId; ?>">
        <input type="hidden" name="parent_id" value="<?php echo $id; ?>">
        <input type="hidden" name="back" value="<?php echo e($back); ?>">
        <label for="reply-<?php echo $id; ?>">Reply to @<?php echo e($comment['username']); ?></label>
        <textarea id="reply-<?php echo $id; ?>" name="content" rows="2" maxlength="<?php echo MAX_COMMENT_LENGTH; ?>" required></textarea>
        <button type="submit" class="button-small">Post reply</button>
      </form>
    </details>
    <?php if ((int)$comment['user_id'] === $myId || isAdmin()) { ?>
    <form method="post" action="<?php echo BASE_URL; ?>actions/delete_comment.php" onsubmit="return confirm('Remove this comment? Replies will be kept.');">
      <?php echo csrfField(); ?><input type="hidden" name="comment_id" value="<?php echo $id; ?>"><input type="hidden" name="back" value="<?php echo e($back); ?>">
      <button type="submit" class="button-ghost button-small">Remove</button>
    </form><?php } ?>
  </div>
  <?php if (!empty($children[$id])) { ?><div class="thread-replies"><?php foreach ($children[$id] as $reply) renderCommentThread($reply, $children, $myId, $postId); ?></div><?php } ?>
</div>
<?php } ?>
