<div class="feed-layout">
    <aside class="communities card">
        <h2>Communities</h2>
        <nav aria-label="Communities">
            <a href="<?= e(url()) ?>" <?= !$section ? 'aria-current="page"' : '' ?>>
                <span class="community-dot" aria-hidden="true"></span>All communities
            </a>
            <?php foreach ($sections as $community): ?>
                <a class="community-link" data-community="<?= e($community['name']) ?>"
                   href="<?= e(url('feed',['section' => $community['id']])) ?>"
                   <?= $section === (int)$community['id'] ? 'aria-current="page"' : '' ?>>
                    <span class="community-dot" aria-hidden="true"></span><?= e($community['name']) ?>
                </a>
            <?php endforeach ?>
        </nav>
    </aside>
    <section class="feed-stream">
        <header class="feed-head feed-hero">
            <div>
                <p class="hero-label">Vexa / <?= $section ? 'Communities' : 'The interest network' ?></p>
                <h1><?= e($title) ?></h1>
                <p><?= $section ? e($sections[$section]['description']) : 'Find people who share what you’re into.' ?></p>
                <?php if ($section && !empty($sections[$section]['category'])): ?>
                    <span class="tag"><?= e($sections[$section]['category']) ?></span>
                <?php endif; ?>
            </div>
            <?php if ($account): ?><a class="button" href="<?= e(url('create',$section ? ['section'=>$section] : [])) ?>"><?= navIcon('plus') ?>New post</a><?php endif ?>
        </header>
        <?php if ($section && !empty($sections[$section]['image'])): ?>
            <img class="community-cover" src="<?= e(url('community-image', ['id'=>$section])) ?>"
                 alt="" loading="lazy">
        <?php endif; ?>
        <?php require __DIR__ . '/post-list.php' ?>
    </section>
    <aside class="spotlight" aria-label="Community spotlight">
        <h2>Spotlight</h2>
        <?php foreach ($sections as $community):
            $asset = ['Cars'=>'cars-feature.webp','Fashion'=>'fashion-feature.webp'][$community['name']] ?? null;
            if (!$asset) continue;
        ?>
            <a class="spotlight-card" aria-label="Explore <?= e($community['name']) ?>" href="<?= e(url('feed',['section'=>$community['id']])) ?>">
                <img src="assets/spotlight/<?= e($asset) ?>" alt="" width="640" height="340">
                <span><?= e($community['name']) ?><?= navIcon('arrow') ?></span>
            </a>
        <?php endforeach ?>
    </aside>
</div>
