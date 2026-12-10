<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$myId = $_SESSION['user_id'];

// The user must confirm with the form below (POST), a simple link is not enough
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    verifyCsrf();
    if (isAdmin()) { http_response_code(403); exit("An administrator cannot delete their own account here. Ask another administrator to manage the account."); }
    // Collect video files of this user so we can delete them from the disk
    $stmt = $conn->prepare("SELECT video_path FROM posts WHERE user_id = ? AND video_path IS NOT NULL");
    $stmt->bind_param("i", $myId);
    $stmt->execute();
    $videos = $stmt->get_result();
    while ($video = $videos->fetch_assoc()) {
        $file = UPLOAD_DIR . basename($video['video_path']);
        if (file_exists($file)) {
            unlink($file);
        }
    }

    $stmt = $conn->prepare("SELECT image_path FROM posts WHERE user_id = ? AND image_path IS NOT NULL");
    $stmt->bind_param("i", $myId);
    $stmt->execute();
    foreach ($stmt->get_result() as $image) { removeUpload($image['image_path']); }
    $stmt = $conn->prepare("SELECT avatar_path FROM users WHERE id = ?");
    $stmt->bind_param("i", $myId); $stmt->execute();
    $self = $stmt->get_result()->fetch_assoc();
    if ($self) removeUpload($self['avatar_path']);

    // Posts, comments, likes and follows are deleted automatically (ON DELETE CASCADE)
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $myId);
    $stmt->execute();

    session_unset();
    session_destroy();
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$pageTitle = "Delete Account";
include __DIR__ . '/../includes/header.php';
?>

<div class="card narrow">
  <h2>Delete Account</h2>
  <p class="error">This will delete your account, posts, comments and likes forever.</p>
  <form onsubmit="return confirm('This will permanently delete everything. Continue?');" action="delete_account.php" method="POST">
    <?php echo csrfField(); ?>
    <input type="submit" value="Yes, delete my account" class="danger">
  </form>
  <p><a href="profile.php">No, go back</a></p>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
