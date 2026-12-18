<?php $signup = $page === 'signup'; ?>
<div class="auth-layout">
    <aside class="auth-intro">
        <p class="auth-kicker">Vexa Social</p>
        <h2><?= $signup ? 'Find people who share your interests' : 'Pick up where you left off' ?></h2>
        <p><?= $signup
            ? 'Join conversations about gaming, style, cars, technology and sports.'
            : 'Sign in to see your feed, messages and communities.' ?></p>
        <a class="quiet" href="<?= e(url()) ?>">Explore the feed</a>
    </aside>

    <section class="card auth-card">
        <h1><?= e($title) ?></h1>
        <p class="hint"><?= $signup ? 'Use an email address you can access.' : 'Use your username or email address.' ?></p>

        <form class="fields" method="post" action="<?= e(url($page)) ?>" data-account-form>
            <?php formToken(); ?>
            <?php if ($signup): ?>
                <label>Full name
                    <input name="display" value="<?= e($display) ?>" required maxlength="<?= Input::DISPLAY_LIMIT ?>"
                           autocomplete="name">
                </label>
            <?php endif; ?>

            <label><?= $signup ? 'Username' : 'Username or email' ?>
                <input name="username" value="<?= e($username) ?>" required autocomplete="username"
                       autocapitalize="none" spellcheck="false"
                       <?= $signup ? 'minlength="3" maxlength="30" pattern="[A-Za-z0-9_]{3,30}"' : 'maxlength="254"' ?>>
            </label>

            <?php if ($signup): ?>
                <label>Email address
                    <input type="email" name="email" value="<?= e($email) ?>" required maxlength="254"
                           autocomplete="email">
                </label>
            <?php endif; ?>

            <div class="auth-password">
                <label for="account-password">Password</label>
                <div class="auth-input-row">
                    <input id="account-password" type="password" name="password" required
                           <?= $signup ? 'minlength="' . Input::PASSWORD_MIN . '" aria-describedby="password-help"' : '' ?>
                           autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>">
                    <button class="auth-eye" type="button" data-password-toggle="account-password"
                            aria-controls="account-password" aria-label="Show password" aria-pressed="false" hidden>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>
                            <path class="auth-eye-slash" d="M4 4l16 16"/>
                        </svg>
                    </button>
                </div>
            </div>

            <?php if ($signup): ?>
                <p class="hint" id="password-help">Use at least <?= Input::PASSWORD_MIN ?> characters. A longer passphrase works well, up to <?= Input::PASSWORD_BYTE_LIMIT ?> bytes.</p>
                <div class="auth-password">
                    <label for="account-confirm">Confirm password</label>
                    <div class="auth-input-row">
                        <input id="account-confirm" type="password" name="confirm_password" required
                               aria-describedby="confirm-message" autocomplete="new-password">
                        <button class="auth-eye" type="button" data-password-toggle="account-confirm"
                                aria-controls="account-confirm" aria-label="Show confirmation password" aria-pressed="false" hidden>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>
                                <path class="auth-eye-slash" d="M4 4l16 16"/>
                            </svg>
                        </button>
                    </div>
                    <p id="confirm-message" class="auth-validation" aria-live="polite"></p>
                </div>
            <?php endif; ?>

            <button class="button auth-submit" type="submit"
                    data-busy="<?= $signup ? 'Creating account…' : 'Signing in…' ?>">
                <?= $signup ? 'Create account' : 'Sign in' ?>
            </button>
        </form>

        <p class="switch">
            <?php if ($signup): ?>
                Already a member? <a href="<?= e(url('login')) ?>">Sign in</a>
            <?php else: ?>
                New to Vexa? <a href="<?= e(url('signup')) ?>">Create an account</a>
            <?php endif; ?>
        </p>
    </section>
</div>
