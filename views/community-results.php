<?php if (!$communities): ?><p class="card empty">No communities match your search.</p><?php endif ?>
<div class="tile-grid">
    <?php foreach ($communities as $group): ?>
        <article class="card community-tile">
            <?php if ($group['image']): ?><img class="cover" src="<?= e(url('community-image',['id'=>$group['id']])) ?>" loading="lazy" alt=""><?php endif ?>
            <div class="identity">
                <?php if ($group['icon_image']): ?>
                    <img class="avatar" src="<?= e(url('community-image',['id'=>$group['id'],'kind'=>'icon'])) ?>" loading="lazy" alt="">
                <?php else: ?><span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($group['name'],0,1))) ?></span><?php endif ?>
                <div><h3><a href="<?= e(url('feed',['section'=>$group['id']])) ?>"><?= e($group['name']) ?></a></h3>
                    <p class="meta"><?= e($group['member_count']) ?> members<?= $group['category'] ? ' · ' . e($group['category']) : '' ?></p></div>
            </div>
            <p><?= e($group['description']) ?></p>
            <?php if ($account && !$group['joined']): ?><?php actionButton('join-community','Join community',$group['id']) ?><?php endif ?>
            <?php if ($group['joined']): ?><span class="tag">Joined</span><?php endif ?>
        </article>
    <?php endforeach ?>
</div>
