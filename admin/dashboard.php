<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/academic_events_helper.php';
$currentAdmin = require_admin();
$pageTitle = 'Dashboard';

// --- Fetch Statistics ---
$stats = [
    'personnels' => (int)db()->query("SELECT COUNT(*) FROM core_personnels WHERE deleted_at IS NULL AND is_active = 1")->fetchColumn(),
    'students'   => (int)db()->query("SELECT COUNT(*) FROM core_students WHERE deleted_at IS NULL AND is_active = 1")->fetchColumn(),
    'admins'     => (int)db()->query("SELECT COUNT(*) FROM admins")->fetchColumn(),
    'modules'    => (int)db()->query("SELECT COUNT(*) FROM core_modules WHERE is_active = 1")->fetchColumn(),
];

// Latest backup
$latestBackup = null;
try {
    if (defined('BACKUP_DIR') || file_exists(__DIR__ . '/../includes/backup_functions.php')) {
        require_once __DIR__ . '/../includes/backup_functions.php';
        $backups = list_backups();
        $latestBackup = $backups[0] ?? null;
    }
} catch (Throwable $e) {}

$lastReset = get_setting('last_reset_at', null);
$lastResetBackup = get_setting('last_reset_backup', null);

$currTerm = get_current_term();
$nextTerms = get_upcoming_terms(1);
$nextTerm = $nextTerms[0] ?? null;
$termAlerts = get_term_notifications();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center">
                <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3 me-3">
                    <i class="bi bi-mortarboard fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">นักศึกษา</div>
                    <div class="fs-3 fw-bold"><?= number_format($stats['students']) ?></div>
                    <a href="<?= e(BASE_URL) ?>/admin/students.php" class="small text-decoration-none">จัดการ <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center">
                <div class="rounded-3 bg-success bg-opacity-10 text-success p-3 me-3">
                    <i class="bi bi-people fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">บุคลากร</div>
                    <div class="fs-3 fw-bold"><?= number_format($stats['personnels']) ?></div>
                    <a href="<?= e(BASE_URL) ?>/admin/personnels.php" class="small text-decoration-none">จัดการ <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center">
                <div class="rounded-3 bg-info bg-opacity-10 text-info p-3 me-3">
                    <i class="bi bi-calendar2-range fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">เทอมปัจจุบัน</div>
                    <div class="fs-6 fw-bold"><?= $currTerm ? e($currTerm['term_short_label']) : 'ยังไม่กำหนด' ?></div>
                    <a href="<?= e(BASE_URL) ?>/admin/academic_terms.php" class="small text-decoration-none">จัดการ <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center">
                <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3 me-3">
                    <i class="bi bi-puzzle fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">Modules Active</div>
                    <div class="fs-3 fw-bold"><?= number_format($stats['modules']) ?></div>
                    <a href="<?= e(BASE_URL) ?>/admin/modules.php" class="small text-decoration-none">จัดการ <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Second row: backup + reset + admin + site status -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Backup ล่าสุด</div>
                <?php if ($latestBackup): ?>
                    <div class="fw-semibold text-truncate" style="max-width: 100%;" title="<?= e($latestBackup['filename']) ?>">
                        <?= e($latestBackup['filename']) ?>
                    </div>
                    <div class="small text-muted">
                        <?= date('d/m/Y H:i', $latestBackup['modified']) ?>
                        · <?= bk_format_size($latestBackup['size']) ?>
                    </div>
                <?php else: ?>
                    <div class="text-muted">ยังไม่มี Backup</div>
                <?php endif; ?>
                <a href="<?= e(BASE_URL) ?>/admin/backup_system.php" class="small text-decoration-none mt-2 d-inline-block">จัดการ Backup <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Reset ล่าสุด</div>
                <?php if ($lastReset): ?>
                    <div class="fw-semibold"><?= date('d/m/Y H:i', strtotime($lastReset)) ?></div>
                    <?php if ($lastResetBackup): ?>
                        <div class="small text-muted text-truncate" title="<?= e($lastResetBackup) ?>">
                            Backup: <?= e($lastResetBackup) ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-muted">ยังไม่เคย Reset</div>
                <?php endif; ?>
                <a href="<?= e(BASE_URL) ?>/admin/reset_system.php" class="small text-decoration-none mt-2 d-inline-block">Reset System <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Site Status</div>
                <?php if (get_setting('site_status', 'on') === 'on'): ?>
                    <div class="fs-5 fw-bold text-success"><i class="bi bi-check-circle-fill"></i> Online</div>
                <?php else: ?>
                    <div class="fs-5 fw-bold text-danger"><i class="bi bi-x-circle-fill"></i> Offline</div>
                <?php endif; ?>
                <a href="<?= e(BASE_URL) ?>/admin/settings.php" class="small text-decoration-none mt-2 d-inline-block">ตั้งค่า <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Admin Login</div>
                <div class="fw-semibold"><?= e($currentAdmin['email']) ?></div>
                <div class="small text-muted">
                    <?= e(date('d/m/Y H:i', $_SESSION['login_at'] ?? time())) ?>
                </div>
                <div class="small text-muted mt-1">Total admins: <?= (int)$stats['admins'] ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Academic Calendar Alerts -->
<?php if (!empty($termAlerts)): ?>
<div class="mb-3">
    <?php foreach ($termAlerts as $al): ?>
        <div class="alert alert-<?= e($al['type']) ?> py-2 px-3 mb-2 d-flex align-items-start gap-2">
            <i class="bi <?= e($al['icon']) ?> fs-5 mt-1"></i>
            <div>
                <div class="fw-semibold"><?= e($al['title']) ?></div>
                <div class="small"><?= e($al['message']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Timeline Widget -->
<?php render_academic_timeline_widget('personnel'); ?>

<!-- Welcome Card -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <h5 class="card-title fw-bold mb-2">
            <i class="bi bi-speedometer2 text-primary"></i> ยินดีต้อนรับ, <?= e(trim(($currentAdmin['first_name'] ?? '') . ' ' . ($currentAdmin['last_name'] ?? ''))) ?>
        </h5>
        <p class="text-muted mb-0">เข้าสู่ระบบจัดการ <?= e(get_setting('site_name', APP_NAME)) ?> v<?= e(APP_VERSION) ?> — ใช้ Sidebar ด้านซ้ายเพื่อนำทาง</p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>