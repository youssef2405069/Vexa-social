<?php if (!$posts): ?><p class="card">No posts to show.</p><?php endif ?>
<?php foreach ($posts as $item): ?>
    <article class="card post-card">
        <p class="meta post-meta">
            <span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($item['username'],0,1))) ?></span>
            <a href="<?= e(url('profile',['id'=>$item['user_id']])) ?>">@<?= e($item['username']) ?></a>
            <span class="tag" data-community="<?= e($item['community']) ?>"><?= e($item['community']) ?></span>
        </p>
        <h2><a href="<?= e(url('post',['id'=>$item['id']])) ?>"><?= e($item['title']) ?></a></h2>
        <?php if ($item['content'] !== ''): ?><p class="post-content"><?= e($item['content']) ?></p><?php endif ?>
        <?php if ($item['media']): ?><p class="meta"><?= preg_match('/\.(mp4|webm)$/D', $item['media']) ? 'Video' : 'Photo' ?> attached</p><?php endif ?>
        <p class="meta totals"><?= e($item['likes']) ?> likes · <?= e($item['shares']) ?> shares</p>
    </article>
<?php endforeach ?>
<?php require __DIR__ . '/pager.php' ?>
