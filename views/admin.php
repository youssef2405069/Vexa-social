<?php
$totals = [
    'Registered members' => count($members),
    'Suspended members' => count(array_filter($members, fn($row) => (bool)$row['suspended'])),
    'Hidden posts' => count(array_filter($posts, fn($row) => (bool)$row['hidden'])),
    'Hidden comments' => count(array_filter($comments, fn($row) => (bool)$row['hidden'])),
];

$panels = [
    'members' => ['title' => 'Members', 'items' => $members],
    'posts' => ['title' => 'Post moderation', 'items' => $posts],
    'comments' => ['title' => 'Comment moderation', 'items' => $comments],
];
?>

<div class="admin-dashboard">
    <header class="admin-hero">
        <div>
            <p class="admin-eyebrow">Vexa Admin</p>
            <h1>Administration</h1>
            <p>Manage members, review content, and control site features.</p>
        </div>

        <div class="admin-actions">
            <a class="button" href="setup-admin.php">Create admin account</a>
            <a class="quiet" href="<?= e(url('report')) ?>">Generate 30-day report</a>
        </div>
    </header>

    <dl class="admin-metrics" aria-label="Current platform totals">
        <?php foreach ($totals as $label => $number): ?>
            <div>
                <dt><?= e($label) ?></dt>
                <dd><?= e(number_format($number)) ?></dd>
            </div>
        <?php endforeach ?>
    </dl>

    <nav class="admin-actions admin-shortcuts" aria-label="Admin sections">
        <a href="#members" data-admin-jump>Member list</a>
        <a href="#posts" data-admin-jump>Post queue</a>
        <a href="#comments" data-admin-jump>Comment queue</a>
        <a href="#features">Feature settings</a>
    </nav>

    <div class="admin-columns">
        <div class="admin-panels">
            <?php foreach ($panels as $key => $panel): ?>
                <?php
                $isMember = $key === 'members';
                $isPost = $key === 'posts';
                $type = $isPost ? 'post' : 'comment';
                ?>

                <details class="admin-card" id="<?= e($key) ?>"<?= $isMember ? ' open' : '' ?>>
                    <summary><?= e($panel['title']) ?></summary>

                    <div class="admin-filter" data-admin-controls hidden>
                        <label>Search
                            <input type="search" data-admin-search
                                   placeholder="<?= $isMember ? 'Search members' : 'Search content or author' ?>">
                        </label>

                        <label>Status
                            <select data-admin-status>
                                <option value="">All statuses</option>
                                <option value="normal"><?= $isMember ? 'Active' : 'Visible' ?></option>
                                <option value="restricted"><?= $isMember ? 'Suspended' : 'Hidden' ?></option>
                            </select>
                        </label>
                    </div>

                    <p class="hint" data-admin-result role="status">
                        <?= $panel['items'] ? '' : 'Nothing to review here yet.' ?>
                    </p>

                    <?php foreach ($panel['items'] as $item): ?>
                        <?php
                        $restricted = (bool)($isMember ? $item['suspended'] : $item['hidden']);
                        $label = $isMember
                            ? ($restricted ? 'Suspended' : 'Active')
                            : ($restricted ? 'Hidden' : 'Visible');

                        $title = $isMember
                            ? '@' . $item['username']
                            : ($item['title'] ?? $item['content']);
                        ?>

                        <article class="comment admin-row"
                                 data-admin-row="<?= $restricted ? 'restricted' : 'normal' ?>">
                            <div class="admin-row-text" data-admin-text>
                                <strong><?= e($title) ?></strong>
                                <?php if ($isMember): ?>
                                    <p><?= e($item['display']) ?></p>
                                <?php else: ?>
                                    <p>By @<?= e($item['username']) ?></p>
                                <?php endif ?>
                            </div>

                            <span class="admin-status<?= $restricted ? ' restricted' : '' ?>">
                                <?= e($label) ?>
                            </span>

                            <div class="admin-actions">
                                <?php if ($isMember): ?>
                                    <?php actionButton(
                                        $restricted ? 'reactivate' : 'suspend',
                                        $restricted ? 'Reactivate' : 'Suspend',
                                        (int)$item['id']
                                    ); ?>
                                    <?php actionButton('delete-member', 'Delete account', (int)$item['id'], true); ?>
                                <?php else: ?>
                                    <?php if ($isPost): ?>
                                        <a class="quiet"
                                           href="<?= e(url('post', ['id'=>$item['id'], 'review'=>1])) ?>">
                                            Review
                                        </a>
                                    <?php endif ?>

                                    <?php actionButton(
                                        ($restricted ? 'restore-' : 'hide-') . $type,
                                        $restricted ? 'Restore' : 'Hide',
                                        (int)$item['id']
                                    ); ?>
                                <?php endif ?>
                            </div>
                        </article>
                    <?php endforeach ?>
                </details>
            <?php endforeach ?>
        </div>

        <section class="admin-card" id="features">
            <h2>Platform features</h2>
            <p class="hint">Changes apply to all members.</p>

            <form class="fields" method="post" action="<?= e(url('features')) ?>">
                <?php formToken(); ?>

                <label class="check">
                    <input type="checkbox" name="comments" <?= $settings['comments'] ? 'checked' : '' ?>>
                    Allow new comments
                </label>

                <label class="check">
                    <input type="checkbox" name="messaging" <?= $settings['messaging'] ? 'checked' : '' ?>>
                    Enable messaging
                </label>

                <button class="button" type="submit">Save features</button>
            </form>
        </section>
    </div>
</div>