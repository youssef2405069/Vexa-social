<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../ai/chatbot/chatbot.php';
if (!isset($_SESSION['chat'])) $_SESSION['chat'] = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (isset($_POST['clear'])) $_SESSION['chat'] = [];
    else {
        $message = trim((string)($_POST['message'] ?? ''));
        if ($message !== '' && strlen($message) <= 300) {
            $reply = getBotReply($conn, $message);
            $_SESSION['chat'][] = ['from' => 'You', 'text' => $message, 'url' => ''];
            $_SESSION['chat'][] = ['from' => 'Vexa Bot', 'text' => $reply['text'], 'url' => $reply['url']];
            $_SESSION['chat'] = array_slice($_SESSION['chat'], -40);
        }
    }
    header('Location: chatbot.php' . (isset($_GET['embed']) ? '?embed=1' : '')); exit;
}
$pageTitle = 'Vexa AI'; include __DIR__ . '/../includes/header.php';
?>
<div style="max-width:780px;margin:auto"><div class="page-intro"><span class="eyebrow">YOUR COMMUNITY GUIDE</span><h1 style="font-size:35px">Meet Vexa AI</h1><p>Ask about communities, hashtags, posting, finding people or using the platform.</p></div><div class="card"><div class="chat" aria-live="polite"><?php if (!$_SESSION['chat']) { ?><div class="chat-bubble"><b>Vexa Bot</b><p>Hey there. What would you like to explore today? Try asking about sections or recommendations.</p></div><?php } ?><?php foreach ($_SESSION['chat'] as $line) { ?><div class="chat-bubble <?php echo $line['from'] === 'You' ? 'mine' : ''; ?>"><b><?php echo e($line['from']); ?></b><p><?php echo e($line['text']); ?><?php if ($line['url']) { ?> <a target="_top" href="<?php echo e($line['url']); ?>">Open →</a><?php } ?></p></div><?php } ?></div><form method="POST" action="chatbot.php<?php if (isset($_GET['embed'])) echo '?embed=1'; ?>" class="chat-form"><?php echo csrfField(); ?><input type="text" name="message" maxlength="300" placeholder="Ask me anything about Vexa..." required><button type="submit">Send →</button></form><form method="POST" action="chatbot.php<?php if (isset($_GET['embed'])) echo '?embed=1'; ?>" style="margin-top:14px"><?php echo csrfField(); ?><button class="button-ghost button-small" type="submit" name="clear" value="1">Clear conversation</button></form><p class="form-hint">Vexa Bot currently uses guided responses, not a connected AI model.</p></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
