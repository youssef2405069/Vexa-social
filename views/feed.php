<div class="feed-layout">
    <section class="feed-stream">
        <header class="hero">
            <?php if ($community && $community['image']): ?>
                <img class="cover" src="<?= e(url('community-image',['id'=>$section])) ?>" alt="">
            <?php endif ?>
            <div class="hero-content">
                <?php if ($community && $community['icon_image']): ?>
                    <img class="avatar avatar-lg" src="<?= e(url('community-image',['id'=>$section,'kind'=>'icon'])) ?>" alt="">
                <?php endif ?>
                <div>
                    <?php if ($community && $community['category']): ?><span class="tag"><?= e($community['category']) ?></span><?php endif ?>
                    <h1><?= e($title) ?></h1>
                    <p><?= e($community['description'] ?? 'Catch up with the people and communities you care about.') ?></p>
                    <?php if ($community): ?><p class="meta"><?= e($memberCount) ?> members</p><?php endif ?>
                </div>
                <div class="actions">
                    <?php if ($community && $account && (int)$community['owner_id'] !== $viewer): ?>
                        <?php actionButton($community['role'] ? 'leave-community' : 'join-community',$community['role'] ? 'Leave community' : 'Join community',$section) ?>
                    <?php endif ?>
                    <?php if ($account): ?><a class="button" href="<?= e(url('create',$section ? ['section'=>$section] : [])) ?>"><?= navIcon('plus') ?>New post</a><?php endif ?>
                </div>
            </div>
        </header>
        <?php if (!$section): ?>
            <nav class="tabs" aria-label="Feed filter">
                <?php $filters = ['for-you'=>'For you'] + ($account ? ['following'=>'Following','joined'=>'Joined communities'] : []) + ['latest'=>'Latest','popular'=>'Popular']; ?>
                <?php foreach ($filters as $key=>$label): ?>
                    <a href="<?= e(url('feed',['mode'=>$key])) ?>" <?= $mode === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach ?>
            </nav>
        <?php endif ?>
        <?php if (!$account): ?>
            <p class="card guest-note">You’re browsing as a guest. <a href="<?= e(url('login')) ?>">Log in</a> or <a href="<?= e(url('signup')) ?>">create an account</a> to join the conversation.</p>
        <?php endif ?>
        <?php require __DIR__ . '/post-list.php' ?>
    </section>
    <aside class="rail">
        <?php if ($community): ?>
            <section class="card">
                <h2>About this community</h2>
                <p class="meta">
                    <?= $community['owner'] ? 'Owner @' . e($community['owner']) : 'Managed by Vexa administrators' ?>
                    <?= $community['created_at'] ? ' · Created ' . e(substr($community['created_at'],0,10)) : '' ?>
                </p>
                <h3>Rules</h3>
                <p class="post-content"><?= e($community['rules'] ?: 'No community rules have been published yet.') ?></p>
                <?php if ($community['manageable']): ?><a class="quiet" href="<?= e(url('community-manage',['id'=>$section])) ?>">Manage community</a><?php endif ?>
            </section>
            <section class="card">
                <h2>Members <span class="meta"><?= e($memberCount) ?></span></h2>
                <?php if (!$members): ?><p class="hint">Nobody has joined yet.</p><?php endif ?>
                <?php foreach ($members as $member): ?>
                    <div class="list-row"><a href="<?= e(url('profile',['id'=>$member['id']])) ?>">@<?= e($member['username']) ?></a>
                        <?php if ($member['role'] === 'moderator'): ?><span class="tag">Moderator</span><?php endif ?>
                    </div>
                <?php endforeach ?>
            </section>
        <?php else: ?>
            <section class="card">
                <header class="row-head"><h2>Communities</h2><a href="<?= e(url('communities')) ?>">See all</a></header>
                <?php foreach (array_slice($sections,0,6) as $group): ?>
                    <div class="list-row"><a class="community-link" data-community="<?= e($group['name']) ?>"
                           href="<?= e(url('feed',['section'=>$group['id']])) ?>"><?= e($group['name']) ?></a>
                        <small class="meta"><?= e($group['member_count']) ?> members</small></div>
                <?php endforeach ?>
            </section>
            <?php if ($suggested): ?>
                <section class="card"><h2>People to discover</h2><?php $people = $suggested; require __DIR__ . '/people-results.php' ?></section>
            <?php endif ?>
        <?php endif ?>
    </aside>
</div>
