<?php if (!$peers): ?><p class="empty">No conversations match. You can message people who follow you back.</p><?php endif ?>
<?php foreach ($peers as $peer): ?>
    <a class="chat-peer" href="<?= e(url('messages',['id'=>$peer['id']])) ?>"
       <?= $target === (int)$peer['id'] ? 'aria-current="page"' : '' ?>>
        <span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($peer['username'],0,1))) ?></span>
        <span class="peer-copy"><strong>@<?= e($peer['username']) ?></strong>
            <?php if ($peer['preview'] !== null): ?><small><?= e($peer['preview']) ?></small><?php endif ?>
        </span>
        <span class="peer-state">
            <?php if ($peer['created_at']): ?><time><?= e(substr($peer['created_at'],5,11)) ?></time><?php endif ?>
            <?php if ($peer['unread']): ?><span class="count" aria-label="<?= e($peer['unread']) ?> unread messages"><?= e($peer['unread']) ?></span><?php endif ?>
        </span>
    </a>
<?php endforeach ?>
