<?php
// ============================================================
// MClass - Installer Helpers
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_name('MCLASS_INSTALL');
    session_start();
}

function inst_root(): string {
    return dirname(__DIR__);
}

function inst_is_installed(): bool {
    return file_exists(inst_root() . '/config/config.php')
        || file_exists(__DIR__ . '/.locked');
}

function inst_h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function inst_csrf(): string {
    if (empty($_SESSION['inst_csrf'])) {
        $_SESSION['inst_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['inst_csrf'];
}

function inst_check_csrf(?string $token): bool {
    return !empty($_SESSION['inst_csrf']) && is_string($token) && hash_equals($_SESSION['inst_csrf'], $token);
}

function inst_step_completed(string $step): bool {
    return !empty($_SESSION['inst_completed'][$step]);
}

function inst_mark_completed(string $step): void {
    $_SESSION['inst_completed'][$step] = true;
}

function inst_step_accessible(string $step, int $stepNumber): bool {
    if ($stepNumber <= 1) return true;
    for ($i = 1; $i < $stepNumber; $i++) {
        if (!inst_step_completed((string)$i)) return false;
    }
    return true;
}

function inst_log(string $message): void {
    $logFile = __DIR__ . '/install.log';
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . "\n";
    @file_put_contents($logFile, $line, FILE_APPEND);
}

function inst_db_connect(string $host, string $name, string $user, string $pass): PDO {
    $dsn = "mysql:host=$host;dbname=$name;charset=utf8mb4";
    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function inst_check_requirements(): array {
    $checks = [];

    // ===== CRITICAL (บังคับ) =====
    $checks[] = [
        'category' => 'critical',
        'label'    => 'PHP >= 8.0',
        'required' => true,
        'pass'     => version_compare(PHP_VERSION, '8.0.0', '>='),
        'detail'   => 'PHP ' . PHP_VERSION,
    ];

    $criticalExts = [
        'pdo'       => 'PDO (ฐานข้อมูล)',
        'pdo_mysql' => 'PDO MySQL Driver',
        'mbstring'  => 'Multibyte String (ภาษาไทย)',
        'openssl'   => 'OpenSSL (ความปลอดภัย)',
        'json'      => 'JSON (API)',
    ];
    foreach ($criticalExts as $ext => $label) {
        $checks[] = [
            'category' => 'critical',
            'label'    => "Extension: $label",
            'required' => true,
            'pass'     => extension_loaded($ext),
            'detail'   => extension_loaded($ext) ? 'โหลดแล้ว' : 'ไม่พบ — ต้องเปิดใน php.ini',
        ];
    }

    // ===== OPTIONAL (ไม่บังคับ — มี fallback) =====
    $optionalExts = [
        'gd'       => ['label' => 'Extension: GD (Image)',         'detail_ok' => 'โหลดแล้ว',     'detail_ng' => 'ไม่พบ (resize รูปจะใช้ CSS แทน)'],
        'zip'      => ['label' => 'Extension: Zip',                'detail_ok' => 'โหลดแล้ว',     'detail_ng' => 'ไม่พบ (backup จะใช้ PDO+CLI fallback)'],
        'curl'     => ['label' => 'Extension: cURL',               'detail_ok' => 'โหลดแล้ว',     'detail_ng' => 'ไม่พบ (ใช้ file_get_contents แทน)'],
        'fileinfo' => ['label' => 'Extension: Fileinfo',           'detail_ok' => 'โหลดแล้ว',     'detail_ng' => 'ไม่พบ (ใช้ MIME check พื้นฐาน)'],
        'exif'     => ['label' => 'Extension: EXIF (รูปภาพ)',      'detail_ok' => 'โหลดแล้ว',     'detail_ng' => 'ไม่พบ (ไม่บังคับ)'],
    ];
    foreach ($optionalExts as $ext => $info) {
        $checks[] = [
            'category' => 'optional',
            'label'    => $info['label'],
            'required' => false,
            'pass'     => extension_loaded($ext),
            'detail'   => extension_loaded($ext) ? $info['detail_ok'] : $info['detail_ng'],
        ];
    }

    // ===== FOLDERS (บังคับ) =====
    $folders = [
        'config/'           => inst_root() . '/config',
        'logs/'             => inst_root() . '/logs',
        'assets/uploads/'   => inst_root() . '/assets/uploads',
    ];
    foreach ($folders as $name => $path) {
        $exists = is_dir($path);
        $writable = $exists && is_writable($path);
        $checks[] = [
            'category' => 'critical',
            'label'    => "เขียนได้: $name",
            'required' => true,
            'pass'     => $writable,
            'detail'   => $exists ? ($writable ? 'พร้อม' : 'ไม่มีสิทธิ์เขียน') : 'ไม่พบโฟลเดอร์',
        ];
    }

    // ===== FILES (บังคับ) =====
    $schemaFile = inst_root() . '/sql/01_schema.sql';
    $checks[] = [
        'category' => 'critical',
        'label'    => 'ไฟล์ sql/01_schema.sql',
        'required' => true,
        'pass'     => is_file($schemaFile),
        'detail'   => is_file($schemaFile) ? 'พบ (' . round(filesize($schemaFile)/1024, 1) . ' KB)' : 'ไม่พบ',
    ];

    return $checks;
}

function inst_all_required_pass(array $checks): bool {
    foreach ($checks as $c) {
        if ($c['required'] && !$c['pass']) return false;
    }
    return true;
}

function inst_summary(array $checks): array {
    $criticalFail = 0;
    $optionalFail = 0;
    $criticalTotal = 0;
    $optionalTotal = 0;
    foreach ($checks as $c) {
        if ($c['required']) {
            $criticalTotal++;
            if (!$c['pass']) $criticalFail++;
        } else {
            $optionalTotal++;
            if (!$c['pass']) $optionalFail++;
        }
    }
    return [
        'critical_pass' => $criticalTotal - $criticalFail,
        'critical_total' => $criticalTotal,
        'optional_pass' => $optionalTotal - $optionalFail,
        'optional_total' => $optionalTotal,
        'ready'         => $criticalFail === 0,
    ];
}