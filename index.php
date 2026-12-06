<?php
session_start();
require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/includes/functions.php';
if (isset($_SESSION['username'])) { header('Location: ' . BASE_URL . 'pages/home.php'); exit; }
$sections = $conn->query('SELECT id, name, description FROM sections ORDER BY id LIMIT 6')->fetch_all(MYSQLI_ASSOC);
$pageTitle = 'A social universe built around you';
include __DIR__ . '/includes/header.php';
?>
<section class="landing-editorial">
  <div class="landing-kicker"><span class="eyebrow">THE INTEREST NETWORK</span><span>Many interests. One you.</span></div>
  <div class="landing-main"><div><h1>Life isn't<br><em>one thing.</em><br>Neither are you.</h1><p><?php echo e(siteSetting($conn, 'site_tagline', 'Find your people. Follow your passions.')); ?> A home for your niche obsessions, everyday discoveries, and everything in between.</p><div class="hero-actions"><a class="button" href="<?php echo BASE_URL; ?>auth/signup.php">Find your people </a><a class="text-link" href="<?php echo BASE_URL; ?>auth/login.php">Already here? Log in →</a></div></div>
  <div class="interest-poster" aria-label="A world of interests"><div class="poster-top">VEXA FIELD NOTES <span>001—∞</span></div><div class="poster-type">Stay<br><i>curious.</i></div><div class="poster-topics"><span>Culture & style</span><span>Tech & tomorrow</span><span>Games & good company</span><span>Everything in between</span></div><div class="poster-bottom">THERE'S MORE TO YOUR WORLD.</div></div></div>
</section>
<div class="landing-heading"><span class="eyebrow">01 / FIND YOUR CORNER</span><h2>Start with what you love.</h2><p>Real conversations begin with something in common.</p></div>
<div class="grid landing-directory"><?php foreach ($sections as $i => $section) { ?><a class="section-card" href="<?php echo BASE_URL; ?>auth/signup.php"><span class="section-number">0<?php echo $i + 1; ?></span><h3><?php echo e($section['name']); ?></h3><p><?php echo e($section['description']); ?></p></a><?php } ?></div>
<div class="feature-grid"><article class="feature"><span class="feature-number">01 / DISCOVER</span><h3>Go beyond your usual.</h3><p>Find topic-focused spaces for the things that make you stop scrolling.</p></article><article class="feature"><span class="feature-number">02 / CONNECT</span><h3>Make a little common ground.</h3><p>Follow people with a perspective. Share yours. See where the conversation goes.</p></article><article class="feature"><span class="feature-number">03 / MAKE IT YOURS</span><h3>A feed with your fingerprints.</h3><p>Your interests bring relevant posts and new people into view.</p></article></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
