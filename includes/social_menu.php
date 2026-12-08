<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$member = !empty($_SESSION['user_id']);
$unreadCount = 0;
if ($member) {
    $stmt = $conn->prepare('SELECT COUNT(*) total FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $unreadCount = (int)$stmt->get_result()->fetch_assoc()['total'];
}
$navUser = ['id' => $_SESSION['user_id'] ?? 0, 'username' => $_SESSION['username'] ?? ''];
if ($member) {
    $stmt = $conn->prepare('SELECT id, username, avatar_path FROM users WHERE id = ?');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $navUser = $stmt->get_result()->fetch_assoc() ?: $navUser;
}
?>
<header class="social-nav<?php echo $member ? '' : ' guest-nav'; ?>">
    <div class="social-brand-search">
        <a class="brand" href="<?php echo BASE_URL; ?>index.php"><span class="brand-symbol">v.</span><span class="wordmark">vexaA<span class="brand-edition">THE INTEREST NETWORK</span></span></a>
        <?php if ($member) { ?><form action="<?php echo BASE_URL; ?>pages/explore.php" method="get" class="nav-search"><label class="sr-only" for="nav-query">Search vexaA</label><?php echo socialIcon('search'); ?><input id="nav-query" name="q" type="search" maxlength="100" placeholder="Search vexaA" value="<?php echo e($_GET['q'] ?? ''); ?>"></form><?php } ?>
    </div>
    <?php if ($member) { ?><nav class="social-tabs fb-nav-center" aria-label="Main navigation">
        <a class="fb-tab <?php if (in_array($currentPage, ['home.php', 'index.php'], true)) echo 'active'; ?>" href="<?php echo BASE_URL; ?>pages/home.php" title="Home" aria-label="Home" <?php if (in_array($currentPage, ['home.php', 'index.php'], true)) echo 'aria-current="page"'; ?>>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10l9-7 9 7v10H3Z M9 20v-7h6v7"/></svg><span class="rail-label">Home</span>
        </a>
        <a class="fb-tab <?php if ($currentPage === 'shorts.php') echo 'active'; ?>" href="<?php echo BASE_URL; ?>pages/shorts.php" title="Shorts" aria-label="Shorts" <?php if ($currentPage === 'shorts.php') echo 'aria-current="page"'; ?>>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="4"/><path d="m10 8.5 5 3.5-5 3.5Z"/></svg><span class="rail-label">Shorts</span>
        </a>
        <a class="fb-tab <?php if ($currentPage === 'communities.php') echo 'active'; ?>" href="<?php echo BASE_URL; ?>pages/communities.php" title="Communities" aria-label="Communities" <?php if ($currentPage === 'communities.php') echo 'aria-current="page"'; ?>>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="7" r="3"/><path d="M3 21v-2a6 6 0 0 1 12 0v2 M16 4a3 3 0 0 1 0 6 M21 21v-2a6 6 0 0 0-4-5.5"/></svg><span class="rail-label">Communities</span>
        </a>
        <a class="fb-tab <?php if ($currentPage === 'explore.php') echo 'active'; ?>" href="<?php echo BASE_URL; ?>pages/explore.php" title="Explore" aria-label="Explore" <?php if ($currentPage === 'explore.php') echo 'aria-current="page"'; ?>>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m16 8-2.5 5.5L8 16l2.5-5.5Z"/></svg><span class="rail-label">Explore</span>
        </a>
    </nav>
    <div class="rail-library"><span class="rail-caption">YOUR SPACE</span>
        <a href="<?php echo BASE_URL; ?>pages/saved.php"><?php echo socialIcon('bookmark'); ?><span>Saved collection</span></a>
        <a href="<?php echo BASE_URL; ?>pages/profile.php"><?php echo socialIcon('user'); ?><span>My profile</span></a>
        <a href="<?php echo BASE_URL; ?>pages/interests.php"><?php echo socialIcon('interests'); ?><span>My interests</span></a>
        <a href="<?php echo BASE_URL; ?>pages/chatbot.php"><?php echo socialIcon('sparkles'); ?><span>Vexa assistant</span></a>
    </div>
    <a class="rail-compose button" href="<?php echo BASE_URL; ?>pages/new_post.php"><?php echo socialIcon('plus'); ?> Create a post </a>
    <div class="rail-note">A place for your<br>many sides.</div>
    <?php } ?>
    <div class="social-tools">
        <button type="button" class="theme-toggle" aria-label="Toggle dark mode" aria-pressed="false"><span class="theme-moon"><?php echo socialIcon('moon'); ?></span><span class="theme-sun"><?php echo socialIcon('sun'); ?></span></button>
        <?php if ($member) { ?>
        <a class="round-tool" href="<?php echo BASE_URL; ?>pages/new_post.php" aria-label="Create post"><?php echo socialIcon('plus'); ?></a>
        <a class="round-tool" href="<?php echo BASE_URL; ?>pages/notifications.php" aria-label="Notifications<?php echo $unreadCount ? ', ' . $unreadCount . ' unread' : ''; ?>"><?php echo socialIcon('bell'); ?><?php if ($unreadCount) { ?><b class="nav-count"><?php echo min(99, $unreadCount); ?></b><?php } ?></a>
        <details class="social-account fb-profile-wrap">
            <summary class="fb-avatar-btn" aria-label="Account menu"><?php echo userAvatar($navUser, 'avatar-sm'); ?></summary>
            <div class="fb-dropdown">
                <a class="fb-dropdown-user" href="<?php echo BASE_URL; ?>pages/profile.php">
                    <?php echo userAvatar($navUser); ?>
                    <span class="fb-dropdown-name"><strong><?php echo e($navUser['username']); ?></strong><span>See your profile</span></span>
                </a>
                <hr class="fb-divider">
                <a class="fb-dropdown-item" href="<?php echo BASE_URL; ?>pages/saved.php"><?php echo socialIcon('bookmark'); ?>Saved collection</a>
                <a class="fb-dropdown-item" href="<?php echo BASE_URL; ?>pages/edit_profile.php"><?php echo socialIcon('user'); ?>Account settings</a>
                <a class="fb-dropdown-item" href="<?php echo BASE_URL; ?>pages/interests.php"><?php echo socialIcon('interests'); ?>My interests</a>
                <?php if (isAdmin()) { ?><a class="fb-dropdown-item" href="<?php echo BASE_URL; ?>admin/index.php"><?php echo socialIcon('shield'); ?>Admin control center</a><?php } ?>
                <hr class="fb-divider">
                <a class="fb-dropdown-item fb-logout" href="<?php echo BASE_URL; ?>auth/logout.php"><?php echo socialIcon('logout'); ?>Log out</a>
            </div>
        </details>
        <?php } else { ?><a href="<?php echo BASE_URL; ?>auth/login.php">Log in</a><a class="button button-small" href="<?php echo BASE_URL; ?>auth/signup.php">Join vexaA</a><?php } ?>
    </div>
</header>
