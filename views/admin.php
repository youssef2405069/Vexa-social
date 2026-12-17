<header class="feed-head"><h1>Administration</h1><a class="button" href="<?= e(url('report')) ?>">Generate 30-day report</a></header>
<section class="card">
    <h2>Platform features</h2>
    <form class="fields" method="post" action="<?= e(url('features')) ?>">
        <?php formToken() ?>
        <label class="check"><input type="checkbox" name="comments" <?= $settings['comments'] ? 'checked' : '' ?>> Allow new comments</label>
        <label class="check"><input type="checkbox" name="messaging" <?= $settings['messaging'] ? 'checked' : '' ?>> Enable messaging</label>
        <button class="button">Save features</button>
    </form>
</section>
<details class="card" open>
    <summary>Members</summary>
    <?php if (!$members): ?><p>No registered members.</p><?php endif ?>
    <?php foreach ($members as $member): ?>
        <div class="comment actions">
            <span>@<?= e($member['username']) ?> · <?= $member['suspended'] ? 'Suspended' : 'Active' ?></span>
            <?php actionButton($member['suspended'] ? 'reactivate' : 'suspend', $member['suspended'] ? 'Reactivate' : 'Suspend', $member['id']) ?>
            <?php actionButton('delete-member','Delete account',$member['id'],true) ?>
        </div>
    <?php endforeach ?>
</details>
<?php foreach (['post'=>$posts,'comment'=>$comments] as $type=>$items): ?>
    <details class="card">
        <summary><?= e(ucfirst($type)) ?> moderation</summary>
        <?php if (!$items): ?><p>Nothing to review.</p><?php endif ?>
        <?php foreach ($items as $item): ?>
            <div class="comment actions">
                <span>@<?= e($item['username']) ?> · <?= e($item['title'] ?? $item['content']) ?> · <?= $item['hidden'] ? 'Hidden' : 'Visible' ?></span>
                <?php if ($type === 'post'): ?><a href="<?= e(url('post',['id'=>$item['id'],'review'=>1])) ?>">Review</a><?php endif ?>
                <?php actionButton(($item['hidden'] ? 'restore-' : 'hide-') . $type, $item['hidden'] ? 'Restore' : 'Hide', $item['id']) ?>
            </div>
        <?php endforeach ?>
    </details>
<?php endforeach ?>
