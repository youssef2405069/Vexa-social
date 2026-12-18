<article class="card post-detail">
    <p class="meta post-meta">
        <?php if ($post['has_avatar']): ?><img class="avatar" src="<?= e(url('profile-image',['id'=>$post['user_id']])) ?>" alt="">
        <?php else: ?><span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($post['username'],0,1))) ?></span><?php endif ?>
        <span class="tag" data-community="<?= e($post['community']) ?>"><?= e($post['community']) ?></span>
        <a href="<?= e(url('profile',['id'=>$post['user_id']])) ?>"><?= e($post['display']) ?></a> <span class="meta">@<?= e($post['username']) ?></span></p>
    <p class="meta"><?= e(substr($post['created_at'],0,16)) ?></p>
    <?php if ($post['demo']): ?><span class="tag">Demo post</span><?php endif ?>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($review): ?><p class="hint">Admin review · <?= $post['hidden'] ? 'Hidden' : 'Visible to its audience' ?></p><?php endif ?>
    <p class="post-content"><?= socialText($post['content']) ?></p>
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
            <?php actionButton($post['saved'] ? 'unbookmark' : 'bookmark',$post['saved'] ? 'Unsave' : 'Save',$post['id']) ?>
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
    <?php if ($account && !$review && $viewer !== (int)$post['user_id']): ?>
        <details id="report-post" class="post-report">
            <summary>Report post</summary>
            <form class="fields" method="post" action="<?= e(url('report-post')) ?>">
                <?php formToken() ?><input type="hidden" name="id" value="<?= e($post['id']) ?>">
                <label>Reason<textarea name="reason" required maxlength="320" rows="3"></textarea></label>
                <button class="button">Send report</button>
            </form>
        </details>
    <?php endif ?>
</article>
<section class="card" id="comments">
    <h2>Comments</h2>
    <?php if (!$comments): ?><p class="hint">No comments yet.</p><?php endif ?>
    <?php $visibleComments = array_column($comments,null,'id'); ?>
    <?php foreach ($comments as $comment): ?>
        <article id="comment-<?= e($comment['id']) ?>" class="comment <?= isset($visibleComments[$comment['parent_id']]) ? 'reply' : '' ?>">
            <?php if (isset($visibleComments[$comment['parent_id']])): ?>
                <a class="meta" href="#comment-<?= e($comment['parent_id']) ?>">Replying to @<?= e($visibleComments[$comment['parent_id']]['username']) ?></a>
            <?php endif ?>
            <div class="row-head"><a class="name" href="<?= e(url('profile',['id'=>$comment['user_id']])) ?>">@<?= e($comment['username']) ?></a>
                <?php if ($comment['created_at']): ?><time class="meta"><?= e(substr($comment['created_at'],0,16)) ?></time><?php endif ?>
            </div>
            <p class="post-content"><?= socialText($comment['content']) ?></p>
            <?php if ($account && !$review): ?>
                <div class="actions">
                    <?php if ($settings['comments']): ?>
                        <details class="reply-form"><summary class="quiet">Reply</summary>
                            <form class="fields" method="post" action="<?= e(url('comment')) ?>">
                                <?php formToken() ?><input type="hidden" name="id" value="<?= e($post['id']) ?>">
                                <input type="hidden" name="parent" value="<?= e($comment['id']) ?>">
                                <label>Your reply<textarea name="content" required maxlength="<?= Input::COMMENT_LIMIT ?>" rows="2"></textarea></label>
                                <button class="button">Send reply</button>
                            </form>
                        </details>
                    <?php endif ?>
                    <?php if ($viewer === (int)$comment['user_id']) actionButton('delete-comment','Delete comment',$comment['id'],true) ?>
                </div>
            <?php endif ?>
        </article>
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
