<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../ai/recommendation/recommender.php';
$myId = (int)$_SESSION['user_id'];
$sections = $conn->query('SELECT id, name, description FROM sections ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$recommendedPostIds = getRecommendedPosts($conn, $myId, 3);
$recommendedUsers = getRecommendedUsers($conn, $myId, 5);
$stmt = $conn->prepare(getPostSelectSql() . 'WHERE posts.is_hidden = 0 ORDER BY posts.created_at DESC LIMIT 20');
$stmt->bind_param('i', $myId); $stmt->execute();
$latestPosts = $stmt->get_result();
$pageTitle = 'Home';
include __DIR__ . '/../includes/header.php';
?>
<div class="feed-layout">
  <div class="feed-center">
    <header class="feed-welcome"><div class="edition-line"><span class="eyebrow">THE DAILY MIX</span><span>Curated around your curiosity</span></div><h1>Your people.<br><em>Your perspective.</em></h1><p>Welcome back, <?php echo e($_SESSION['username']); ?>. Make yourself at home.</p></header>
    <div class="section-strip"><a class="section-chip selected" href="home.php">All interests</a><?php foreach ($sections as $s) { ?><a class="section-chip" href="section.php?id=<?php echo (int)$s['id']; ?>"><?php echo e($s['name']); ?></a><?php } ?></div>
    <div class="composer"><div class="composer-row"><?php echo userAvatar(['username' => $_SESSION['username'], 'id' => $myId]); ?><a class="composer-placeholder" href="new_post.php">Something on your mind?</a><a class="composer-write" href="new_post.php" aria-label="Write a post"><?php echo socialIcon('plus'); ?></a></div><div class="composer-footer"><small>A thought. A photo. A conversation.</small><a href="new_post.php">Start something</a></div></div>
    <?php if ($recommendedPostIds) { ?><div class="block-heading"><h2>Worth your attention</h2><span class="muted">Based on your interests</span></div><?php foreach ($recommendedPostIds as $recommendedId) { $post = getPostById($conn, $recommendedId, $myId); if ($post) include __DIR__ . '/../includes/post_card.php'; } ?><?php } ?>
    <div class="block-heading"><h2>The latest</h2><span class="muted">Most recent posts</span></div>
    <?php if ($latestPosts->num_rows === 0) { ?><div class="empty-state"><h3>Your feed starts here.</h3><p>There aren't any posts yet. Join a community and share the first one.</p><a class="button" href="explore.php">Explore communities</a></div><?php } ?>
    <?php while ($post = $latestPosts->fetch_assoc()) { if (in_array($post['id'], $recommendedPostIds)) continue; include __DIR__ . '/../includes/post_card.php'; } ?>
  </div>
  <aside class="sidebar sidebar-right"><div class="context-intro"><span class="eyebrow">LOOK A LITTLE CLOSER</span><h2>Find your<br><em>next thing.</em></h2><p>There’s more to you than one interest.</p><a href="communities.php">Browse communities</a></div>
    <div class="sidebar-card"><div class="sidebar-heading">EXPLORE YOUR INTERESTS <a href="explore.php">All</a></div><div class="grid" ><?php foreach (array_slice($sections, 0, 4) as $i => $s) { ?><a class="section-card"  href="section.php?id=<?php echo (int)$s['id']; ?>"><span class="section-number">0<?php echo $i + 1; ?></span><h3 ><?php echo e($s['name']); ?></h3></a><?php } ?></div></div>
    <div class="sidebar-card"><div class="sidebar-heading">PEOPLE TO DISCOVER</div><?php if (!$recommendedUsers) { ?><p class="muted">Like posts to get more personalized people suggestions.</p><?php } ?><?php foreach ($recommendedUsers as $u) { ?><div class="user-suggestion"><?php echo userAvatar($u, 'avatar-sm'); ?><div><b><?php echo e($u['username']); ?></b><small>Community member</small></div><a class="follow-link" href="profile.php?id=<?php echo (int)$u['id']; ?>">View →</a></div><?php } ?></div>
    <div class="sidebar-card"><div class="sidebar-heading">THE VEXA WAY</div><p class="muted">One profile, unlimited interests. Share ideas, follow creators and find your people.</p></div>
  </aside>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
