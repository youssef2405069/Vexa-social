<?php require __DIR__ . '/navigation-icon.php'; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111218">
    <script src="assets/theme.js?v=1"></script>
    <title><?= e($title) ?> · Vexa</title>
    <link rel="stylesheet" href="assets/style.css?v=4">
    <?php if (in_array($view,['admin','report','communities-admin'],true)): ?>
        <link rel="stylesheet" href="assets/admin.css?v=4">
    <?php endif ?>
    <link rel="stylesheet" href="assets/polish.css?v=4">
    <script defer src="assets/site.js?v=4"></script>
    <?php if ($view === 'account'): ?><script defer src="assets/account.js?v=1"></script><?php endif ?>
    <?php if ($view === 'post-form' || !empty($publishedDraft)): ?><script defer src="assets/drafts.js?v=1"></script><?php endif ?>
    <?php if ($view === 'messages'): ?><script defer src="assets/messages.js?v=1"></script><?php endif ?>
    <?php if ($account): ?><script defer src="assets/notifications.js?v=1"></script><?php endif ?>
    <?php if (in_array($view,['admin','communities-admin'],true)): ?><script defer src="assets/admin.js?v=4"></script><?php endif ?>
</head>
<body class="view-<?= e($view) ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="top">
    <div class="bar">
        <a class="brand" href="<?= e(url($account ? 'feed' : 'landing')) ?>"><span class="brand-mark" aria-hidden="true">V</span>Vexa</a>
        <form class="global-search compact-search" method="get" action="index.php">
            <input type="hidden" name="page" value="explore">
            <label class="sr-only" for="global-search">Search Vexa</label>
            <input id="global-search" type="search" name="q" maxlength="100" placeholder="Search Vexa">
            <button class="quiet" aria-label="Search"><?= navIcon('explore') ?></button>
        </form>
        <div class="account-nav">
            <button class="quiet theme-toggle" type="button" data-theme-toggle hidden>
                <span data-theme-icon aria-hidden="true">☀</span>
                <span data-theme-label>Day mode</span>
            </button>
            <?php if ($account): ?>
                <details class="notification-menu" id="notification-menu">
                    <summary class="quiet" aria-label="Recent notifications"><?= navIcon('notifications') ?><span id="alert-count"></span></summary>
                    <div class="notification-popover">
                        <div class="row-head"><h2>Notifications</h2><a href="<?= e(url('notifications')) ?>">See all</a></div>
                        <div id="notification-preview"><p class="hint">Open the notification center to see your activity.</p></div>
                    </div>
                </details>
                <a class="identity account-link" href="<?= e(url('profile')) ?>">
                    <?php if ($account['avatar_image']): ?><img class="avatar" alt="" src="<?= e(url('profile-image',['id'=>$account['id']])) ?>">
                    <?php else: ?><span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($account['username'],0,1))) ?></span><?php endif ?>
                    <span class="account-name"><?= e($account['display']) ?></span>
                </a>
                <form method="post" action="<?= e(url('logout')) ?>"><?php formToken(); ?><button class="quiet">Sign out</button></form>
            <?php else: ?>
                <a class="quiet" href="<?= e(url('login')) ?>">Sign in</a><a class="button" href="<?= e(url('signup')) ?>">Join Vexa</a>
            <?php endif ?>
        </div>
    </div>
</header>

<div class="site-frame">
    <?php if ($view !== 'landing'): ?>
    <nav class="main-nav" aria-label="Main">
        <?php
        $links = ['feed'=>'Home','explore'=>'Explore','communities'=>'Communities'];
        if ($account) $links += ['following'=>'Following','messages'=>'Messages','notifications'=>'Notifications',
            'profile'=>'My profile','saved'=>'Saved','profile-settings'=>'Settings'];
        if (($account['role'] ?? '') === 'admin') $links['admin'] = 'Admin';
        $current = match (true) {
            $view === 'feed' && !empty($section), $view === 'community-manage' => 'communities',
            $view === 'feed' && ($mode ?? '') === 'following' => 'following',
            in_array($view,['report','communities-admin'],true) => 'admin',
            default => $view,
        };
        ?>
        <?php foreach ($links as $destination=>$label): ?>
            <?php $href = $destination === 'following' ? url('feed',['mode'=>'following']) : url($destination); ?>
            <a href="<?= e($href) ?>" <?= $current === $destination ? 'aria-current="page"' : '' ?>>
                <?= navIcon($destination) ?><span><?= e($label) ?></span>
            </a>
        <?php endforeach ?>
    </nav>
    <?php endif ?>
    <main class="shell" id="main-content" tabindex="-1" <?= !empty($publishedDraft) ? 'data-published-draft="' . e($publishedDraft) . '"' : '' ?>>
        <?php if (!empty($flash)): ?><p class="notice" role="status"><?= e($flash) ?></p><?php endif ?>
        <?php if (!empty($error)): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif ?>
        <?php require __DIR__ . '/' . $view . '.php'; ?>
    </main>
</div>
</body>
</html>
