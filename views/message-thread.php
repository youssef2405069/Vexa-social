<?php if (!$thread): ?><p class="empty">No messages yet. Say hello to start the conversation.</p><?php endif ?>
<?php foreach ($thread as $message): ?>
    <?php $mine = (int)$message['sender_id'] === $viewer; ?>
    <article class="chat-message <?= $mine ? 'mine' : '' ?>" data-message-id="<?= e($message['id']) ?>">
        <div class="bubble"><?= e($message['content']) ?></div>
        <div class="message-meta">
            <time datetime="<?= e(str_replace(' ','T',$message['created_at'])) ?>"><?= e(substr($message['created_at'],0,16)) ?></time>
            <?php if ($mine): ?><span><?= $message['read_at'] ? 'Read' : 'Sent' ?></span><?php endif ?>
            <?php actionButton('delete-message','Delete for me',$message['id'],true) ?>
        </div>
    </article>
<?php endforeach ?>
