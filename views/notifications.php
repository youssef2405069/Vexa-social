<header class="page-head">
    <div><h1>Notifications</h1><p>Activity from your posts, connections and conversations.</p></div>
    <?php actionButton('read','Mark all read',0) ?>
</header>
<section class="card" id="notice-list" <?= $pageNumber === 1 ? 'data-live' : '' ?> aria-live="polite">
    <?php require __DIR__ . '/notice-list.php' ?>
    <?php require __DIR__ . '/pager.php' ?>
</section>
