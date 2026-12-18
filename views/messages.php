<section class="inbox-layout <?= $target ? 'chat-open' : '' ?>">
    <aside class="card inbox-list">
        <header class="row-head"><h1>Messages</h1><a class="quiet" href="<?= e(url('people')) ?>">Find people</a></header>
        <form class="compact-search" action="index.php" method="get">
            <input type="hidden" name="page" value="messages">
            <label class="sr-only" for="conversation-search">Search conversations</label>
            <input id="conversation-search" type="search" name="q" value="<?= e($query) ?>" maxlength="100" placeholder="Search conversations">
            <button class="quiet">Search</button>
        </form>
        <nav id="message-peers" aria-label="Conversations"><?php require __DIR__ . '/message-peers.php' ?></nav>
    </aside>
    <section class="card chat-panel">
        <?php if (!$target): ?>
            <div class="chat-empty"><h2>Your conversations</h2><p>Choose someone from your inbox to read or send a message.</p></div>
        <?php else: ?>
            <header class="chat-header identity">
                <a class="quiet chat-back" href="<?= e(url('messages')) ?>">Inbox</a>
                <?php if ($partner['avatar_image']): ?><img class="avatar" alt="" src="<?= e(url('profile-image',['id'=>$target])) ?>">
                <?php else: ?><span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($partner['username'],0,1))) ?></span><?php endif ?>
                <div><h2>Conversation with @<?= e($partner['username']) ?></h2>
                    <a class="meta" href="<?= e(url('profile',['id'=>$target])) ?>">View profile</a></div>
            </header>
            <?php require __DIR__ . '/pager.php' ?>
            <?php if ($pageNumber === 1): ?>
                <form id="message-refresh" action="<?= e(url('message-refresh')) ?>" method="post"
                      <?= $query !== '' ? 'data-keep-peers' : '' ?>>
                    <?php formToken() ?><input type="hidden" name="id" value="<?= e($target) ?>">
                    <button class="quiet" id="message-refresh-button">Refresh conversation</button>
                </form>
            <?php endif ?>
            <div class="chat-thread" id="message-thread" aria-label="Conversation history" tabindex="0">
                <?php require __DIR__ . '/message-thread.php' ?>
            </div>
            <p class="chat-status meta" id="message-status" role="status"></p>
            <form class="chat-compose" method="post" action="<?= e(url('message')) ?>">
                <?php formToken() ?><input type="hidden" name="id" value="<?= e($target) ?>">
                <label class="sr-only" for="message-content">Message</label>
                <textarea id="message-content" name="content" rows="2" required maxlength="<?= Input::MESSAGE_LIMIT ?>" placeholder="Write a message"><?= e($draft) ?></textarea>
                <button class="button">Send</button>
            </form>
        <?php endif ?>
    </section>
</section>
