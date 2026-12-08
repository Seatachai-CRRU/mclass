<?php
// ============================================================
// MClass - Admin Profile
// ============================================================
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
$currentAdmin = require_admin();

$pageTitle       = 'ข้อมูลส่วนตัว';
$profileType     = 'admin';
$profileTable    = 'admins';
$profileCodeCol  = 'email';
$profileHeader   = 'header.php';
$profileFooter   = 'footer.php';
$profileLoginUrl = '/admin/login.php';

require __DIR__ . '/../includes/profile_shared.php';