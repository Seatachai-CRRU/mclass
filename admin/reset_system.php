<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/backup_functions.php';
require_once __DIR__ . '/../includes/reset_functions.php';
$currentAdmin = require_admin();
$pageTitle = 'Reset System';

$step = $_GET['step'] ?? 'start';

// ============================================================
// STEP 1: สร้าง Backup ก่อน
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'backup_first') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error','Invalid CSRF'); redirect('/admin/reset_system.php'); }
    try {
        $r = backup_database();
        if (!$r['ok']) {
            flash('error', 'Backup ล้มเหลว: ' . $r['error'] . ' — ไม่สามารถ Reset ได้');
            redirect('/admin/reset_system.php');
        }
        log_action('backup_for_reset', (int)$currentAdmin['id']);
        $_SESSION['_reset_backup'] = [
            'filename' => $r['filename'],
            'size'     => $r['size'],
            'created'  => time(),
        ];
        flash('success', 'Backup สำเร็จ: ' . $r['filename'] . ' (' . bk_format_size($r['size']) . ') — กรุณายืนยันการ Reset');
        redirect('/admin/reset_system.php?step=confirm');
    } catch (Throwable $e) {
        flash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        redirect('/admin/reset_system.php');
    }
}

// ============================================================
// STEP 2: Execute Reset
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'execute_reset') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error','Invalid CSRF'); redirect('/admin/reset_system.php'); }

    $backupFile = $_SESSION['_reset_backup'] ?? null;
    if (!$backupFile || (time() - $backupFile['created']) > 1800) {
        unset($_SESSION['_reset_backup']);
        flash('error', 'Session Backup หมดอายุ กรุณาเริ่มใหม่');
        redirect('/admin/reset_system.php');
    }

    $confirmWord = trim($_POST['confirm_word'] ?? '');
    if ($confirmWord !== 'RESET MCLASS') {
        flash('error', 'คำยืนยันไม่ถูกต้อง ต้องพิมพ์ "RESET MCLASS"');
        redirect('/admin/reset_system.php?step=confirm');
    }

    $password = $_POST['admin_password'] ?? '';
    if (!password_verify($password, $currentAdmin['password'])) {
        flash('error', 'รหัสผ่าน Admin ไม่ถูกต้อง');
        log_action('reset_failed_password', (int)$currentAdmin['id']);
        redirect('/admin/reset_system.php?step=confirm');
    }

    $includeAdminLogs = !empty($_POST['include_admin_logs']);
    $clearUploads     = !empty($_POST['clear_uploads']);

    $result = execute_reset($includeAdminLogs, $clearUploads);

    if (!$result['ok']) {
        flash('error', 'Reset ล้มเหลว: ' . implode(', ', $result['errors']));
        redirect('/admin/reset_system.php?step=confirm');
    }

    $totalRows = array_sum($result['tables']);
    log_action('reset_system: ' . implode(',', array_keys($result['tables'])) . " rows=$totalRows files={$result['files']}", (int)$currentAdmin['id']);

    set_setting('last_reset_at', date('Y-m-d H:i:s'));
    set_setting('last_reset_backup', $backupFile['filename']);

    unset($_SESSION['_reset_backup']);

    $msg = "Reset สำเร็จ! ลบข้อมูล {$totalRows} แถว";
    if ($clearUploads) $msg .= ", ลบไฟล์ {$result['files']} ไฟล์";
    if (!empty($result['tables'])) {
        $parts = [];
        foreach ($result['tables'] as $t => $c) { if ($c > 0) $parts[] = "$t ($c)"; }
        if ($parts) $msg .= " — " . implode(', ', array_slice($parts, 0, 5));
    }
    flash('success', $msg);
    redirect('/admin/dashboard.php');
}

// ============================================================
// ตรวจสอบ Session
// ============================================================
$recentBackup = $_SESSION['_reset_backup'] ?? null;
if ($recentBackup && (time() - $recentBackup['created']) > 1800) {
    unset($_SESSION['_reset_backup']);
    $recentBackup = null;
    if ($step === 'confirm') {
        flash('error', 'Session Backup หมดอายุ กรุณาสร้างใหม่');
        redirect('/admin/reset_system.php');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 text-danger"><i class="bi bi-exclamation-triangle-fill"></i> Reset System</h5>
    <a href="<?= e(BASE_URL) ?>/admin/backup_system.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> กลับหน้าจัดการ Backup
    </a>
</div>

<div class="alert alert-danger">
    <i class="bi bi-exclamation-octagon-fill"></i>
    <strong>คำเตือน:</strong> การกระทำนี้จะลบข้อมูลอย่างถาวร — ระบบจะ<b>บังคับให้ Backup ก่อนเสมอ</b> เพื่อความปลอดภัย
</div>

<?php if ($step === 'start'): ?>

<div class="card shadow-sm">
    <div class="card-header bg-warning text-dark">
        <strong><i class="bi bi-1-circle-fill"></i> ขั้นที่ 1: สร้าง Backup ก่อน (บังคับ)</strong>
    </div>
    <div class="card-body">
        <p>ระบบจะทำการ Backup <strong>ฐานข้อมูลทั้งหมด</strong> ก่อนเริ่มลบข้อมูล<br>
        <small class="text-muted">ไฟล์จะเก็บใน <code><?= e(BACKUP_DIR) ?></code></small></p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="backup_first">
            <button type="submit" class="btn btn-primary"><i class="bi bi-cloud-arrow-down"></i> สร้าง Backup และไปขั้นต่อไป</button>
        </form>
    </div>
</div>

<?php elseif ($step === 'confirm' && $recentBackup): ?>

<div class="alert alert-success">
    <i class="bi bi-check-circle-fill"></i> <strong>Backup สำเร็จ!</strong><br>
    ไฟล์: <code><?= e($recentBackup['filename']) ?></code> (<?= bk_format_size($recentBackup['size']) ?>)<br>
    <a href="<?= e(BASE_URL) ?>/admin/backup_system.php?download=<?= urlencode($recentBackup['filename']) ?>" class="btn btn-sm btn-outline-success mt-2">
        <i class="bi bi-download"></i> Download Backup
    </a>
</div>

<div class="card shadow-sm border-danger">
    <div class="card-header bg-danger text-white">
        <strong><i class="bi bi-2-circle-fill"></i> ขั้นที่ 2: ยืนยันการ Reset</strong>
    </div>
    <div class="card-body">
        <div class="alert alert-warning">
            <strong>จะลบข้อมูล:</strong>
            <ul class="mb-0 mt-1">
                <li>นักศึกษา, บุคลากร, หน่วยงาน, ห้องเรียน</li>
                <li>กำหนดปีการศึกษา, คำนำหน้า, ตำแหน่ง</li>
                <li>ประวัติการเข้าสู่ระบบ, ค่าตั้งค่าเว็บไซต์</li>
            </ul>
            <div class="mt-2 text-success fw-bold"><i class="bi bi-shield-check"></i> ไม่ลบ: <code>admins</code> (บัญชี Admin) และ <code>core_modules</code></div>
        </div>

        <form method="post" id="resetForm">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="execute_reset">

            <h6 class="text-danger mt-3"><i class="bi bi-shield-lock"></i> ตัวเลือกเพิ่มเติม</h6>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="clear_uploads" value="1" id="chk_uploads">
                <label class="form-check-label" for="chk_uploads">
                    <strong>ลบไฟล์ Upload ทั้งหมดด้วย</strong> (profiles, documents, news, portfolio)
                </label>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="include_admin_logs" value="1" id="chk_logs">
                <label class="form-check-label" for="chk_logs">
                    ลบ <code>admin_logs</code> ด้วย (log ของ admin)
                </label>
            </div>

            <hr>
            <h6 class="text-danger"><i class="bi bi-shield-lock"></i> ยืนยันความปลอดภัย (3 ชั้น)</h6>

            <div class="mb-3">
                <label class="form-label">1. พิมพ์คำยืนยัน: <code class="text-danger">RESET MCLASS</code></label>
                <input type="text" name="confirm_word" class="form-control" required placeholder="พิมพ์ให้ตรงเป๊ะ" autocomplete="off">
            </div>

            <div class="mb-3">
                <label class="form-label">2. รหัสผ่าน Admin (<?= e($currentAdmin['email']) ?>)</label>
                <input type="password" name="admin_password" class="form-control" required autocomplete="new-password">
            </div>

            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="chk_understand" required>
                    <label class="form-check-label text-danger fw-bold" for="chk_understand">
                        3. ฉันเข้าใจว่าการกระทำนี้ไม่สามารถย้อนกลับได้
                    </label>
                </div>
            </div>

            <div class="d-flex gap-2">
                <a href="<?= e(BASE_URL) ?>/admin/reset_system.php" class="btn btn-secondary"><i class="bi bi-x-circle"></i> ยกเลิก</a>
                <button type="submit" class="btn btn-danger" onclick="return confirm('ยืนยันการลบข้อมูล?\n\nการกระทำนี้ไม่สามารถย้อนกลับได้!')">
                    <i class="bi bi-trash"></i> ยืนยันการ Reset
                </button>
            </div>
        </form>
    </div>
</div>

<?php else: ?>

<div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle-fill"></i> Session หมดอายุ หรือยังไม่ได้สร้าง Backup
    <br><a href="<?= e(BASE_URL) ?>/admin/reset_system.php" class="btn btn-primary btn-sm mt-2">เริ่มใหม่</a>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>