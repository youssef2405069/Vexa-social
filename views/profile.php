<section class="card profile-card">
    <?php if ($person['cover_image']): ?><img class="cover" src="<?= e(url('profile-image',['id'=>$person['id'],'kind'=>'cover'])) ?>" alt=""><?php endif ?>
    <div class="profile-header identity">
        <?php if ($person['avatar_image']): ?><img class="avatar avatar-lg" src="<?= e(url('profile-image',['id'=>$person['id']])) ?>" alt="">
        <?php else: ?><span class="avatar avatar-lg" aria-hidden="true"><?= e(strtoupper(substr($person['username'],0,1))) ?></span><?php endif ?>
        <div><h1><?= e($person['display']) ?></h1><p class="meta">@<?= e($person['username']) ?></p></div>
        <div class="actions push">
            <?php if ($viewer === (int)$person['id']): ?>
                <a class="button" href="<?= e(url('profile-settings')) ?>">Edit profile</a><a class="quiet" href="<?= e(url('saved')) ?>">Saved posts</a>
            <?php elseif ($account && $person['followable']): ?>
                <?php actionButton($person['following'] ? 'unfollow' : 'follow',$person['following'] ? 'Unfollow' : 'Follow',$person['id']) ?>
                <?php if ($canMessage): ?><a class="button" href="<?= e(url('messages',['id'=>$person['id']])) ?>">Message</a><?php endif ?>
            <?php endif ?>
        </div>
    </div>
    <p class="profile-bio"><?= $person['details'] ? e($person['bio']) : 'Bio is private.' ?></p>
    <?php if ($person['created_at']): ?><p class="meta">Joined <?= e(substr($person['created_at'],0,10)) ?></p><?php endif ?>
    <nav class="tabs" aria-label="Profile">
        <?php foreach (['posts'=>'Posts','followers'=>$person['followers'] . ' followers','following'=>$person['following_count'] . ' following','communities'=>'Communities'] as $key=>$label): ?>
            <a href="<?= e(url('profile',['id'=>$person['id'],'tab'=>$key])) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach ?>
    </nav>
</section>
<?php if ($tab === 'posts'): ?>
    <?php require __DIR__ . '/post-list.php' ?>
<?php elseif (!$person['details']): ?>
    <p class="card empty">This member keeps these profile details private.</p>
<?php elseif ($tab === 'communities'): ?>
    <div class="card"><?php if (!$joined): ?><p class="empty">No communities to show.</p><?php endif ?>
        <?php foreach ($joined as $group): ?><div class="list-row"><a href="<?= e(url('feed',['section'=>$group['id']])) ?>"><?= e($group['name']) ?></a></div><?php endforeach ?>
    </div>
<?php else: ?>
    <div class="card"><?php require __DIR__ . '/people-results.php' ?></div>
<?php endif ?>
