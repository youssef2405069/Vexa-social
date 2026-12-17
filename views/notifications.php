<section class="card">
    <header class="feed-head"><h1>Notifications</h1><?php actionButton('read','Mark all read',0) ?></header>
    <div id="notice-list" <?= $pageNumber === 1 ? 'data-live' : '' ?> aria-live="polite">
        <?php require __DIR__ . '/notice-list.php' ?>
        <?php require __DIR__ . '/pager.php' ?>
    </div>
</section>
