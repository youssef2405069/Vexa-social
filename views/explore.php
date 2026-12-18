<header class="page-head"><div><h1><?= e($title) ?></h1><p>Search people, communities, posts and hashtags.</p></div></header>
<form class="card search-filters" method="get" action="index.php">
    <input type="hidden" name="page" value="explore">
    <label>Search<input type="search" name="q" value="<?= e($query) ?>" maxlength="100" placeholder="Name, keyword or #hashtag"></label>
    <label>Show<select name="type"><?php foreach (['all'=>'All results','people'=>'People','communities'=>'Communities','posts'=>'Posts'] as $key=>$label): ?>
        <option value="<?= e($key) ?>" <?= $type === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></label>
    <label>Sort by<select name="sort"><?php foreach (['name'=>'Default','latest'=>'Latest posts','popular'=>'Most popular','active'=>'Active communities'] as $key=>$label): ?>
        <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></label>
    <button class="button">Search</button>
</form>
<?php if ($query === '' && $tags): ?>
    <section class="card"><h2>Hashtags in these discussions</h2>
        <div class="actions"><?php foreach (array_slice(array_keys($tags),0,10) as $tag): ?>
            <a class="tag" href="<?= e(url('explore',['type'=>'posts','q'=>$tag])) ?>"><?= e($tag) ?></a><?php endforeach ?></div>
    </section>
<?php endif ?>
<?php if (in_array($type,['all','people'],true)): ?>
    <section class="card"><h2>People</h2><?php require __DIR__ . '/people-results.php' ?></section>
<?php endif ?>
<?php if (in_array($type,['all','communities'],true)): ?>
    <section class="stack"><h2>Communities</h2><?php require __DIR__ . '/community-results.php' ?></section>
<?php endif ?>
<?php if (in_array($type,['all','posts'],true)): ?>
    <section class="stack"><h2><?= $query === '' && $sort !== 'latest' ? 'Popular discussions' : 'Posts' ?></h2>
        <?php require __DIR__ . '/post-list.php' ?>
    </section>
<?php endif ?>
