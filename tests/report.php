<?php
// Transactional report fixtures: execute only in a disposable local test database.
if (PHP_SAPI !== 'cli' || !in_array(getenv('VEXA_DB_HOST') ?: 'localhost', ['localhost','127.0.0.1','::1'], true)) {
    exit("Use a disposable local database from the CLI.\n");
}
require __DIR__ . '/../classes/Database.php';
require __DIR__ . '/../models/Posts.php';
require __DIR__ . '/../models/Social.php';
require __DIR__ . '/../models/Admin.php';

$db = Database::getInstance(getenv('VEXA_DB_HOST') ?: 'localhost', getenv('VEXA_DB_USER') ?: 'root',
    getenv('VEXA_DB_PASSWORD') ?: '', getenv('VEXA_DB_NAME') ?: 'vexa_minimal',
    (int)(getenv('VEXA_DB_PORT') ?: 3306))->getConnection();
$admin = new Admin($db, new Social($db));
$before = $admin->report()['totals'];

function verifyReport(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

$db->begin_transaction();
try {
    $prefix = 'report_' . bin2hex(random_bytes(5));
    $users = [];
    foreach ([0, 31, 0] as $key => $age) {
        Database::execute($db, 'INSERT INTO users(username,password,display,suspended,created_at)
            VALUES (?,?,?,?,CURRENT_TIMESTAMP - INTERVAL ? DAY)',
            [$prefix . $key, password_hash('report-test-only', PASSWORD_DEFAULT), $prefix, (int)($key === 2), $age]);
        $users[] = $db->insert_id;
    }
    $post = function (int $user, string $title, int $shares, string $visibility = 'public', int $hidden = 0, int $age = 0) use ($db, $prefix) {
        Database::execute($db, 'INSERT INTO posts(user_id,section_id,title,content,shares,visibility,hidden,created_at)
            VALUES (?,1,?,?,?,?,?,CURRENT_TIMESTAMP - INTERVAL ? DAY)',
            [$user,$prefix . $title,'Report fixture',$shares,$visibility,$hidden,$age]);
    };
    // Twelve competing posts, two tied for highest score (newest wins).
    for ($i = 0; $i < 12; $i++) $post($users[0], "-$i", 1000000 + min($i,10));
    $post($users[0], '-private', 2000000, 'private');
    $post($users[0], '-hidden', 2000000, 'public', 1);
    $post($users[2], '-suspended', 2000000);
    $post($users[0], '-old', 2000000, 'public', 0, 31);
    foreach ([0,31] as $age) {
        Database::execute($db, 'INSERT INTO messages(sender_id,recipient_id,content,created_at)
            VALUES (?,?,?,CURRENT_TIMESTAMP - INTERVAL ? DAY)', [$users[0],$users[1],'Report fixture',$age]);
    }
    $report = $admin->report();
    foreach (['members'=>2,'posts'=>15,'messages'=>1] as $key => $expected) {
        verifyReport((int)$report['totals'][$key] - (int)$before[$key] === $expected, "Incorrect 30-day $key total");
    }
    $expected = [];
    for ($i = 11; $i >= 2; $i--) $expected[] = $prefix . "-$i";
    verifyReport(array_column($report['popular'],'title') === $expected,
        'Report top ten ranking, tie break or exclusion failed');
    echo "PASS exact 30-day report totals, top ten ranking, tie break and moderation/privacy exclusions\n";
} finally {
    $db->rollback();
}
