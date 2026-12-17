<form method="post" action="<?= e(url($action)) ?>" <?= $confirm ? 'data-confirm' : '' ?>>
    <?php formToken() ?>
    <input type="hidden" name="id" value="<?= e($id) ?>">
    <button class="quiet <?= $confirm ? 'danger' : '' ?>"><?= e($label) ?></button>
</form>
