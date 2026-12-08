<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/login/personnel.php');

if (get_setting('site_status', 'on') === 'off') {
    flash('error', 'Site is currently in maintenance mode.');
    redirect('/login/personnel.php');
}
if (!csrf_check($_POST['csrf'] ?? null)) {
    flash('error', 'CSRF Error');
    redirect('/login/personnel.php');
}

$rateLimit = check_login_rate_limit('personnel');
if ($rateLimit['locked']) {
    $wait = format_lockout_time($rateLimit['remaining_seconds']);
    flash('error', "พยายามเข้าสู่ระบบผิดเกิน {$rateLimit['max_attempts']} ครั้ง กรุณารออีก $wait");
    redirect('/login/personnel.php');
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$captcha  = trim($_POST['captcha'] ?? '');

if ($email === '' || $password === '' || $captcha === '') {
    flash('error', 'กรุณากรอกข้อมูลให้ครบ');
    redirect('/login/personnel.php');
}

$captchaAnswer = $_SESSION['user_captcha_answer'] ?? null;
$captchaTime   = $_SESSION['user_captcha_time'] ?? 0;
unset($_SESSION['user_captcha_answer'], $_SESSION['user_captcha_time']);

if ($captchaAnswer === null || (time() - $captchaTime) > 300) {
    flash('error', 'Captcha หมดอายุ กรุณาลองใหม่');
    redirect('/login/personnel.php');
}
if (!hash_equals((string)$captchaAnswer, $captcha)) {
    record_login_attempt('personnel');
    flash('error', 'Captcha ไม่ถูกต้อง');
    redirect('/login/personnel.php');
}

try {
    $stmt = db()->prepare('SELECT * FROM core_personnels WHERE email = ? AND deleted_at IS NULL LIMIT 1');
    $stmt->execute([$email]);
    $personnel = $stmt->fetch();
} catch (Throwable $e) {
    error_log($e->getMessage());
    redirect('/login/personnel.php');
}

if (!$personnel || !password_verify($password, $personnel['password_hash'])) {
    record_login_attempt('personnel');
    flash('error', 'Email หรือ Password ไม่ถูกต้อง');
    redirect('/login/personnel.php');
}
if (!$personnel['is_active']) {
    flash('error', 'บัญชีของคุณถูกระงับการใช้งาน');
    redirect('/login/personnel.php');
}

session_regenerate_id(true);
$_SESSION['personnel_id']   = $personnel['id'];
$_SESSION['personnel_type'] = $personnel['personnel_type'];
$_SESSION['login_at']       = time();
clear_login_attempts('personnel');
log_user_login($personnel['personnel_type'], $personnel['id']);

flash('success', 'ยินดีต้อนรับ ' . $personnel['first_name']);
redirect('/personnel/dashboard.php');