<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
$myId = (int)$_SESSION['user_id'];
$q = trim((string)($_GET['q'] ?? ''));
$q = substr($q, 0, 100);
$like = '%' . $q . '%';
$stmt = $conn->prepare('SELECT id, name, description FROM sections WHERE name LIKE ? OR description LIKE ? ORDER BY name LIMIT 30');
$stmt->bind_param('ss', $like, $like); $stmt->execute(); $sections = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt = $conn->prepare('SELECT id, username, bio, avatar_path, EXISTS(SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = users.id) AS is_followed FROM users WHERE is_suspended = 0 AND (username LIKE ? OR bio LIKE ?) ORDER BY id DESC LIMIT 12');
$stmt->bind_param('iss', $myId, $like, $like); $stmt->execute(); $users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare(getPostSelectSql() . 'WHERE posts.is_hidden = 0 AND (posts.content LIKE ? OR posts.title LIKE ?) ORDER BY posts.created_at DESC LIMIT 12');
$stmt->bind_param('iss', $myId, $like, $like); $stmt->execute(); $posts = $stmt->get_result();
$pageTitle = 'Explore'; include __DIR__ . '/../includes/header.php';
?>
<div class="page-intro"><span class="eyebrow">DISCOVERY, WITHOUT THE NOISE</span><h1>Follow your curiosity.</h1><p>Find communities, creators and conversations worth your time.</p></div>
<form method="GET" action="explore.php" class="table-filter"><input type="search" name="q" placeholder="Search posts, topics or members..." value="<?php echo e($q); ?>"><button type="submit">Search Vexa</button><?php if ($q !== '') { ?><a class="button button-ghost" href="explore.php">Clear</a><?php } ?><a class="button button-secondary" href="communities.php">Community hub →</a></form>
<div class="block-heading"><h2><a href="communities.php">Communities</a> <?php echo $q ? 'matching your search' : 'to explore'; ?></h2><span class="muted"><?php echo count($sections); ?> found</span></div>
<?php if (!$sections) { ?><div class="empty-state">No communities found.</div><?php } ?>
<div class="grid"><?php foreach ($sections as $i => $section) { ?><a class="section-card" href="section.php?id=<?php echo (int)$section['id']; ?>"><span class="section-number">EXPLORE</span><h3><?php echo e($section['name']); ?></h3><p><?php echo e($section['description']); ?></p></a><?php } ?></div>
<div class="block-heading"><h2>People on Vexa</h2></div>
<div class="grid"><?php foreach ($users as $user) { ?><div class="card" style="margin:0"><div class="user-suggestion" style="padding:0"><?php echo userAvatar($user); ?><div><b>@<?php echo e($user['username']); ?></b><small><?php echo e($user['bio'] ?: 'Community member'); ?></small></div></div><a class="button button-secondary button-small" style="margin-top:15px" href="profile.php?id=<?php echo (int)$user['id']; ?>">View profile →</a>
<?php if ((int)$user['id'] !== $myId) { ?><form method="post" action="<?php echo BASE_URL; ?>actions/follow.php" class="explore-follow-form"><?php echo csrfField(); ?><input type="hidden" name="followed_id" value="<?php echo (int)$user['id']; ?>"><input type="hidden" name="follow_action" value="<?php echo $user['is_followed'] ? 'unfollow' : 'follow'; ?>"><input type="hidden" name="back" value="<?php echo e($_SERVER['REQUEST_URI']); ?>"><button type="submit" class="button-small <?php echo $user['is_followed'] ? 'button-secondary' : ''; ?>" aria-pressed="<?php echo $user['is_followed'] ? 'true' : 'false'; ?>"><?php echo $user['is_followed'] ? 'Following' : 'Follow'; ?></button></form><?php } ?>
</div><?php } ?></div>
<?php if (!$users) { ?><div class="empty-state">No matching members found.</div><?php } ?>
<div class="block-heading"><h2><?php echo $q !== '' ? 'Matching posts' : 'Recent conversations'; ?></h2></div>
<div style="max-width:710px"><?php if (!$posts->num_rows) { ?><div class="empty-state">No matching posts yet.</div><?php } ?><?php while ($post = $posts->fetch_assoc()) { include __DIR__ . '/../includes/post_card.php'; } ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
