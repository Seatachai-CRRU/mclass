<?php
// ============================================================
// MClass - Auth Guards
// ============================================================
if (basename($_SERVER['PHP_SELF']) === 'auth.php') { http_response_code(403); exit('Forbidden'); }

function require_admin(): array {
    $admin = current_admin();
    if (!$admin) { flash('error', 'กรุณาเข้าสู่ระบบ'); redirect('/admin/login.php'); }
    return $admin;
}

function require_personnel(): array {
    $p = current_personnel();
    if (!$p) { flash('error', 'กรุณาเข้าสู่ระบบ'); redirect('/login/personnel.php'); }
    return $p;
}

function require_student(): array {
    $s = current_student();
    if (!$s) { flash('error', 'กรุณาเข้าสู่ระบบ'); redirect('/login/student.php'); }
    return $s;
}