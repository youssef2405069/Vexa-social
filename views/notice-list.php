<?php
$noticeLabels = ['follow'=>'followed you','like'=>'liked your post','comment'=>'commented on your post',
    'message'=>'sent you a message','reply'=>'replied to your comment','mention'=>'mentioned you',
    'join'=>'joined your community','announcement'=>'published a community announcement'];
?>
<?php if (!$notices): ?><p class="empty">No notifications yet.</p><?php endif ?>
<?php foreach ($notices as $notice): ?>
    <?php
    $destination = $notice['post_id'] ? url('post',['id'=>$notice['post_id']])
        . ($notice['comment_id'] ? '#comment-' . $notice['comment_id'] : '')
        : ($notice['kind'] === 'message' ? url('messages',['id'=>$notice['actor_id']])
            : ($notice['section_id'] ? url('feed',['section'=>$notice['section_id']]) : url('profile',['id'=>$notice['actor_id']])));
    ?>
    <article class="notification-row <?= $notice['unread'] ? 'unread' : '' ?>">
        <span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($notice['username'],0,1))) ?></span>
        <div><a href="<?= e($destination) ?>"><strong>@<?= e($notice['username']) ?></strong> <?= e($noticeLabels[$notice['kind']]) ?></a>
            <p class="meta"><time datetime="<?= e(str_replace(' ','T',$notice['created_at'])) ?>"><?= e(substr($notice['created_at'],0,16)) ?></time>
                <?= $notice['unread'] ? ' · Unread' : '' ?></p></div>
        <div class="actions">
            <?php if ($notice['unread']) actionButton('read-notice','Mark read',$notice['id']) ?>
            <?php actionButton('dismiss-notice','Dismiss',$notice['id']) ?>
        </div>
    </article>
<?php endforeach ?>
