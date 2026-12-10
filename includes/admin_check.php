<?php
// Put this under auth_check.php on pages that only the admin can open (RBAC, Lab 4).
require_once __DIR__ . '/functions.php';

if (!isAdmin()) {
    header("Location: " . BASE_URL . "pages/home.php");
    exit;
}
