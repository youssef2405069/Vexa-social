<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
$myId = (int)$_SESSION['user_id'];
$postId = (int)($_GET['id'] ?? 0);
$post = getPostById($conn, $postId, $myId);
if (!$post) { header('Location: ' . BASE_URL . 'pages/home.php'); exit; }
$stmt = $conn->prepare(commentSelectSql() . ' WHERE c.post_id = ? ORDER BY c.id ASC');
$stmt->bind_param('i', $postId);
$stmt->execute();
$comments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$children = [];
foreach ($comments as $comment) $children[(int)$comment['parent_id']][] = $comment;
require_once __DIR__ . '/../includes/comment_thread.php';
$pageTitle = 'Post by ' . $post['username']; include __DIR__ . '/../includes/header.php';
?>
<div style="max-width:790px;margin:auto"><div class="page-intro"><a href="section.php?id=<?php echo (int)$post['section_id']; ?>" class="muted">← Back to <?php echo e($post['section_name']); ?></a><h2>Conversation</h2></div>
<?php include __DIR__ . '/../includes/post_card.php'; ?>
<div class="block-heading"><h2>Discussion (<?php echo (int)$post['comment_count']; ?>)</h2></div>
<?php if (!$comments) { ?><div class="empty-state">Be the first to join the conversation.</div><?php } ?>
<?php foreach ($children[0] ?? [] as $comment) renderCommentThread($comment, $children, $myId, $postId); ?>
<form action="<?php echo BASE_URL; ?>actions/comment.php" method="POST" class="card"><?php echo csrfField(); ?><input type="hidden" name="post_id" value="<?php echo $postId; ?>"><input type="hidden" name="back" value="<?php echo e($_SERVER['REQUEST_URI']); ?>"><input type="hidden" name="parent_id" value=""><h3>Comment on the main post</h3><label for="comment-content">Your comment</label><textarea id="comment-content" name="content" rows="3" maxlength="<?php echo MAX_COMMENT_LENGTH; ?>" required placeholder="Add your perspective..."></textarea><button type="submit" style="margin-top:12px">Post comment</button></form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
