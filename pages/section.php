<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
$myId = (int)$_SESSION['user_id'];
$sectionId = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT id, name, description FROM sections WHERE id = ?');
$stmt->bind_param('i', $sectionId); $stmt->execute(); $section = $stmt->get_result()->fetch_assoc();
if (!$section) { header('Location: ' . BASE_URL . 'pages/explore.php'); exit; }
$tag = strtolower(trim((string)($_GET['tag'] ?? '')));
if ($tag !== '') {
    $stmt = $conn->prepare(getPostSelectSql() . 'WHERE posts.section_id = ? AND posts.is_hidden = 0 AND posts.id IN (SELECT post_hashtags.post_id FROM post_hashtags JOIN hashtags ON post_hashtags.hashtag_id = hashtags.id WHERE hashtags.tag = ?) ORDER BY posts.created_at DESC LIMIT 50');
    $stmt->bind_param('iis', $myId, $sectionId, $tag);
} else {
    $stmt = $conn->prepare(getPostSelectSql() . 'WHERE posts.section_id = ? AND posts.is_hidden = 0 ORDER BY posts.created_at DESC LIMIT 50');
    $stmt->bind_param('ii', $myId, $sectionId);
}
$stmt->execute(); $posts = $stmt->get_result();
$pageTitle = $section['name']; include __DIR__ . '/../includes/header.php';
?>
<div class="card community-banner"><span class="eyebrow">VEXA COMMUNITY</span><h1><?php echo e($section['name']); ?></h1><p><?php echo e($section['description']); ?></p><a class="button button-light" href="create_post.php?section_id=<?php echo $sectionId; ?>">+ New <?php echo e($section['name']); ?> post</a></div>
<div class="feed-layout">
<div class="feed-center"><div class="block-heading"><h2><?php echo $tag ? 'Posts tagged #' . e($tag) : 'Community feed'; ?></h2><?php if ($tag) { ?><a href="section.php?id=<?php echo $sectionId; ?>">Clear filter</a><?php } ?></div>
<?php if (!$posts->num_rows) { ?><div class="empty-state"><h3>It's quiet here — for now.</h3><p>Be the first to start a conversation in <?php echo e($section['name']); ?>.</p><a class="button" href="create_post.php?section_id=<?php echo $sectionId; ?>">Write the first post</a></div><?php } ?>
<?php while ($post = $posts->fetch_assoc()) { include __DIR__ . '/../includes/post_card.php'; } ?></div><aside class="sidebar sidebar-right"><div class="sidebar-card"><span class="eyebrow">THIS COMMUNITY</span><h3>Bring your perspective.</h3><p class="muted">Posts, questions, opinions or anything you want your community to see.</p><a class="button button-small" href="create_post.php?section_id=<?php echo $sectionId; ?>">Create post →</a></div></aside></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
