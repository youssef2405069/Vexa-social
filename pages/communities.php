<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
$myId = (int)$_SESSION['user_id'];
$q = substr(trim((string)($_GET['q'] ?? '')), 0, 100);
$like = '%' . $q . '%';
$sql = 'SELECT sections.*, (SELECT COUNT(*) FROM community_members WHERE section_id = sections.id) members, EXISTS(SELECT 1 FROM community_members WHERE section_id = sections.id AND user_id = ?) joined FROM sections';
$stmt = $conn->prepare($sql . ' WHERE name LIKE ? OR description LIKE ? ORDER BY id');
$stmt->bind_param('iss', $myId, $like, $like);
$stmt->execute();
$communities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt = $conn->prepare('SELECT sections.*, (SELECT COUNT(*) FROM community_members WHERE section_id = sections.id) members FROM sections JOIN community_members ON community_members.section_id = sections.id WHERE community_members.user_id = ? ORDER BY sections.name');
$stmt->bind_param('i', $myId);
$stmt->execute();
$joined = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pageTitle = 'Communities';
include __DIR__ . '/../includes/header.php';
?>
<div class="communities-layout">
    <section><div class="block-heading"><h2>The community directory</h2><form method="get" class="community-search"><label class="sr-only" for="community-query">Search communities</label><input id="community-query" type="search" name="q" placeholder="Search communities..." value="<?php echo e($q); ?>"><button aria-label="Search"><?php echo socialIcon('search'); ?></button></form></div>
        <div class="community-banner"><span class="eyebrow">ONE PROFILE. EVERY PASSION.</span><h2>Different interests. Same wavelength.</h2><p>Go deeper into what you love. Join a community and start a conversation.</p><a class="button button-light button-small" href="interests.php">Personalize your interests →</a></div>
        <div class="community-grid"><?php foreach ($communities as $community) { ?><article class="community-card"><a href="section.php?id=<?php echo (int)$community['id']; ?>"><span class="community-monogram"><?php echo e(substr($community['name'], 0, 2)); ?></span><h3><?php echo e($community['name']); ?></h3></a><p><?php echo (int)$community['members']; ?> members</p><form method="post" action="<?php echo BASE_URL; ?>actions/community.php"><?php echo csrfField(); ?><input type="hidden" name="section_id" value="<?php echo (int)$community['id']; ?>"><input type="hidden" name="membership" value="<?php echo $community['joined'] ? 'leave' : 'join'; ?>"><input type="hidden" name="back" value="<?php echo e($_SERVER['REQUEST_URI']); ?>"><button class="<?php echo $community['joined'] ? 'joined' : 'button-ghost'; ?>" type="submit"><?php echo $community['joined'] ? '✓ Joined' : 'Join'; ?></button></form></article><?php } ?></div>
        <?php if (!$communities) { ?><div class="empty-state">No communities match your search.</div><?php } ?>
    </section>
    <aside><h2>Your Communities</h2><?php foreach ($joined as $community) { ?><article class="joined-card"><div><span class="community-mini"><?php echo e(substr($community['name'], 0, 2)); ?></span><a href="section.php?id=<?php echo (int)$community['id']; ?>"><b><?php echo e($community['name']); ?></b><small><?php echo (int)$community['members']; ?> members</small></a></div><div><a class="button button-ghost button-small" href="section.php?id=<?php echo (int)$community['id']; ?>">Open community</a><form method="post" action="<?php echo BASE_URL; ?>actions/community.php"><?php echo csrfField(); ?><input type="hidden" name="section_id" value="<?php echo (int)$community['id']; ?>"><input type="hidden" name="membership" value="leave"><input type="hidden" name="back" value="<?php echo e($_SERVER['REQUEST_URI']); ?>"><button class="button-ghost button-small danger">Leave</button></form></div></article><?php } ?><?php if (!$joined) { ?><div class="card"><p class="muted">Your communities will appear here when you join.</p></div><?php } ?></aside>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
