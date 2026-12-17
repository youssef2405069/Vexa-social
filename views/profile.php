<section class="card profile-card">
    <span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($person['username'],0,1))) ?></span>
    <h1><?= e($person['display']) ?></h1>
    <p class="meta">@<?= e($person['username']) ?></p>
    <p><?= $person['details'] ? e($person['bio']) : 'Bio is private.' ?></p>
    <div class="actions">
        <?php if ($viewer === (int)$person['id']): ?>
            <a class="button" href="<?= e(url('profile-settings')) ?>">Edit profile</a>
        <?php elseif ($account && $person['followable']): ?>
            <?php actionButton($person['following'] ? 'unfollow' : 'follow',$person['following'] ? 'Unfollow' : 'Follow',$person['id']) ?>
        <?php endif ?>
    </div>
</section>
<?php require __DIR__ . '/post-list.php' ?>
