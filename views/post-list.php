<?php if (!$posts): ?><p class="card empty">No posts to show.</p><?php endif ?>
<?php foreach ($posts as $item): ?>
    <article class="card post-card">
        <header class="post-meta">
            <?php if ($item['has_avatar']): ?>
                <img class="avatar" src="<?= e(url('profile-image',['id'=>$item['user_id']])) ?>" loading="lazy" alt="">
            <?php else: ?><span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($item['username'],0,1))) ?></span><?php endif ?>
            <div><a class="name" href="<?= e(url('profile',['id'=>$item['user_id']])) ?>"><?= e($item['display']) ?></a>
                <p class="meta">@<?= e($item['username']) ?> · <time datetime="<?= e(str_replace(' ','T',$item['created_at'])) ?>"><?= e(substr($item['created_at'],0,16)) ?></time></p>
            </div>
            <a class="tag push" data-community="<?= e($item['community']) ?>" href="<?= e(url('feed',['section'=>$item['section_id']])) ?>"><?= e($item['community']) ?></a>
        </header>
        <?php if ($item['demo']): ?><span class="tag">Demo post</span><?php endif ?>
        <h2><a href="<?= e(url('post',['id'=>$item['id']])) ?>"><?= e($item['title']) ?></a></h2>
        <?php if ($item['content'] !== ''): ?><p class="post-content"><?= socialText($item['content']) ?></p><?php endif ?>
        <?php if ($item['media']): ?>
            <?php $src = e(url('media',['id'=>$item['id']])) ?>
            <?php if (preg_match('/\.(mp4|webm)$/D',$item['media'])): ?><video class="attachment" controls preload="none" src="<?= $src ?>"></video>
            <?php else: ?><img class="attachment" src="<?= $src ?>" loading="lazy" alt="<?= e($item['title']) ?>"><?php endif ?>
        <?php endif ?>
        <footer class="actions post-actions">
            <?php if ($account): ?>
                <?php actionButton($item['liked'] ? 'unlike' : 'like',($item['liked'] ? 'Unlike' : 'Like') . ' · ' . $item['likes'],$item['id']) ?>
            <?php else: ?><span class="meta"><?= e($item['likes']) ?> likes</span><?php endif ?>
            <a class="quiet" href="<?= e(url('post',['id'=>$item['id']])) ?>#comments"><?= e($item['comment_count']) ?> comments</a>
            <?php if ($account && $item['visibility'] !== 'private') actionButton('share','Share · ' . $item['shares'],$item['id']) ?>
            <?php if ($account) actionButton($item['saved'] ? 'unbookmark' : 'bookmark',$item['saved'] ? 'Unsave' : 'Save',$item['id']) ?>
            <?php if ($account): ?>
                <details class="post-menu"><summary class="quiet">More</summary>
                    <a href="<?= e(url('post',['id'=>$item['id']])) ?>">Open post</a>
                    <?php if ($viewer === (int)$item['user_id']): ?>
                        <a href="<?= e(url('edit',['id'=>$item['id']])) ?>">Edit</a><?php actionButton('delete-post','Delete',$item['id'],true) ?>
                    <?php else: ?><a href="<?= e(url('post',['id'=>$item['id']])) ?>#report-post">Report</a><?php endif ?>
                </details>
            <?php endif ?>
        </footer>
    </article>
<?php endforeach ?>
<?php require __DIR__ . '/pager.php' ?>
