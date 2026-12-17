<?php if ($pageNumber > 1 || $hasMore): ?>
    <nav class="actions pager" aria-label="Page navigation">
        <?php if ($pageNumber > 1): ?>
            <a href="<?= e(url($pageName,$scope + ['p'=>$pageNumber - 1])) ?>">Newer</a>
        <?php endif ?>
        <span>Page <?= e($pageNumber) ?></span>
        <?php if ($hasMore): ?>
            <a href="<?= e(url($pageName,$scope + ['p'=>$pageNumber + 1])) ?>">Older</a>
        <?php endif ?>
    </nav>
<?php endif ?>
