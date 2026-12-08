<?php
// ============================================================
// MClass - Personnel Profile
// ============================================================
require_once __DIR__ . '/../includes/bootstrap.php';
$profileUser = current_personnel();
if (!$profileUser) redirect('/login/personnel.php');

$pageTitle       = 'ข้อมูลส่วนตัว';
$profileType     = 'personnel';
$profileTable    = 'core_personnels';
$profileCodeCol  = 'personnel_code';
$profileHeader   = 'personnel_header.php';
$profileFooter   = 'personnel_footer.php';
$profileLoginUrl = '/login/personnel.php';

require __DIR__ . '/../includes/profile_shared.php';