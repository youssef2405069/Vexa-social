<section class="landing-hero" aria-labelledby="landing-title">
    <span class="landing-mark brand-mark" aria-hidden="true">V</span>
    <h1 id="landing-title">Welcome to Vexa</h1>
    <p>Find your people, discover new interests, and join conversations in communities that share your passions.</p>
    <div class="actions landing-actions">
        <a class="button" href="<?= e(url('feed')) ?>">Enter as Guest <?= navIcon('arrow') ?></a>
        <a class="quiet landing-secondary" href="<?= e(url('login')) ?>">Sign Up / Log In</a>
    </div>
    <p class="landing-note">Browse public posts without an account. Sign up to post, react, follow and message.</p>
</section>
<section class="landing-communities" aria-labelledby="landing-communities-title">
    <header class="row-head">
        <div><h2 id="landing-communities-title">Discover communities</h2></div>
        <a href="<?= e(url('communities')) ?>">See all</a>
    </header>
    <?php if (!$communities): ?>
        <p class="card empty">No communities are available yet. You can still explore Vexa.</p>
    <?php else: ?>
        <div class="landing-grid">
            <?php foreach ($communities as $group): ?>
                <a class="card landing-community" href="<?= e(url('feed',['section'=>$group['id']])) ?>">
                    <?php if ($group['icon_image']): ?>
                        <img class="avatar avatar-lg" src="<?= e(url('community-image',['id'=>$group['id'],'kind'=>'icon'])) ?>" loading="lazy" alt="">
                    <?php else: ?>
                        <span class="avatar avatar-lg" aria-hidden="true"><?= e(strtoupper(substr($group['name'],0,1))) ?></span>
                    <?php endif ?>
                    <h3><?= e($group['name']) ?></h3>
                    <span class="meta"><?= e($group['member_count']) ?> <?= (int)$group['member_count'] === 1 ? 'member' : 'members' ?></span>
                </a>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
