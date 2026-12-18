<?php
$totals = [
    'Registered members' => count($members),
    'Suspended members' => count(array_filter(
        $members,
        static fn(array $member): bool => (bool)$member['suspended']
    )),
    'Open reports' => count($reports),
    'Hidden posts' => count(array_filter(
        $posts,
        static fn(array $post): bool => (bool)$post['hidden']
    )),
    'Hidden comments' => count(array_filter(
        $comments,
        static fn(array $comment): bool => (bool)$comment['hidden']
    )),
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
            <p>Manage members, moderate content, and control site features.</p>
        </div>

        <div class="admin-actions">
            <a class="button" href="<?= e(url('communities-admin')) ?>">Manage communities</a>
            <a class="quiet" href="setup-admin.php">Create admin account</a>
            <a class="quiet" href="<?= e(url('report')) ?>">Generate 30-day report</a>
        </div>
    </header>

    <dl class="admin-metrics" aria-label="Platform totals">
        <?php foreach ($totals as $label => $count): ?>
            <div>
                <dt><?= e($label) ?></dt>
                <dd><?= e(number_format($count)) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>

    <nav class="admin-actions admin-shortcuts" aria-label="Administration sections">
        <a href="#members" data-admin-jump>Member list</a>
        <a href="#posts" data-admin-jump>Post queue</a>
        <a href="#comments" data-admin-jump>Comment queue</a>
        <a href="#reports" data-admin-jump>Reports</a>
        <a href="#audit-log" data-admin-jump>Audit log</a>
        <a href="#features">Feature settings</a>
    </nav>

    <div class="admin-columns">
        <div class="admin-panels">
            <?php foreach ($panels as $key => $panel): ?>
                <?php
                $isMember = $key === 'members';
                $isPost = $key === 'posts';
                $contentType = $isPost ? 'post' : 'comment';
                $normalLabel = $isMember ? 'Active' : 'Visible';
                $restrictedLabel = $isMember ? 'Suspended' : 'Hidden';
                ?>

                <details class="admin-card" id="<?= e($key) ?>"<?= $isMember ? ' open' : '' ?>>
                    <summary><?= e($panel['title']) ?></summary>

                    <div class="admin-filter" data-admin-controls hidden>
                        <label>
                            Search
                            <input
                                type="search"
                                data-admin-search
                                placeholder="<?= $isMember ? 'Username or display name' : 'Content or author' ?>"
                            >
                        </label>

                        <label>
                            Status
                            <select data-admin-status>
                                <option value="">All statuses</option>
                                <option value="normal"><?= e($normalLabel) ?></option>
                                <option value="restricted"><?= e($restrictedLabel) ?></option>
                            </select>
                        </label>
                    </div>

                    <p class="admin-result" data-admin-result role="status">
                        <?= $panel['items'] ? '' : 'Nothing to review here yet.' ?>
                    </p>

                    <?php foreach ($panel['items'] as $item): ?>
                        <?php
                        $restricted = (bool)($isMember ? $item['suspended'] : $item['hidden']);
                        $title = $isMember
                            ? '@' . $item['username']
                            : ($item['title'] ?? $item['content']);
                        $subtitle = $isMember
                            ? $item['display']
                            : 'By @' . $item['username'];
                        $id = (int)$item['id'];
                        ?>

                        <article
                            class="comment admin-row"
                            data-admin-row="<?= $restricted ? 'restricted' : 'normal' ?>"
                        >
                            <div class="admin-row-text" data-admin-text>
                                <strong><?= e($title) ?></strong>
                                <p><?= e($subtitle) ?></p>
                            </div>

                            <span class="admin-status<?= $restricted ? ' admin-status-restricted' : '' ?>">
                                <?= e($restricted ? $restrictedLabel : $normalLabel) ?>
                            </span>

                            <div class="admin-actions">
                                <?php if ($isMember): ?>
                                    <?php
                                    actionButton(
                                        $restricted ? 'reactivate' : 'suspend',
                                        $restricted ? 'Reactivate' : 'Suspend',
                                        $id
                                    );
                                    actionButton('delete-member', 'Delete account', $id, true);
                                    ?>
                                <?php else: ?>
                                    <?php if ($isPost): ?>
                                        <a class="quiet" href="<?= e(url('post', [
                                            'id' => $id,
                                            'review' => 1,
                                        ])) ?>">Review</a>
                                    <?php endif; ?>

                                    <?php
                                    actionButton(
                                        ($restricted ? 'restore-' : 'hide-') . $contentType,
                                        $restricted ? 'Restore' : 'Hide',
                                        $id
                                    );
                                    ?>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </details>
            <?php endforeach; ?>
            <details class="admin-card" id="reports">
                <summary>Reported posts</summary>
                <?php if (!$reports): ?><p class="hint">No open reports.</p><?php endif ?>
                <?php foreach ($reports as $report): ?>
                    <div class="comment"><strong><?= e($report['title']) ?></strong>
                        <p><?= e($report['reason']) ?></p>
                        <p class="meta">Reported by @<?= e($report['username']) ?> · <?= e($report['created_at']) ?></p>
                        <div class="actions">
                            <a class="quiet" href="<?= e(url('post',['id'=>$report['post_id'],'review'=>1])) ?>">Review post</a>
                            <?php actionButton('hide-post','Hide post',$report['post_id']) ?>
                            <?php actionButton('resolve-report','Resolve report',$report['id']) ?>
                        </div>
                    </div>
                <?php endforeach ?>
            </details>
            <details class="admin-card" id="audit-log">
                <summary>Recent moderation activity</summary>
                <?php if (!$log): ?><p class="hint">No recorded actions yet.</p><?php endif ?>
                <?php foreach ($log as $entry): ?>
                    <div class="list-row"><div><strong><?= e(ucfirst(str_replace('-',' ',$entry['action']))) ?></strong>
                        <?php if ($entry['subject_id']): ?><span class="meta"> · Record <?= e($entry['subject_id']) ?></span><?php endif ?>
                        <p class="meta"><?= e($entry['username'] ?? 'Former member') ?> · <?= e($entry['created_at']) ?></p></div></div>
                <?php endforeach ?>
            </details>

        </div>

        <section class="admin-card" id="features">
            <h2>Platform features</h2>
            <p class="hint">Changes apply to all members.</p>

            <form class="fields" method="post" action="<?= e(url('features')) ?>">
                <?php formToken(); ?>

                <label class="check">
                    <input
                        type="checkbox"
                        name="comments"
                        <?= $settings['comments'] ? 'checked' : '' ?>
                    >
                    Allow new comments
                </label>

                <label class="check">
                    <input
                        type="checkbox"
                        name="messaging"
                        <?= $settings['messaging'] ? 'checked' : '' ?>
                    >
                    Enable messaging
                </label>

                <button class="button" type="submit">Save features</button>
            </form>
        </section>
    </div>
</div>