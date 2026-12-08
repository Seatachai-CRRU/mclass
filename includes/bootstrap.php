<?php
// ============================================================
// MClass - Bootstrap: โหลด config + db + functions + session
// ============================================================

require_once __DIR__ . '/../config/config.php';

if (defined('APP_DEBUG') && APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', LOG_PATH . DIRECTORY_SEPARATOR . 'php-error.log');
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

// -------- Session --------
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('MCLASS_SESSION');
    session_start();
}

// -------- IE Browser Detection --------
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isIe = (bool)preg_match('/MSIE|Trident/i', $ua);
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
if ($isIe && $currentScript !== 'browser-unsupported.php') {
    if (!defined('BROWSER_CHECK_EXEMPT')) {
        header('Location: ' . rtrim(BASE_URL, '/') . '/browser-unsupported.php');
        exit;
    }
}