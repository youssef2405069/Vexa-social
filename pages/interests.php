<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
$myId = (int)$_SESSION['user_id'];
$rows = $conn->query('SELECT subcategories.id, subcategories.name, sections.name AS category FROM subcategories JOIN sections ON sections.id = subcategories.section_id ORDER BY sections.id, subcategories.id')->fetch_all(MYSQLI_ASSOC);
$groups = [];
$validIds = [];
foreach ($rows as $row) {
    $groups[$row['category']][] = $row;
    $validIds[] = (int)$row['id'];
}
$stmt = $conn->prepare('SELECT subcategory_id FROM user_interests WHERE user_id = ?');
$stmt->bind_param('i', $myId);
$stmt->execute();
$selected = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'subcategory_id'));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $input = $_POST['interests'] ?? [];
    if (!is_array($input)) $input = [];
    $selected = array_values(array_intersect($validIds, array_map('intval', $input)));
    if (!$selected) {
        $error = 'Select at least one interest to continue.';
    } else {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare('DELETE FROM user_interests WHERE user_id = ?');
            $stmt->bind_param('i', $myId);
            $stmt->execute();
            $stmt = $conn->prepare('INSERT INTO user_interests (user_id, subcategory_id) VALUES (?, ?)');
            foreach ($selected as $id) {
                $stmt->bind_param('ii', $myId, $id);
                $stmt->execute();
            }
            $conn->commit();
            setFlash('Your interests have been saved.');
            header('Location: ' . BASE_URL . 'pages/home.php');
            exit();
        } catch (Throwable $ex) {
            $conn->rollback();
            $error = 'Could not save your interests. Please try again.';
        }
    }
}
$pageTitle = 'Your interests';
include __DIR__ . '/../includes/header.php';
?>
<div class="interests-page">
    <div class="interest-intro"><span class="eyebrow">MAKE IT YOURS</span><h1>What are you into?</h1><p>Pick the things you love. Scroll each row to find more.</p></div>
    <?php if ($error) { ?><div class="error" role="alert"><?php echo e($error); ?></div><?php } ?>
    <form method="post">
        <?php echo csrfField(); ?>
        <?php foreach ($groups as $category => $items) { ?>
        <section class="interest-group"><header><div><span class="eyebrow">EXPLORE YOUR WORLD</span><h2><?php echo e($category === 'Cars' ? 'Automotive' : $category); ?></h2></div><button type="button" class="scroll-interests" aria-label="More <?php echo e($category); ?> interests">→</button></header>
            <div class="interest-row" tabindex="0" aria-label="<?php echo e($category); ?> interests">
                <?php foreach ($items as $item) { ?><label class="interest-option"><input type="checkbox" name="interests[]" value="<?php echo (int)$item['id']; ?>" <?php if (in_array((int)$item['id'], $selected, true)) echo 'checked'; ?>><span><b class="interest-initial"><?php echo e(substr($item['name'], 0, 2)); ?></b><strong><?php echo e($item['name']); ?></strong><small class="interest-status">Select interest</small></span></label><?php } ?>
            </div>
        </section>
        <?php } ?>
        <div class="interest-continue"><p><b id="interest-count"><?php echo count($selected); ?></b> interests selected. You can change these later.</p><button type="submit">Continue to your feed →</button></div>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
