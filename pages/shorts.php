<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
$myId = (int)$_SESSION['user_id'];
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * 12;
$stmt = $conn->prepare(getPostSelectSql() . "WHERE posts.is_hidden = 0 AND posts.video_path IS NOT NULL AND posts.video_path <> '' ORDER BY posts.created_at DESC, posts.id DESC LIMIT 13 OFFSET ?");
$stmt->bind_param('ii', $myId, $offset);
$stmt->execute();
$posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$more = count($posts) > 12;
$posts = array_slice($posts, 0, 12);
$pageTitle = 'Shorts';
include __DIR__ . '/../includes/header.php';
?>
<div class="shorts-page source-shorts"><div class="page-heading"><div><span class="eyebrow">A FRESH PERSPECTIVE</span><h1>The short of it.</h1><p>Small moments. Big interests. Scroll to discover.</p></div></div><p class="shorts-tip">Videos play only when you choose. Use the controls to watch, pause or go fullscreen.</p><div class="feed-label">THE FEED</div><div class="shorts-feed"><?php foreach ($posts as $post) { include __DIR__ . '/../includes/post_card.php'; } ?><?php if (!$posts) { ?><div class="empty-state"><h3>Share the first moment.</h3><p>Upload a video in any community and it will appear here.</p></div><?php } ?></div><div class="form-actions"><?php if ($page > 1) { ?><a class="button button-ghost" href="?page=<?php echo $page - 1; ?>">Previous</a><?php } ?><?php if ($more) { ?><a class="button" href="?page=<?php echo $page + 1; ?>">More videos</a><?php } ?></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
