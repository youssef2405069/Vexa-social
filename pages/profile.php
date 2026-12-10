<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
$myId = (int)$_SESSION['user_id'];
$profileId = (int)($_GET['id'] ?? $myId);
$stmt = $conn->prepare('SELECT id, username, email, display_name, favorites, bio, avatar_path, created_at FROM users WHERE id = ?');
$stmt->bind_param('i', $profileId); $stmt->execute(); $profile = $stmt->get_result()->fetch_assoc();
if (!$profile) { header('Location: ' . BASE_URL . 'pages/home.php'); exit; }
$stmt = $conn->prepare('SELECT COUNT(*) total FROM follows WHERE followed_id = ?');
$stmt->bind_param('i', $profileId); $stmt->execute(); $followersCount = $stmt->get_result()->fetch_assoc()['total'];
$stmt = $conn->prepare('SELECT COUNT(*) total FROM follows WHERE follower_id = ?');
$stmt->bind_param('i', $profileId); $stmt->execute(); $followingCount = $stmt->get_result()->fetch_assoc()['total'];
$stmt = $conn->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = ? LIMIT 1');
$stmt->bind_param('ii', $myId, $profileId);
$stmt->execute();
$isFollowed = $stmt->get_result()->num_rows > 0;
$stmt = $conn->prepare(getPostSelectSql() . 'WHERE posts.user_id = ? AND posts.is_hidden = 0 ORDER BY posts.created_at DESC LIMIT 50');
$stmt->bind_param('ii', $myId, $profileId); $stmt->execute(); $posts = $stmt->get_result();
$stmt = $conn->prepare('SELECT subcategories.name, subcategories.section_id FROM user_interests JOIN subcategories ON subcategories.id = user_interests.subcategory_id WHERE user_interests.user_id = ? ORDER BY subcategories.name');
$stmt->bind_param('i', $profileId);
$stmt->execute();
$profileInterests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt = $conn->prepare('SELECT COUNT(*) total FROM posts WHERE user_id = ? AND is_hidden = 0');
$stmt->bind_param('i', $profileId);
$stmt->execute();
$postCount = (int)$stmt->get_result()->fetch_assoc()['total'];
$pageTitle = $profile['username']; include __DIR__ . '/../includes/header.php';
?>

<div class="source-profile profile-layout"><aside class="profile-identity">
    <div class="profile-cover"><span>THE PEOPLE OF VEXA</span><b>One of<br>a kind.</b></div>
    <section class="profile-panel">
        <div class="profile-top">
            <?php echo userAvatar($profile, 'avatar avatar-large'); ?>
            <?php if ($profileId === $myId) { ?><a class="secondary" href="edit_profile.php">Edit profile</a><?php } else { ?>
            <form method="post" action="<?php echo BASE_URL; ?>actions/follow.php" class="profile-follow-form">
                <?php echo csrfField(); ?><input type="hidden" name="followed_id" value="<?php echo $profileId; ?>"><input type="hidden" name="follow_action" value="<?php echo $isFollowed ? 'unfollow' : 'follow'; ?>"><input type="hidden" name="back" value="<?php echo e($_SERVER['REQUEST_URI']); ?>">
                <button class="<?php echo $isFollowed ? 'secondary' : 'primary'; ?>" type="submit" aria-pressed="<?php echo $isFollowed ? 'true' : 'false'; ?>"><?php echo $isFollowed ? 'Following' : 'Follow'; ?></button>
            </form><?php } ?>
        </div>
        <h1><?php echo e($profile['display_name'] ?: $profile['username']); ?></h1>
        <p class="muted">@<?php echo e($profile['username']); ?></p>
        <p class="bio"><?php echo e($profile['bio'] ?: 'A new story starts here.'); ?></p>
        <?php if ($profile['favorites']) { ?><p class="favorites"><strong>Currently into</strong> <?php echo e($profile['favorites']); ?></p><?php } ?>
        <div class="profile-stats">
            <span><strong><?php echo $postCount; ?></strong> posts</span>
            <span><strong><?php echo (int)$followersCount; ?></strong> followers</span>
            <span><strong><?php echo (int)$followingCount; ?></strong> following</span>
        </div>
        <div class="profile-interests">
            <?php foreach ($profileInterests as $interest) { ?><a class="chip" href="section.php?id=<?php echo (int)$interest['section_id']; ?>"><?php echo e($interest['name']); ?></a><?php } ?>
        </div>
        <?php if ($profileId === $myId) { ?>
        <details class="profile-options"><summary>Profile options</summary><div><a href="interests.php">Edit interests</a><?php if (!isAdmin()) { ?><a class="danger" href="delete_account.php">Delete account</a><?php } ?></div></details>
        <?php } ?>
    </section>
    </aside><section class="profile-stream"><div class="feed-label"><?php echo $profileId === $myId ? 'YOUR' : 'RECENT'; ?> POSTS</div>
    <?php if (!$posts->num_rows) { ?><div class="empty-state">No posts yet.</div><?php } ?>
    <?php while ($post = $posts->fetch_assoc()) { include __DIR__ . '/../includes/post_card.php'; } ?>
</section></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
