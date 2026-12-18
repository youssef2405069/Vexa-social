<?php

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Input.php';
require_once __DIR__ . '/models/Accounts.php';

// Optional first-time setup key from the local server environment, never Git.
$setupKey = getenv('VEXA_ADMIN_SETUP_KEY') ?: '';

session_name('vexa_minimal');
session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

header('Cache-Control: no-store');
$_SESSION['admin_setup_csrf'] ??= bin2hex(random_bytes(32));

function setupEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$host = $_SERVER['HTTP_HOST'] ?? '';
$localRequest =
    in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    && preg_match('/^(?:localhost|127\.0\.0\.1|\[::1\])(?::\d+)?$/iD', $host)
    && !isset($_SERVER['HTTP_FORWARDED'])
    && !isset($_SERVER['HTTP_X_FORWARDED_FOR']);

$error = '';
$username = '';
$requiresKey = true;

try {
    $databaseName = getenv('VEXA_DB_NAME') ?: 'vexa_minimal';

    $connection = Database::getInstance(
        getenv('VEXA_DB_HOST') ?: 'localhost',
        getenv('VEXA_DB_USER') ?: 'root',
        getenv('VEXA_DB_PASSWORD') ?: '',
        $databaseName,
        (int)(getenv('VEXA_DB_PORT') ?: 3306)
    )->getConnection();

    $accounts = new Accounts($connection);
    $viewer = isset($_SESSION['user'])
        ? $accounts->current((int)$_SESSION['user'])
        : null;

    $signedInAdmin = ($viewer['role'] ?? '') === 'admin';

    $adminExists = static function () use ($connection): bool {
        return Database::execute(
            $connection,
            "SELECT 1 FROM users WHERE role = 'admin' LIMIT 1"
        )->fetch_row() !== null;
    };

    $requiresKey = !$signedInAdmin;

    if ($requiresKey && (!$localRequest || strlen($setupKey) < 24 || $adminExists())) {
        http_response_code(403);
        exit('Admin setup is unavailable. Sign in as an existing admin, or enable first-time setup on localhost.');
    }

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        http_response_code(405);
        exit('Method unavailable.');
    }

    if ($method === 'POST') {
        $token = $_POST['csrf'] ?? '';

        if (!is_string($token) || !hash_equals($_SESSION['admin_setup_csrf'], $token)) {
            http_response_code(403);
            exit('The form expired. Reload the page and try again.');
        }

        $givenKey = $_POST['setup_key'] ?? '';

        if ($requiresKey && (!is_string($givenKey) || !hash_equals($setupKey, $givenKey))) {
            throw new DomainException('The setup key is incorrect.');
        }

        $username = Input::username($_POST['username'] ?? null);
        $password = Input::password($_POST['password'] ?? null, 12);

        if ($password !== ($_POST['confirm_password'] ?? null)) {
            throw new DomainException('The passwords do not match.');
        }

        // Serialize first-admin creation so two requests cannot both claim it.
        $lockName = 'vexa:admin:' . substr(hash('sha256', $databaseName), 0, 40);
        $lock = Database::execute(
            $connection,
            'SELECT GET_LOCK(?, 5) AS acquired',
            [$lockName]
        )->fetch_assoc();

        if ((int)($lock['acquired'] ?? 0) !== 1) {
            throw new DomainException('Admin setup is busy. Try again in a moment.');
        }

        try {
            if ($requiresKey && $adminExists()) {
                throw new DomainException('An administrator already exists. Sign in with that account.');
            }

            Database::execute(
                $connection,
                "INSERT INTO users (username, password, display, role)
                 VALUES (?, ?, ?, 'admin')",
                [$username, password_hash($password, PASSWORD_DEFAULT), $username]
            );
        } finally {
            Database::execute($connection, 'SELECT RELEASE_LOCK(?)', [$lockName]);
        }

        unset($_SESSION['admin_setup_csrf']);
        $_SESSION['flash'] = $signedInAdmin
            ? 'Administrator account created.'
            : 'Administrator account created. Sign in with your new username and password.';

        header('Location: index.php?page=' . ($signedInAdmin ? 'admin' : 'login'), true, 303);
        exit;
    }
} catch (DomainException $exception) {
    http_response_code(422);
    $error = $exception->getMessage();
} catch (mysqli_sql_exception $exception) {
    if ((int)$exception->getCode() === 1062) {
        http_response_code(422);
        $error = 'That username is already taken. Choose another one.';
    } else {
        error_log($exception->getMessage());
        http_response_code(500);
        exit('Could not connect to the Vexa database. Check that MySQL is running and vexa_minimal is imported.');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create administrator | Vexa</title>
    <meta name="theme-color" content="#111218">
    <script src="assets/theme.js?v=1"></script>
    <link rel="stylesheet" href="assets/style.css?v=4">
</head>
<body>
<main class="shell">
    <section class="card form-card">
        <div class="row-head">
            <h1>Create administrator</h1>
            <button class="quiet theme-toggle" type="button" data-theme-toggle hidden>
                <span data-theme-icon aria-hidden="true">☀</span>
                <span data-theme-label>Day mode</span>
            </button>
        </div>

        <?php if ($error !== ''): ?>
            <p class="notice error" role="alert"><?= setupEscape($error) ?></p>
        <?php endif ?>

        <form method="post" action="setup-admin.php" class="fields">
            <input type="hidden" name="csrf"
                   value="<?= setupEscape($_SESSION['admin_setup_csrf']) ?>">

            <?php if ($requiresKey): ?>
                <label>Local setup key
                    <input type="password" name="setup_key" required autocomplete="off">
                </label>
            <?php endif ?>

            <label>Admin username
                <input name="username" minlength="3" maxlength="30"
                       value="<?= setupEscape($username) ?>"
                       required autocomplete="username">
            </label>

            <label>Password
                <input type="password" name="password" minlength="12"
                       required autocomplete="new-password">
            </label>

            <label>Confirm password
                <input type="password" name="confirm_password" minlength="12"
                       required autocomplete="new-password">
            </label>

            <p class="hint">Choose a password at least 12 characters long.</p>
            <button type="submit" class="button">Create admin account</button>
            <a href="index.php?page=<?= $signedInAdmin ? 'admin' : 'login' ?>"><?= $signedInAdmin ? 'Back to administration' : 'Back to sign in' ?></a>
        </form>
    </section>
</main>
</body>
</html>