    <?php if (!$notices): ?><p>No notifications yet.</p><?php endif ?>
    <?php foreach ($notices as $notice): ?>
        <p class="comment">
            <?= $notice['unread'] ? '<strong>New</strong> · ' : '' ?>@<?= e($notice['username']) ?>
            <?= ['follow'=>'followed you','like'=>'liked your post','comment'=>'commented on your post','message'=>'sent a message'][$notice['kind']] ?>
            <?php if ($notice['post_id']): ?><a href="<?= e(url('post',['id'=>$notice['post_id']])) ?>">View post</a><?php endif ?>
            <?php if ($notice['kind'] === 'message'): ?><a href="<?= e(url('messages')) ?>">Open messages</a><?php endif ?>
        </p>
    <?php endforeach ?>
