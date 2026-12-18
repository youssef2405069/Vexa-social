<header class="page-head">
    <div><h1>Communities</h1><p>Find groups built around your interests.</p></div>
    <?php if (($account['role'] ?? '') === 'admin'): ?><a class="button" href="<?= e(url('communities-admin')) ?>">Create community</a><?php endif ?>
</header>
<form class="card search-filters" method="get" action="index.php">
    <input type="hidden" name="page" value="communities">
    <label>Search communities<input type="search" name="q" maxlength="100" value="<?= e($query) ?>" placeholder="Name, category or description"></label>
    <label>Sort by<select name="sort"><?php foreach (['name'=>'Name','popular'=>'Most members','active'=>'Recently active'] as $key=>$label): ?>
        <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></label>
    <button class="button">Search</button>
</form>
<?php require __DIR__ . '/community-results.php' ?>
