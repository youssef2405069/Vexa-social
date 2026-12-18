<?php

require __DIR__ . '/classes/Database.php';
require __DIR__ . '/classes/HttpError.php';
require __DIR__ . '/classes/Input.php';
require __DIR__ . '/classes/Media.php';
require __DIR__ . '/models/Accounts.php';
require __DIR__ . '/models/Posts.php';
require __DIR__ . '/models/Social.php';
require __DIR__ . '/models/Communities.php';
require __DIR__ . '/models/Admin.php';
require __DIR__ . '/controllers/VexaController.php';

session_name('vexa_minimal');
session_start([
    'use_strict_mode' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
header('Cache-Control: no-store');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function e(string|int|null $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page = 'feed', array $parameters = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $parameters);
}

function redirect(string $page = 'feed', array $parameters = []): void
{
    header('Location: ' . url($page, $parameters), true, 303);
    exit;
}

function formToken(): void
{
    echo '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function socialText(string $content): string
{
    $tokens = preg_split('/((?<![\p{L}\p{N}_@#])(?:#[\p{L}\p{N}_]{1,40}|@[a-zA-Z0-9_]{3,30}))(?=[^\p{L}\p{N}_]|$)/u',
        $content,-1,PREG_SPLIT_DELIM_CAPTURE);
    if ($tokens === false) return e($content);
    $html = '';
    foreach ($tokens as $position => $part) {
        $html .= $position % 2
            ? '<a href="' . e(url('explore',['type'=>$part[0] === '#' ? 'posts' : 'people',
                'q'=>$part[0] === '#' ? $part : substr($part,1)])) . '">' . e($part) . '</a>'
            : e($part);
    }
    return $html;
}

function actionButton(string $action, string $label, int $id, bool $confirm = false): void
{
    require __DIR__ . '/views/action-button.php';
}

try {
    $db = Database::getInstance(
        getenv('VEXA_DB_HOST') ?: 'localhost',
        getenv('VEXA_DB_USER') ?: 'root',
        getenv('VEXA_DB_PASSWORD') ?: '',
        getenv('VEXA_DB_NAME') ?: 'vexa_minimal',
        (int)(getenv('VEXA_DB_PORT') ?: 3306)
    )->getConnection();
    $social = new Social($db);
    (new VexaController(new Accounts($db), new Posts($db), $social, new Admin($db,$social), new Communities($db,$social)))->run();
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $account = null;
    $view = 'error';
    $title = 'Vexa';
    $error = 'The database could not complete the request. Check your local setup and try again.';
    require __DIR__ . '/views/layout.php';
}
