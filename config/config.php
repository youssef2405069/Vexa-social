<?php
// Project settings. Change a value HERE, never inside a page.

// Folder name of the project inside C:\xampp\htdocs
define('BASE_URL', '/vexaA/');

// Session expires after this many seconds of no activity (Lab 4)
define('SESSION_TIMEOUT', 1800);

// User types (same ids as the usertype table)
define('USER_TYPE_ADMIN', 1);
define('USER_TYPE_USER', 2);

// Video upload settings
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL_PATH', 'assets/uploads/');
define('MAX_VIDEO_SIZE', 20 * 1024 * 1024); // 20 MB
define('ALLOWED_VIDEO_TYPES', array('mp4', 'webm', 'mov'));

// Text limits
define('MAX_POST_LENGTH', 1000);
define('MAX_COMMENT_LENGTH', 500);
define('MIN_PASSWORD_LENGTH', 6);
