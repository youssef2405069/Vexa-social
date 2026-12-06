<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
$myId = (int)$_SESSION['user_id'];
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * 20;
$stmt = $conn->prepare(getPostSelectSql() . 'WHERE posts.is_hidden = 0 AND posts.id IN (SELECT post_id FROM post_saves WHERE user_id = ?) ORDER BY posts.created_at DESC, posts.id DESC LIMIT 21 OFFSET ?');
$stmt->bind_param('iii', $myId, $myId, $offset);
$stmt->execute();
$posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$more = count($posts) > 20;
$posts = array_slice($posts, 0, 20);
$pageTitle = 'Saved collection';
include __DIR__ . '/../includes/header.php';
?>
<div class="source-profile">
    <div class="page-intro"><span class="eyebrow">WORTH COMING BACK TO</span><h1>Your saved collection.</h1><p>Good ideas, inspiration and everything you want to keep.</p></div>
    <?php foreach ($posts as $post) { include __DIR__ . '/../includes/post_card.php'; } ?>
    <?php if (!$posts) { ?><div class="empty-state">Save a post using its bookmark button. It will appear here.</div><?php } ?>
    <div class="form-actions"><?php if ($page > 1) { ?><a class="button button-ghost" href="?page=<?php echo $page - 1; ?>">Previous</a><?php } ?><?php if ($more) { ?><a class="button" href="?page=<?php echo $page + 1; ?>">More posts</a><?php } ?></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
