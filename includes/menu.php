<?php $currentPage = basename($_SERVER['SCRIPT_NAME'] ?? ''); ?>
<nav class="menu" aria-label="Main navigation">
  <div class="nav-inner">
    <a class="brand" href="<?php echo BASE_URL; ?>index.php"><span class="brand-symbol">V<span></span></span><span>vexa<span class="brand-light">social</span></span></a>
    <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="nav-links" aria-label="Toggle menu">Menu <span>+</span></button>
    <div class="nav-links" id="nav-links">
      <?php if (isset($_SESSION['username'])) { ?>
        <a class="nav-link <?php echo $currentPage === 'home.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/home.php">Home</a>
        <a class="nav-link <?php echo $currentPage === 'explore.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/explore.php">Explore</a>
        <a class="nav-link <?php echo $currentPage === 'chatbot.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/chatbot.php">Vexa AI</a>
        <?php
          $unreadCount = 0;
          if (isset($conn)) {
              $notifyStmt = $conn->prepare('SELECT COUNT(*) total FROM notifications WHERE user_id = ? AND is_read = 0');
              $notifyMe = (int)$_SESSION['user_id'];
              $notifyStmt->bind_param('i', $notifyMe); $notifyStmt->execute();
              $unreadCount = (int)$notifyStmt->get_result()->fetch_assoc()['total'];
          }
        ?>
        <a class="nav-link <?php echo $currentPage === 'notifications.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/notifications.php">Notifications<?php if ($unreadCount > 0) { ?> <span class="nav-count"><?php echo min($unreadCount, 99); ?></span><?php } ?></a>
        <?php if (isAdmin()) { ?><a class="nav-link <?php echo strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/index.php">Control Center</a><?php } ?>
        <div class="nav-spacer"></div>
        <a class="nav-create" href="<?php echo BASE_URL; ?>pages/new_post.php">+ Create a post</a>
        <a class="nav-profile" href="<?php echo BASE_URL; ?>pages/profile.php" title="View profile"><span class="nav-profile-letter"><?php echo e(strtoupper(substr($_SESSION['username'], 0, 1))); ?></span><?php echo e($_SESSION['username']); ?></a>
        <a class="nav-logout" href="<?php echo BASE_URL; ?>auth/logout.php">Log out</a>
      <?php } else { ?>
        <div class="nav-spacer"></div>
        <a class="nav-link" href="<?php echo BASE_URL; ?>auth/login.php">Log in</a>
        <a class="nav-create" href="<?php echo BASE_URL; ?>auth/signup.php">Get started <span>→</span></a>
      <?php } ?>
    </div>
    <button type="button" class="theme-toggle" aria-label="Toggle dark mode" aria-pressed="false" title="Switch theme">
      <svg class="theme-moon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.985 12.486A9 9 0 1 1 11.514 3.015a7 7 0 0 0 9.471 9.471Z"/></svg>
      <svg class="theme-sun" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
    </button>
  </div>
</nav>
