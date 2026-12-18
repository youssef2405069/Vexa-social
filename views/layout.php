<?php require __DIR__ . '/navigation-icon.php'; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101513">
    <title><?= e($title) ?> · Vexa</title>

    <link rel="stylesheet" href="assets/style.css?v=2">

    <?php if (in_array($view, ['admin', 'report', 'communities-admin'], true)): ?>
        <link rel="stylesheet" href="assets/admin.css?v=2">
    <?php endif; ?>

    <link rel="stylesheet" href="assets/polish.css?v=1">
    <script defer src="assets/site.js?v=3"></script>
    <?php if ($view === 'account'): ?>
        <script defer src="assets/account.js?v=1"></script>
    <?php endif; ?>

    <?php if (in_array($view, ['admin', 'communities-admin'], true)): ?>
        <script defer src="assets/admin.js?v=3"></script>
    <?php endif; ?>
</head>
<body class="view-<?= e($view) ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="top">
    <div class="bar">
        <a class="brand" aria-label="Vexa." href="<?= e(url()) ?>">
            <span class="brand-mark" aria-hidden="true"></span>
            Vexa<span class="brand-dot">.</span>
        </a>

        <nav class="main-nav" aria-label="Main">
            <?php
            $links = ['feed' => 'Feed'];

            if ($account) {
                $links += [
                    'people' => 'People',
                    'messages' => 'Messages',
                    'notifications' => 'Notifications',
                    'profile' => 'My profile',
                ];
            }

            if (($account['role'] ?? null) === 'admin') {
                $links['admin'] = 'Admin';
            }
            ?>

            <?php foreach ($links as $destination => $label): ?>
                <a
                    href="<?= e(url($destination)) ?>"
                    <?= $view === $destination ? 'aria-current="page"' : '' ?>
                >
                    <?= navIcon($destination) ?>
                    <?= e($label) ?>

                    <?php if ($destination === 'notifications'): ?>
                        <span id="alert-count"></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>

            <?php if ($account): ?>
                <form class="nav-account" method="post" action="<?= e(url('logout')) ?>">
                    <?php formToken(); ?>
                    <button class="quiet" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a class="nav-account" href="<?= e(url('login')) ?>">Sign in</a>
                <a class="button" href="<?= e(url('signup')) ?>">Join Vexa</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="shell" id="main-content" tabindex="-1">
    <?php if (!empty($flash)): ?>
        <p class="notice" role="status"><?= e($flash) ?></p>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <p class="notice error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <?php require __DIR__ . '/' . $view . '.php'; ?>
</main>
</body>
</html>