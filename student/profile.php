<?php
// ============================================================
// MClass - Student Profile
// ============================================================
require_once __DIR__ . '/../includes/bootstrap.php';
$profileUser = current_student();
if (!$profileUser) redirect('/login/student.php');

$pageTitle       = 'ข้อมูลส่วนตัว';
$profileType     = 'student';
$profileTable    = 'core_students';
$profileCodeCol  = 'student_code';
$profileHeader   = 'student_header.php';
$profileFooter   = 'student_footer.php';
$profileLoginUrl = '/login/student.php';

require __DIR__ . '/../includes/profile_shared.php';