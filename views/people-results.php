<?php if (!$people): ?><p class="empty">No people match yet.</p><?php endif ?>
<?php foreach ($people as $person): ?>
    <div class="list-row" data-username="<?= e($person['username']) ?>">
        <div class="identity">
            <span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($person['username'],0,1))) ?></span>
            <div><a class="name" href="<?= e(url('profile',['id'=>$person['id']])) ?>"><?= e($person['display']) ?></a>
                <p class="meta">@<?= e($person['username']) ?> · <?= e($person['followers']) ?> followers</p></div>
        </div>
        <?php if ($account && $viewer !== (int)$person['id']): ?>
            <?php actionButton($person['following'] ? 'unfollow' : 'follow',$person['following'] ? 'Unfollow' : 'Follow',$person['id']) ?>
        <?php endif ?>
    </div>
<?php endforeach ?>
