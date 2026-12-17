<div class="admin-dashboard">
    <header class="admin-hero">
        <div>
            <p class="admin-eyebrow">Last 30 days</p>
            <h1>Engagement report</h1>
            <p>New members, new posts, and messages sent.</p>
        </div>

        <a class="quiet" href="<?= e(url('admin')) ?>">Back to administration</a>
    </header>

    <dl class="admin-metrics report-metrics" aria-label="30-day activity">
        <?php foreach (['members'=>'New members', 'posts'=>'New posts', 'messages'=>'Messages sent'] as $key => $label): ?>
            <div>
                <dt><?= e($label) ?></dt>
                <dd><?= e(number_format((int)$totals[$key])) ?></dd>
            </div>
        <?php endforeach ?>
    </dl>

    <section class="admin-card">
        <h2>Popular posts</h2>
        <p class="hint">The top 10 eligible posts by likes, comments, and share actions.</p>

        <?php if (!$popular): ?>
            <p class="hint">No eligible posts.</p>
        <?php else: ?>
            <ol class="admin-ranking">
                <?php foreach ($popular as $item): ?>
                    <li>
                        <strong><?= e($item['title']) ?></strong>
                        <span><?= e($item['likes']) ?> likes · <?= e($item['comments']) ?> comments · <?= e($item['shares']) ?> shares</span>
                    </li>
                <?php endforeach ?>
            </ol>
        <?php endif ?>
    </section>
</div>