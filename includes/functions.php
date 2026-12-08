<?php
// ============================================================
// MClass - Shared Helper Functions
// ============================================================

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function redirect(string $path): void {
    header('Location: ' . rtrim(BASE_URL, '/') . '/' . ltrim($path, '/'));
    exit;
}

function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function asset_url(string $path = ''): string { return BASE_URL . '/assets/' . ltrim($path, '/'); }
function upload_url(string $path = ''): string { return UPLOAD_URL . '/' . ltrim($path, '/'); }

function get_setting(string $key, $default = null) {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll() as $r) {
                $cache[$r['setting_key']] = $r['setting_value'];
            }
        } catch (Throwable $e) { error_log('[MClass][get_setting] ' . $e->getMessage()); }
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

function set_setting(string $key, string $value): bool {
    try {
        $stmt = db()->prepare(
            'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ' .
            'ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        return $stmt->execute([$key, $value]);
    } catch (Throwable $e) { error_log('[MClass][set_setting] ' . $e->getMessage()); return false; }
}

function flash(string $key, ?string $msg = null) {
    if ($msg !== null) { $_SESSION['_flash'][$key] = $msg; return null; }
    if (!isset($_SESSION['_flash'][$key])) return null;
    $v = $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);
    return $v;
}

function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf'];
}

function csrf_check(?string $token): bool {
    return !empty($_SESSION['_csrf']) && is_string($token) && hash_equals($_SESSION['_csrf'], $token);
}

// ---------- Auth ----------
function current_admin(): ?array {
    if (empty($_SESSION['admin_id'])) return null;
    static $cached = null;
    if ($cached !== null && (int)$cached['id'] === (int)$_SESSION['admin_id']) return $cached;
    try {
        $stmt = db()->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['admin_id']]);
        $cached = $stmt->fetch() ?: null;
        return $cached;
    } catch (Throwable $e) { return null; }
}

function current_personnel(): ?array {
    if (empty($_SESSION['personnel_id'])) return null;
    static $cached = null;
    if ($cached !== null && (int)$cached['id'] === (int)$_SESSION['personnel_id']) return $cached;
    try {
        $stmt = db()->prepare('SELECT * FROM core_personnels WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$_SESSION['personnel_id']]);
        $cached = $stmt->fetch() ?: null;
        return $cached;
    } catch (Throwable $e) { return null; }
}

function current_student(): ?array {
    if (empty($_SESSION['student_id'])) return null;
    static $cached = null;
    if ($cached !== null && (int)$cached['id'] === (int)$_SESSION['student_id']) return $cached;
    try {
        $stmt = db()->prepare('SELECT * FROM core_students WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$_SESSION['student_id']]);
        $cached = $stmt->fetch() ?: null;
        return $cached;
    } catch (Throwable $e) { return null; }
}

function log_action(string $action, ?int $adminId = null): void {
    try {
        db()->prepare('INSERT INTO admin_logs (admin_id, action, ip_address, user_agent) VALUES (?, ?, ?, ?)')
            ->execute([
                $adminId ?? ($_SESSION['admin_id'] ?? 0),
                $action,
                $_SERVER['REMOTE_ADDR'] ?? '',
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            ]);
    } catch (Throwable $e) { error_log('[MClass][log_action] ' . $e->getMessage()); }
}

function log_user_login(string $userType, int $userId): void {
    try {
        db()->prepare('INSERT INTO core_login_logs (user_type, user_id, ip_address, user_agent) VALUES (?, ?, ?, ?)')
            ->execute([$userType, $userId, $_SERVER['REMOTE_ADDR'] ?? '', substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
    } catch (Throwable $e) { error_log('[MClass][log_user_login] ' . $e->getMessage()); }
}

// ---------- Format helpers ----------
function format_thai_date(?string $dateStr, bool $fullMonth = false): string {
    if (!$dateStr) return '-';
    $ts = strtotime($dateStr);
    if ($ts === false) return $dateStr;

    $short = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $full  = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];

    $m = $fullMonth ? $full[(int)date('n', $ts)] : $short[(int)date('n', $ts)];
    return date('j', $ts) . ' ' . $m . ' ' . ((int)date('Y', $ts) + 543);
}

// ---------- Login rate limit ----------
function check_login_rate_limit(string $type): array {
    $max = (int)get_setting('login_max_attempts_' . $type, 5);
    $lockoutMin = (int)get_setting('login_lockout_minutes', 15);
    $lockSec = $lockoutMin * 60;
    $key = '_login_attempts_' . $type;
    $now = time();
    $attempts = array_values(array_filter($_SESSION[$key] ?? [], fn($t) => ($now - $t) < $lockSec));
    $_SESSION[$key] = $attempts;
    if (count($attempts) >= $max) {
        $oldest = min($attempts);
        return ['locked' => true, 'remaining_seconds' => max(0, $lockSec - ($now - $oldest)), 'max_attempts' => $max];
    }
    return ['locked' => false, 'remaining_seconds' => 0, 'max_attempts' => $max];
}

function record_login_attempt(string $type): void {
    $key = '_login_attempts_' . $type;
    $_SESSION[$key] = $_SESSION[$key] ?? [];
    $_SESSION[$key][] = time();
}

function clear_login_attempts(string $type): void { unset($_SESSION['_login_attempts_' . $type]); }

function format_lockout_time(int $s): string {
    if ($s < 60) return $s . ' วินาที';
    $m = intdiv($s, 60); $sec = $s % 60;
    return $sec > 0 ? "$m นาที $sec วินาที" : "$m นาที";
}
// ============================================================
// Students & Personnels Helpers
// ============================================================

/**
 * สร้างข้อมูลเริ่มต้นของนักศึกษา (email, password, hint, phone)
 */
function generate_student_defaults(string $studentCode): array
{
    $domain = get_setting('email_domain', '@crru.ac.th');
    return [
        'email'         => $studentCode . $domain,
        'phone'         => '0123456789',
        'password_hash' => password_hash($studentCode, PASSWORD_BCRYPT),
        'password_hint' => substr($studentCode, 0, 2) . str_repeat('*', 10),
    ];
}

/**
 * ตรวจสอบว่านักศึกษาเคยมีประวัติ login หรือไม่
 */
function student_has_history(int $studentId): bool
{
    if ($studentId <= 0) return false;
    try {
        $stmt = db()->prepare('SELECT COUNT(*) FROM core_login_logs WHERE user_type = ? AND user_id = ?');
        $stmt->execute(['student', $studentId]);
        return (int)$stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        error_log('[MClass][student_has_history] ' . $e->getMessage());
        return true;
    }
}

/**
 * Format เบอร์โทร 081-234-5678
 */
function format_thai_phone($phone): string
{
    $digits = preg_replace('/[^0-9]/', '', (string)$phone);
    if ($digits === '') return '-';
    if (strlen($digits) === 10) return substr($digits, 0, 3) . '-' . substr($digits, 3, 3) . '-' . substr($digits, 6, 4);
    if (strlen($digits) === 9)  return substr($digits, 0, 2) . '-' . substr($digits, 2, 3) . '-' . substr($digits, 5, 4);
    return $phone;
}

/**
 * Normalize study_type (weekday/weekend)
 */
function normalize_study_type(?string $val, string $default = 'weekday'): string
{
    $v = mb_strtolower(trim((string)$val), 'UTF-8');
    if ($v === '') return $default;
    if (in_array($v, ['weekend', 'ส-อา', 'เสาร์-อาทิตย์', 'เสาร์–อาทิตย์', '2'], true)) return 'weekend';
    return 'weekday';
}

/**
 * แสดง badge ของ study_type
 */
function format_study_type_badge(?string $type): string
{
    return ($type === 'weekend')
        ? '<span class="badge bg-warning-subtle text-warning-emphasis border">เสาร์–อาทิตย์</span>'
        : '<span class="badge bg-info-subtle text-info-emphasis border">จันทร์–ศุกร์</span>';
}

/**
 * Export นักศึกษาเป็น CSV
 */
function export_students_csv(): void
{
    if (function_exists('current_admin') && !current_admin()) { http_response_code(403); exit('Forbidden'); }

    try {
        $stmt = db()->query('
            SELECT s.student_code, p.prefix_name, s.first_name, s.last_name,
                   s.email, s.phone, f.faculty_name, pr.program_name, b.branch_name,
                   s.study_type, s.is_active
            FROM core_students s
            LEFT JOIN core_prefixes  p  ON s.prefix_id  = p.id
            LEFT JOIN core_faculties f  ON s.faculty_id = f.id
            LEFT JOIN core_programs  pr ON s.program_id = pr.id
            LEFT JOIN core_branches  b  ON s.branch_id  = b.id
            WHERE s.deleted_at IS NULL
            ORDER BY s.student_code ASC
        ');
        $students = $stmt->fetchAll();

        $filename = "students_backup_" . date("Ymd_His") . ".csv";
        header("Content-Type: text/csv; charset=utf-8");
        header("Content-Disposition: attachment; filename=$filename");

        $output = fopen("php://output", "w");
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['รหัสนักศึกษา','คำนำหน้า','ชื่อ','นามสกุล','Email','เบอร์โทร','คณะ','โปรแกรม','แขนง','ภาค','สถานะ']);
        foreach ($students as $s) {
            fputcsv($output, [
                $s['student_code'], $s['prefix_name'], $s['first_name'], $s['last_name'],
                $s['email'], $s['phone'], $s['faculty_name'], $s['program_name'], $s['branch_name'],
                $s['study_type'] === 'weekend' ? 'เสาร์-อาทิตย์' : 'จันทร์-ศุกร์',
                $s['is_active'] ? 'เปิดใช้งาน' : 'ระงับ',
            ]);
        }
        fclose($output);
        exit;
    } catch (Throwable $e) {
        die("Export failed: " . $e->getMessage());
    }
}