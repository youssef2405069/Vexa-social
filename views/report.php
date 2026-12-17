<section class="card">
    <h1>Engagement report</h1>
    <p>Last 30 days</p>
    <ul>
        <li>New members · <?= e($totals['members']) ?></li>
        <li>New posts · <?= e($totals['posts']) ?></li>
        <li>Messages sent · <?= e($totals['messages']) ?></li>
    </ul>
    <h2>Popular posts</h2>
    <p class="hint">Public and member-visible posts created in the last 30 days, ranked by likes, comments and shares.</p>
    <?php if (!$popular): ?><p>No eligible posts.</p><?php endif ?>
    <ol>
        <?php foreach ($popular as $item): ?>
            <li><strong><?= e($item['title']) ?></strong> · <?= e($item['likes']) ?> likes · <?= e($item['comments']) ?> comments · <?= e($item['shares']) ?> shares</li>
        <?php endforeach ?>
    </ol>
    <a href="<?= e(url('admin')) ?>">Back to administration</a>
</section>
