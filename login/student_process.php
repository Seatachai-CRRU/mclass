<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/login/student.php');

if (get_setting('site_status', 'on') === 'off') {
    flash('error', 'Site is currently in maintenance mode.');
    redirect('/login/student.php');
}
if (!csrf_check($_POST['csrf'] ?? null)) {
    flash('error', 'CSRF Error');
    redirect('/login/student.php');
}

$rateLimit = check_login_rate_limit('student');
if ($rateLimit['locked']) {
    $wait = format_lockout_time($rateLimit['remaining_seconds']);
    flash('error', "พยายามเข้าสู่ระบบผิดเกิน {$rateLimit['max_attempts']} ครั้ง กรุณารออีก $wait");
    redirect('/login/student.php');
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$captcha  = trim($_POST['captcha'] ?? '');

if ($email === '' || $password === '' || $captcha === '') {
    flash('error', 'กรุณากรอกข้อมูลให้ครบ');
    redirect('/login/student.php');
}

$captchaAnswer = $_SESSION['user_captcha_answer'] ?? null;
$captchaTime   = $_SESSION['user_captcha_time'] ?? 0;
unset($_SESSION['user_captcha_answer'], $_SESSION['user_captcha_time']);

if ($captchaAnswer === null || (time() - $captchaTime) > 300) {
    flash('error', 'Captcha หมดอายุ กรุณาลองใหม่');
    redirect('/login/student.php');
}
if (!hash_equals((string)$captchaAnswer, $captcha)) {
    record_login_attempt('student');
    flash('error', 'Captcha ไม่ถูกต้อง');
    redirect('/login/student.php');
}

try {
    $stmt = db()->prepare('SELECT * FROM core_students WHERE email = ? AND deleted_at IS NULL LIMIT 1');
    $stmt->execute([$email]);
    $student = $stmt->fetch();
} catch (Throwable $e) {
    error_log($e->getMessage());
    redirect('/login/student.php');
}

if (!$student || !password_verify($password, $student['password_hash'])) {
    record_login_attempt('student');
    flash('error', 'Email หรือ Password ไม่ถูกต้อง');
    redirect('/login/student.php');
}
if (!$student['is_active']) {
    flash('error', 'บัญชีของคุณถูกระงับการใช้งาน');
    redirect('/login/student.php');
}

session_regenerate_id(true);
$_SESSION['student_id'] = $student['id'];
$_SESSION['login_at']   = time();
clear_login_attempts('student');
log_user_login('student', $student['id']);

flash('success', 'ยินดีต้อนรับ ' . $student['first_name']);
redirect('/student/dashboard.php');