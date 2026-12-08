<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/backup_functions.php';
$currentAdmin = require_admin();
$pageTitle = 'สำรองข้อมูล';

ensure_backup_dir();

if (isset($_GET['download'])) {
    $req = basename((string)$_GET['download']);
    $full = BACKUP_DIR . '/' . $req;
    if (preg_match('/^mclass_.*\.(sql|zip)$/', $req) && is_file($full)) {
        while (ob_get_level() > 0) ob_end_clean();
        $mime = str_ends_with($req, '.zip') ? 'application/zip' : 'application/sql';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $req . '"');
        header('Content-Length: ' . filesize($full));
        readfile($full);
        log_action('download_backup', (int)$currentAdmin['id']);
        exit;
    }
    flash('error','ไม่พบไฟล์'); redirect('/admin/backup_system.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error','Invalid CSRF'); redirect('/admin/backup_system.php'); }
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'backup_db') {
            $r = backup_database();
            if ($r['ok']) flash('success', 'สำรองฐานข้อมูลสำเร็จ: ' . $r['filename'] . ' (' . bk_format_size($r['size']) . ' ด้วย ' . $r['engine'] . ')');
            else flash('error', 'ล้มเหลว: ' . $r['error']);
            log_action('backup_db', (int)$currentAdmin['id']);
        } elseif ($action === 'backup_files') {
            $r = backup_system_files();
            if ($r['ok']) flash('success', 'สำรองไฟล์สำเร็จ: ' . $r['filename'] . ' (' . $r['file_count'] . ' ไฟล์, ' . bk_format_size($r['size']) . ')');
            else flash('error', 'ล้มเหลว: ' . $r['error']);
            log_action('backup_files', (int)$currentAdmin['id']);
        } elseif ($action === 'delete') {
            $r = delete_backup_file($_POST['filename'] ?? '');
            if ($r['ok']) flash('success', 'ลบแล้ว');
            else flash('error', 'ลบไม่สำเร็จ: ' . $r['error']);
        }
    } catch (Throwable $e) { flash('error', 'Error: ' . $e->getMessage()); }
    redirect('/admin/backup_system.php');
}

$mysqldump = bk_find_mysqldump();
$hasZip = class_exists('ZipArchive');
$writable = is_dir(BACKUP_DIR) && is_writable(BACKUP_DIR);
$backups = list_backups();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="bi bi-cloud-arrow-down"></i> สำรองข้อมูล</h5>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h6 class="mb-0 fw-bold"><i class="bi bi-cpu text-primary me-1"></i> สถานะเซิร์ฟเวอร์</h6></div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3"><div class="p-3 bg-light rounded border"><small class="text-muted">OS / PHP</small><div class="fw-bold"><?= e(PHP_OS_FAMILY) ?> (PHP <?= e(PHP_VERSION) ?>)</div></div></div>
            <div class="col-md-3"><div class="p-3 bg-light rounded border"><small class="text-muted">mysqldump</small>
                <?php if ($mysqldump): ?><div class="fw-bold text-success"><i class="bi bi-check-circle"></i> พบ</div><div class="small text-muted"><?= e(basename($mysqldump)) ?></div>
                <?php else: ?><div class="fw-bold text-warning"><i class="bi bi-exclamation-circle"></i> ไม่พบ (ใช้ PDO)</div><?php endif; ?>
            </div></div>
            <div class="col-md-3"><div class="p-3 bg-light rounded border"><small class="text-muted">ZIP</small>
                <div class="fw-bold <?= $hasZip?'text-success':'text-danger' ?>"><?= $hasZip?'ZipArchive':'PowerShell' ?></div>
            </div></div>
            <div class="col-md-3"><div class="p-3 bg-light rounded border"><small class="text-muted">Backup Dir</small>
                <div class="fw-bold <?= $writable?'text-success':'text-danger' ?>"><?= $writable?'พร้อม':'ไม่มีสิทธิ์' ?></div>
                <div class="small text-muted text-break"><?= e(BACKUP_DIR) ?></div>
            </div></div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center">
                <div class="mb-3"><i class="bi bi-database fs-1 text-primary"></i></div>
                <h5>สำรองฐานข้อมูล</h5>
                <p class="text-muted small">บันทึกข้อมูลเป็นไฟล์ .sql</p>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="backup_db">
                    <button class="btn btn-primary w-100"><i class="bi bi-database-down"></i> สำรองฐานข้อมูล</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center">
                <div class="mb-3"><i class="bi bi-file-zip fs-1 text-success"></i></div>
                <h5>สำรองไฟล์ระบบ</h5>
                <p class="text-muted small">บีบอัดทุกไฟล์เป็น .zip</p>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="backup_files">
                    <button class="btn btn-success w-100" <?= !$hasZip?'disabled':'' ?>><i class="bi bi-archive"></i> สำรองไฟล์ (.zip)</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history text-primary me-1"></i> ไฟล์สำรอง (<?= count($backups) ?>)</h6>
    </div>
    <div class="card-body p-0">
        <?php if (empty($backups)): ?>
            <div class="text-center py-5 text-muted"><i class="bi bi-inbox fs-1 d-block mb-2"></i> ยังไม่มีไฟล์สำรอง</div>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-hover mb-0 align-middle">
                <thead class="table-light"><tr><th class="ps-4">ชื่อไฟล์</th><th>ประเภท</th><th>ขนาด</th><th>วันที่</th><th class="text-end pe-4">จัดการ</th></tr></thead>
                <tbody>
                    <?php foreach ($backups as $b): ?>
                        <?php $badge = match($b['type']) { 'FULL ZIP'=>'bg-warning text-dark', 'FILES ZIP'=>'bg-success', default=>'bg-primary' }; ?>
                        <tr>
                            <td class="ps-4"><code><?= e($b['filename']) ?></code></td>
                            <td><span class="badge <?= $badge ?>"><?= e($b['type']) ?></span></td>
                            <td><?= bk_format_size($b['size']) ?></td>
                            <td><?= date('d/m/Y H:i:s', $b['modified']) ?></td>
                            <td class="text-end pe-4">
                                <a href="?download=<?= urlencode($b['filename']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                                <form method="post" class="d-inline" onsubmit="return confirm('ลบ?')">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="filename" value="<?= e($b['filename']) ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>