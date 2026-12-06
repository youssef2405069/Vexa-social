<?php
// Notifications Page (from VexaSocial)
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$myId = (int)$_SESSION['user_id'];

// Mark all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND id <= ?');
    $through = max(0, (int)($_POST['through'] ?? 0));
    $stmt->bind_param('ii', $myId, $through);
    $stmt->execute();
    header('Location: notifications.php');
    exit;
}

// Fetch user notifications
$stmt = $conn->prepare('SELECT n.id, n.post_id, n.section_id, n.event_type, n.is_read, n.created_at, 
                               u.id AS actor_id, u.username, u.avatar_path 
                        FROM notifications n 
                        JOIN users u ON u.id = n.actor_id 
                        WHERE n.user_id = ? 
                        ORDER BY n.id DESC 
                        LIMIT 100');
$stmt->bind_param('i', $myId);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Notifications';
include __DIR__ . '/../includes/header.php';
?>
<div class="y-notifications" style="max-width:820px;margin:auto">
  <div class="admin-header">
    <div>
      <span class="eyebrow">YOUR ACTIVITY</span>
      <h1>Notifications</h1>
      <p class="muted">Stay updated with likes, comments, reposts, and new community followers.</p>
    </div>
    <form method="POST" action="notifications.php">
      <?php echo csrfField(); ?><input type="hidden" name="through" value="<?php echo $notifications ? max(array_column($notifications, 'id')) : 0; ?>">
      <button type="submit" class="button button-secondary">Mark all as read</button>
    </form>
  </div>

  <div class="card" style="padding:0;overflow:hidden">
    <?php if (!$notifications) { ?>
      <div class="empty-state" style="margin:30px">
        <h3>All caught up!</h3>
        <p>When other members interact with your posts, repost your content, or follow you, you'll see it here.</p>
      </div>
    <?php } ?>

    <?php foreach ($notifications as $n) {
      if ($n['event_type'] === 'like') {
          $action = 'liked your post';
          $icon = 'heart';
      } elseif ($n['event_type'] === 'reply') {
          $action = 'replied to your comment';
          $icon = 'comment';
      } elseif ($n['event_type'] === 'comment') {
          $action = 'commented on your post';
          $icon = 'comment';
      } elseif ($n['event_type'] === 'repost') {
          $action = 'reposted your post';
          $icon = 'repost';
      } elseif ($n['event_type'] === 'share') {
          $action = 'shared your post';
          $icon = 'share';
      } else {
          $action = 'followed you';
          $icon = 'user';
      }

      $link = $n['post_id'] ? BASE_URL . 'pages/post.php?id=' . (int)$n['post_id'] : BASE_URL . 'pages/profile.php?id=' . (int)$n['actor_id'];
    ?>
      <div class="notification-item <?php echo $n['is_read'] ? '' : 'unread'; ?>">
        <div class="notif-avatar-col">
          <?php echo userAvatar($n, 'avatar'); ?>
          <span class="notif-type-icon"><?php echo socialIcon($icon); ?></span>
        </div>
        <div class="notification-content">
          <p>
            <a href="<?php echo BASE_URL; ?>pages/profile.php?id=<?php echo (int)$n['actor_id']; ?>">
              <b>@<?php echo e($n['username']); ?></b>
            </a> 
            <?php echo e($action); ?>.
          </p>
          <small class="muted"><?php echo e(timeAgo($n['created_at'])); ?></small>
        </div>
        <a class="button button-secondary button-small" href="<?php echo e($link); ?>">View &rarr;</a>
      </div>
    <?php } ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
