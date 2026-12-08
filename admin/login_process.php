<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/admin/login.php');

if (get_setting('site_status', 'on') === 'off') {
    flash('error', 'Site is currently in maintenance mode.');
    redirect('/admin/login.php');
}
if (!csrf_check($_POST['csrf'] ?? null)) {
    flash('error', 'CSRF Error');
    redirect('/admin/login.php');
}

$rateLimit = check_login_rate_limit('admin');
if ($rateLimit['locked']) {
    $wait = format_lockout_time($rateLimit['remaining_seconds']);
    flash('error', "พยายามเข้าสู่ระบบผิดเกิน {$rateLimit['max_attempts']} ครั้ง กรุณารออีก $wait");
    redirect('/admin/login.php');
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$captcha  = trim($_POST['captcha'] ?? '');

if ($email === '' || $password === '' || $captcha === '') {
    flash('error', 'กรุณากรอกข้อมูลให้ครบ');
    redirect('/admin/login.php');
}

$captchaAnswer = $_SESSION['admin_captcha_answer'] ?? null;
$captchaTime   = $_SESSION['admin_captcha_time'] ?? 0;
unset($_SESSION['admin_captcha_answer'], $_SESSION['admin_captcha_time']);

if ($captchaAnswer === null || (time() - $captchaTime) > 300) {
    flash('error', 'Captcha หมดอายุ กรุณาลองใหม่');
    redirect('/admin/login.php');
}
if (!hash_equals((string)$captchaAnswer, $captcha)) {
    record_login_attempt('admin');
    flash('error', 'Captcha ไม่ถูกต้อง');
    redirect('/admin/login.php');
}

try {
    $stmt = db()->prepare('SELECT * FROM admins WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
} catch (Throwable $e) {
    error_log($e->getMessage());
    redirect('/admin/login.php');
}

if (!$admin || !password_verify($password, $admin['password'])) {
    record_login_attempt('admin');
    flash('error', 'Email หรือ Password ไม่ถูกต้อง');
    redirect('/admin/login.php');
}

session_regenerate_id(true);
$_SESSION['admin_id']   = $admin['id'];
$_SESSION['admin_name'] = trim($admin['first_name'] . ' ' . $admin['last_name']);
$_SESSION['login_at']   = time();
clear_login_attempts('admin');
log_action('login', (int)$admin['id']);
log_user_login('admin', (int)$admin['id']);

flash('success', 'ยินดีต้อนรับ ' . $admin['first_name']);
redirect('/admin/dashboard.php');