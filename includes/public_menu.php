<?php
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$member = isset($_SESSION['user_id']);
$unreadCount = 0;
if ($member && isset($conn)) {
    $notifyStmt = $conn->prepare('SELECT COUNT(*) total FROM notifications WHERE user_id = ? AND is_read = 0');
    $notifyMe = (int)$_SESSION['user_id'];
    $notifyStmt->bind_param('i', $notifyMe);
    $notifyStmt->execute();
    $unreadCount = (int)$notifyStmt->get_result()->fetch_assoc()['total'];
}
$navItems = ['home.php' => ['Feed', 'M3 10 12 3l9 7v10H3Z M9 20v-7h6v7'], 'explore.php' => ['Discover', 'm12 3 9 9-9 9-9-9Z M9 15l2-4 4-2-2 4Z'], 'notifications.php' => ['Notifications', 'M6 8a6 6 0 0 1 12 0v7l2 3H4l2-3Z M10 21h4'], 'chatbot.php' => ['Vexa AI', 'M4 4h16v13H9l-5 4Z M8 9h8 M8 13h5'], 'profile.php' => ['My profile', 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M4 21v-2a8 8 0 0 1 16 0v2']];
?>
<?php if ($member) { ?>
<aside class="app-rail" aria-label="Main navigation">
  <a class="app-logo" href="<?php echo BASE_URL; ?>pages/home.php"><span>V</span>vexaA<span class="logo-dot">.</span></a>
  <span class="rail-label">YOUR WORKSPACE</span>
  <nav class="rail-nav"><?php foreach ($navItems as $file => $item) { ?><a href="<?php echo BASE_URL . 'pages/' . $file; ?>" class="<?php echo $currentPage === $file ? 'selected' : ''; ?>" <?php if ($currentPage === $file) echo 'aria-current="page"'; ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?php echo $item[1]; ?>"/></svg><span><?php echo $item[0]; ?><?php if ($file === 'notifications.php' && $unreadCount > 0) { ?><b class="nav-count"><?php echo min($unreadCount, 99); ?></b><?php } ?></span></a><?php } ?></nav>
  <a class="rail-compose" href="<?php echo BASE_URL; ?>pages/new_post.php">+ <span>Create a post</span></a>
  <div class="rail-callout"><span class="eyebrow">GO BEYOND YOUR FEED</span><h3>Find your next<br>obsession.</h3><a href="<?php echo BASE_URL; ?>pages/explore.php">Explore communities</a></div>
  <div class="rail-bottom"><?php if (isAdmin()) { ?><a href="<?php echo BASE_URL; ?>admin/index.php">Admin control center</a><?php } ?><a href="<?php echo BASE_URL; ?>pages/edit_profile.php">Account settings</a><a href="<?php echo BASE_URL; ?>auth/logout.php">Log out</a></div>
</aside>
<?php } ?>
<header class="app-topbar">
  <?php if (!$member) { ?><a class="app-logo" href="<?php echo BASE_URL; ?>index.php"><span>V</span>vexaA<span class="logo-dot">.</span></a><?php } else { ?><div class="topbar-label">YOUR WORLD / <strong><?php echo e($pageTitle); ?></strong></div><form class="global-search" action="<?php echo BASE_URL; ?>pages/explore.php" method="GET"><label class="sr-only" for="global-search">Search Vexa</label><input id="global-search" name="q" type="search" placeholder="Search people, communities, ideas..."><button type="submit" aria-label="Search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10.7" cy="10.7" r="6.5"/><path d="m16 16 5 5"/></svg></button></form><?php } ?>
  <div class="topbar-actions"><button class="theme-toggle" type="button" aria-label="Toggle dark mode" aria-pressed="false"><svg class="theme-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21 13A9 9 0 0 1 11 3a7 7 0 1 0 10 10Z"/></svg><svg class="theme-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="4"/><path d="M12 1v3m0 16v3M1 12h3m16 0h3M4 4l2 2m12 12 2 2M4 20l2-2M18 6l2-2"/></svg></button><?php if ($member) { ?><a class="topbar-account" href="<?php echo BASE_URL; ?>pages/profile.php"><?php echo userAvatar(['username' => $_SESSION['username'], 'id' => $_SESSION['user_id']], 'avatar-sm'); ?><span><?php echo e($_SESSION['username']); ?></span></a><details class="account-dropdown"><summary aria-label="Account menu">⋯</summary><div><a href="<?php echo BASE_URL; ?>pages/new_post.php">Create a post</a><a href="<?php echo BASE_URL; ?>pages/edit_profile.php">Account settings</a><?php if (isAdmin()) { ?><a href="<?php echo BASE_URL; ?>admin/index.php">Admin control center</a><?php } ?><a href="<?php echo BASE_URL; ?>auth/logout.php">Log out</a></div></details><?php } else { ?><a href="<?php echo BASE_URL; ?>auth/login.php">Log in</a><a class="button" href="<?php echo BASE_URL; ?>auth/signup.php">Join Vexa</a><?php } ?></div>
</header>
