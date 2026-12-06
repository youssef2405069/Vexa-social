<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'vexaA';
$adminPage = strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false;
$embed = in_array(basename($_SERVER['SCRIPT_NAME']), ['chatbot.php', 'create_post.php'], true) && isset($_GET['embed']);
$composeEmbed = $embed && basename($_SERVER['SCRIPT_NAME']) === 'create_post.php';
$announcement = isset($conn) ? siteSetting($conn, 'site_announcement', '') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f8f9fd">
  <meta name="description" content="vexaA - communities for every passion.">
  <title><?php echo e($pageTitle); ?> | vexaA</title>
  <script>
    (function () {
      var theme = null;
      try { theme = localStorage.getItem('vexaA-theme'); } catch (error) {}
      if (theme !== 'dark' && theme !== 'light') {
        theme = <?php echo $adminPage ? "window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'" : "'light'"; ?>;
      }
      document.documentElement.setAttribute('data-theme', theme);
      document.querySelector('meta[name="theme-color"]').setAttribute('content', theme === 'dark' ? '<?php echo $adminPage ? '#101321' : '#1b2128'; ?>' : '<?php echo $adminPage ? '#f8f9fd' : '#e9ecf0'; ?>');
    })();
  </script>
<?php if ($adminPage) { ?>
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css?v=4">
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/theme.css?v=1">
<?php } else { ?>
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/editorial.css?v=2">
  <script src="<?php echo BASE_URL; ?>assets/js/social.js?v=3" defer></script>
  <script src="<?php echo BASE_URL; ?>assets/js/post-interactions.js?v=3" defer></script>
  <script src="<?php echo BASE_URL; ?>assets/js/compose.js?v=3" defer></script>
  <script src="<?php echo BASE_URL; ?>assets/js/navigation.js?v=1" defer></script>
<?php } ?>
  <script src="<?php echo BASE_URL; ?>assets/js/app.js?v=3" defer></script>
</head>
<body class="<?php echo $adminPage ? 'admin-site' : 'social-site ' . (!empty($_SESSION['user_id']) ? 'member-site' : 'guest-site') . ' page-' . pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_FILENAME); ?> <?php if ($embed) echo $composeEmbed ? 'compose-embedded' : 'chat-embedded'; ?>">
<?php if (!$embed) include __DIR__ . ($adminPage ? '/menu.php' : '/social_menu.php'); ?>
<?php if ($announcement !== '') { ?><div class="announcement"><span>PLATFORM UPDATE</span><?php echo e($announcement); ?></div><?php } ?>
<main class="container">
<?php showFlash(); ?>
