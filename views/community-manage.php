<header class="page-head"><div><h1><?= e($title) ?></h1><a href="<?= e(url('feed',['section'=>$community['id']])) ?>">Back to community</a></div></header>
<section class="card">
    <h2>Community rules</h2>
    <form class="fields" method="post" action="<?= e(url('community-rules')) ?>">
        <?php formToken() ?><input type="hidden" name="id" value="<?= e($community['id']) ?>">
        <label>Rules<textarea name="rules" rows="6" maxlength="1500"><?= e($community['rules']) ?></textarea></label>
        <button class="button">Save rules</button>
    </form>
</section>
<section class="card">
    <h2>Members</h2>
    <?php if (!$members): ?><p class="empty">No members to manage.</p><?php endif ?>
    <?php foreach ($members as $member): ?>
        <div class="list-row">
            <a href="<?= e(url('profile',['id'=>$member['id']])) ?>">@<?= e($member['username']) ?></a>
            <span class="tag"><?= (int)$community['owner_id'] === (int)$member['id'] ? 'Owner' : e(ucfirst($member['role'])) ?></span>
            <?php if (($platformAdmin || (int)$community['owner_id'] === $viewer) && (int)$community['owner_id'] !== (int)$member['id']): ?>
                <div class="actions">
                    <?php $actions = [($member['role'] === 'moderator' ? 'community-demote' : 'community-promote')
                        => $member['role'] === 'moderator' ? 'Remove moderator role' : 'Make moderator','community-remove'=>'Remove member']; ?>
                    <?php if ($platformAdmin) $actions['community-owner'] = 'Transfer ownership'; ?>
                    <?php foreach ($actions as $action=>$label): ?>
                        <form method="post" action="<?= e(url($action)) ?>">
                            <?php formToken() ?><input type="hidden" name="id" value="<?= e($community['id']) ?>">
                            <input type="hidden" name="target" value="<?= e($member['id']) ?>"><button class="quiet"><?= e($label) ?></button>
                        </form>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    <?php endforeach ?>
</section>
<section class="card">
    <h2>Post moderation</h2>
    <?php if (!$pendingPosts): ?><p class="empty">No posts to review.</p><?php endif ?>
    <?php foreach ($pendingPosts as $item): ?>
        <div class="list-row">
            <a href="<?= e(url('post',['id'=>$item['id']] + ($platformAdmin ? ['review'=>1] : []))) ?>"><?= e($item['title']) ?></a>
            <form method="post" action="<?= e(url($item['hidden'] ? 'community-restore' : 'community-hide')) ?>">
                <?php formToken() ?><input type="hidden" name="id" value="<?= e($community['id']) ?>">
                <input type="hidden" name="target" value="<?= e($item['id']) ?>">
                <button class="quiet"><?= $item['hidden'] ? 'Restore post' : 'Hide post' ?></button>
            </form>
        </div>
    <?php endforeach ?>
</section>
