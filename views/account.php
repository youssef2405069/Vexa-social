<section class="card form-card">
    <h1><?= e($title) ?></h1>
    <form class="fields" method="post" action="<?= e(url($page)) ?>">
        <?php formToken() ?>
        <label>Username
            <input name="username" value="<?= e($username) ?>" required minlength="3" maxlength="30"
                   pattern="[A-Za-z0-9_]{3,30}" autocomplete="username">
        </label>
        <label>Password
            <input type="password" name="password" required
                   <?= $page === 'signup' ? 'minlength="8" aria-describedby="password-help"' : '' ?>
                   autocomplete="<?= $page === 'signup' ? 'new-password' : 'current-password' ?>">
        </label>
        <?php if ($page === 'signup'): ?>
            <p class="hint" id="password-help">Use at least 8 characters and up to 72 bytes.</p>
        <?php endif ?>
        <button class="button"><?= $page === 'signup' ? 'Create account' : 'Sign in' ?></button>
    </form>
    <p class="switch">
        <?php if ($page === 'signup'): ?>
            Already a member? <a href="<?= e(url('login')) ?>">Sign in</a>
        <?php else: ?>
            New to Vexa? <a href="<?= e(url('signup')) ?>">Create an account</a>
        <?php endif ?>
    </p>
</section>
