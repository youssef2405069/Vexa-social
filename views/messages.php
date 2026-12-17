<section class="card inbox">
    <h1>Messages</h1>
    <?php if (!$peers): ?><p>Follow someone who follows you back to start a conversation.</p><?php endif ?>
    <nav class="actions" aria-label="Conversations">
        <?php foreach ($peers as $peer): ?>
            <a class="tag" href="<?= e(url('messages',['id'=>$peer['id']])) ?>" <?= $target === (int)$peer['id'] ? 'aria-current="page"' : '' ?>>@<?= e($peer['username']) ?></a>
        <?php endforeach ?>
    </nav>
    <?php if ($target): ?>
        <h2>Conversation with @<?= e($peers[$target]['username'] ?? 'member') ?></h2>
        <?php foreach ($thread as $message): ?>
            <p class="comment bubble <?= (int)$message['sender_id'] === $viewer ? 'mine' : '' ?>"><strong><?= (int)$message['sender_id'] === $viewer ? 'You' : 'Them' ?></strong> <?= e($message['content']) ?> <small class="meta"><?= e($message['created_at']) ?></small></p>
        <?php endforeach ?>
        <form class="fields" method="post" action="<?= e(url('message')) ?>">
            <?php formToken() ?>
            <input type="hidden" name="id" value="<?= e($target) ?>">
            <label>Message <input name="content" required maxlength="<?= Input::MESSAGE_LIMIT ?>" value="<?= e($draft) ?>"></label>
            <button class="button">Send</button>
        </form>
        <?php require __DIR__ . '/pager.php' ?>
    <?php endif ?>
</section>
