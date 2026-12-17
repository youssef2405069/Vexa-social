<article class="card post-detail">
    <p class="meta post-meta">
        <span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($post['username'],0,1))) ?></span>
        <span class="tag" data-community="<?= e($post['community']) ?>"><?= e($post['community']) ?></span>
        <a href="<?= e(url('profile',['id'=>$post['user_id']])) ?>">@<?= e($post['username']) ?></a></p>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($review): ?><p class="hint">Admin review · <?= $post['hidden'] ? 'Hidden' : 'Visible to its audience' ?></p><?php endif ?>
    <p class="post-content"><?= e($post['content']) ?></p>
    <?php if ($post['link']): ?>
        <p class="totals"><a href="<?= e($post['link']) ?>" rel="noopener noreferrer">Open shared link</a></p>
    <?php endif ?>
    <?php if ($post['media']): ?>
        <?php $source = e(url('media',['id'=>$post['id']] + ($review ? ['review'=>1] : []))) ?>
        <?php if (preg_match('/\.(mp4|webm)$/D',$post['media'])): ?>
            <video class="attachment" controls preload="metadata" src="<?= $source ?>"></video>
        <?php else: ?>
            <img class="attachment" alt="<?= e($post['title']) ?>" src="<?= $source ?>">
        <?php endif ?>
    <?php endif ?>
    <?php if ($details): ?>
        <dl class="details">
            <?php foreach ($details as $field): ?>
                <div><dt><?= e($field['name']) ?></dt><dd><?= e($field['value']) ?></dd></div>
            <?php endforeach ?>
        </dl>
    <?php endif ?>
    <footer class="actions">
        <span><?= e($post['likes']) ?> likes · <?= e($post['shares']) ?> shares</span>
        <?php if ($account && !$review): ?>
            <?php actionButton($post['liked'] ? 'unlike' : 'like', $post['liked'] ? 'Unlike' : 'Like', $post['id']) ?>
            <?php if ($post['visibility'] !== 'private') actionButton('share','Share',$post['id']) ?>
            <?php if ($viewer === (int)$post['user_id']): ?>
                <a class="quiet" href="<?= e(url('edit',['id'=>$post['id']])) ?>">Edit</a>
                <?php actionButton('delete-post','Delete',$post['id'],true) ?>
            <?php endif ?>
        <?php endif ?>
    </footer>
    <?php if ($showShare && !$review): ?>
        <?php $link = url('post',['id'=>$post['id']]) ?>
        <label class="fields">Post link <input readonly data-share value="<?= e($link) ?>"></label>
        <div class="actions">
            <a href="<?= e($link) ?>">Open post link</a>
            <button class="quiet" type="button" id="copy-link" hidden>Copy link</button>
            <span id="copy-status" role="status"></span>
        </div>
    <?php endif ?>
</article>
<section class="card">
    <h2>Comments</h2>
    <?php if (!$comments): ?><p class="hint">No comments yet.</p><?php endif ?>
    <?php foreach ($comments as $comment): ?>
        <p class="comment"><strong>@<?= e($comment['username']) ?></strong> <?= e($comment['content']) ?></p>
    <?php endforeach ?>
    <?php if ($account && !$review && $settings['comments']): ?>
        <form class="fields" method="post" action="<?= e(url('comment')) ?>">
            <?php formToken() ?>
            <input type="hidden" name="id" value="<?= e($post['id']) ?>">
            <label>Your comment <input name="content" required maxlength="<?= Input::COMMENT_LIMIT ?>" value="<?= e($commentDraft) ?>"></label>
            <button class="button">Comment</button>
        </form>
    <?php elseif (!$settings['comments']): ?>
        <p class="hint">New comments are disabled.</p>
    <?php endif ?>
</section>
