<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/admin_check.php';
function adminNav($active) {
    $items = [
        'index.php' => 'Overview', 'users.php' => 'Users', 'posts.php' => 'Posts',
        'comments.php' => 'Comments', 'sections.php' => 'Communities', 'settings.php' => 'Site settings'
    ];
    echo '<nav class="admin-tabs" aria-label="Administration">';
    foreach ($items as $file => $title) {
        echo '<a class="' . ($file === $active ? 'active' : '') . '" href="' . BASE_URL . 'admin/' . $file . '">' . e($title) . '</a>';
    }
    echo '</nav>';
}
function adminHeader($title, $description, $active) {
    echo '<div class="admin-header"><div><span class="eyebrow">VEXA CONTROL CENTER</span><h1>' . e($title) . '</h1><p>' . e($description) . '</p></div><a class="button button-secondary" href="' . BASE_URL . 'pages/home.php">View website</a></div>';
    adminNav($active);
}
