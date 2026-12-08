<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (current_admin())     redirect('/admin/dashboard.php');
if (current_student())   redirect('/student/dashboard.php');
if (current_personnel()) redirect('/personnel/dashboard.php');

redirect('/login.php');