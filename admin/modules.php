<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/module_helper.php';
$currentAdmin = require_admin();
$pageTitle = 'Module Manager';

// ---------- POST Actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error', 'Invalid CSRF token'); redirect('/admin/modules.php'); }
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle') {
        $moduleKey = trim($_POST['module_key'] ?? '');
        $target = (int)($_POST['target'] ?? 0);
        try {
            $stmt = db()->prepare("SELECT is_core FROM core_modules WHERE module_key = ? LIMIT 1");
            $stmt->execute([$moduleKey]);
            $row = $stmt->fetch();
            if (!$row) throw new Exception('ไม่พบ module');
            if ((int)$row['is_core'] === 1) throw new Exception('ไม่สามารถปิด module core ได้');

            db()->prepare("UPDATE core_modules SET is_active = ? WHERE module_key = ?")->execute([$target, $moduleKey]);
            log_action(($target ? 'enable' : 'disable') . '_module: ' . $moduleKey, (int)$currentAdmin['id']);
            flash('success', ($target ? 'เปิดใช้งาน' : 'ปิดใช้งาน') . " module {$moduleKey} แล้ว");
        } catch (Throwable $e) {
            flash('error', 'Error: ' . $e->getMessage());
        }
        redirect('/admin/modules.php');
    }

    if ($action === 'register') {
        $folder = basename($_POST['folder'] ?? '');
        if ($folder === '') { flash('error', 'ไม่ระบุ folder'); redirect('/admin/modules.php'); }
        $result = register_module_from_manifest($folder);
        if ($result['ok']) {
            log_action('register_module: ' . $result['key'], (int)$currentAdmin['id']);
            flash('success', "Register module '{$result['key']}' สำเร็จ");
        } else {
            flash('error', 'Register ไม่สำเร็จ: ' . $result['error']);
        }
        redirect('/admin/modules.php');
    }

    if ($action === 'delete') {
        $moduleKey = trim($_POST['module_key'] ?? '');
        try {
            $stmt = db()->prepare("SELECT is_core FROM core_modules WHERE module_key = ?");
            $stmt->execute([$moduleKey]);
            $row = $stmt->fetch();
            if (!$row) throw new Exception('ไม่พบ module');
            if ((int)$row['is_core'] === 1) throw new Exception('ไม่สามารถลบ module core ได้');
            if ((int)$row['is_active'] === 1) throw new Exception('กรุณาปิด module ก่อนลบ');

            db()->prepare("DELETE FROM module_menus WHERE module_key = ?")->execute([$moduleKey]);
            db()->prepare("DELETE FROM core_modules WHERE module_key = ?")->execute([$moduleKey]);
            log_action('delete_module: ' . $moduleKey, (int)$currentAdmin['id']);
            flash('success', "ลบ module {$moduleKey} แล้ว (ข้อมูลใน DB ยังอยู่)");
        } catch (Throwable $e) {
            flash('error', 'Error: ' . $e->getMessage());
        }
        redirect('/admin/modules.php');
    }
}

$modules = db()->query("SELECT * FROM core_modules ORDER BY is_core DESC, id ASC")->fetchAll();
$scanned = scan_new_modules();
$newModules = array_filter($scanned, fn($m) => !$m['is_registered']);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="mb-0"><i class="bi bi-puzzle"></i> Module Manager</h5>
        <small class="text-muted">จัดการโมดูลทั้งหมดในระบบ — เปิด/ปิด, register, ลบ</small>
    </div>
    <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> กลับ Dashboard
    </a>
</div>

<!-- Summary -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Modules ทั้งหมด</div>
                <div class="fs-4 fw-bold text-primary"><?= count($modules) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Active</div>
                <div class="fs-4 fw-bold text-success">
                    <?= count(array_filter($modules, fn($m) => (int)$m['is_active'] === 1)) ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Inactive</div>
                <div class="fs-4 fw-bold text-secondary">
                    <?= count(array_filter($modules, fn($m) => (int)$m['is_active'] === 0)) ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">ยังไม่ Register</div>
                <div class="fs-4 fw-bold text-warning"><?= count($newModules) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- New Modules Found -->
<?php if (!empty($newModules)): ?>
<div class="alert alert-warning">
    <h6 class="fw-bold"><i class="bi bi-search"></i> พบ Modules ใหม่ที่ยังไม่ Register (<?= count($newModules) ?>)</h6>
    <div class="mt-2">
        <?php foreach ($newModules as $nm): ?>
            <div class="d-flex align-items-center justify-content-between bg-white p-2 rounded border mb-1">
                <div>
                    <strong><?= e($nm['manifest']['name'] ?? $nm['folder']) ?></strong>
                    <span class="badge bg-secondary ms-2">v<?= e($nm['manifest']['version'] ?? '1.0.0') ?></span>
                    <small class="text-muted ms-2">folder: <?= e($nm['folder']) ?></small>
                </div>
                <form method="post" class="d-inline" onsubmit="return confirm('Register module นี้?')">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="register">
                    <input type="hidden" name="folder" value="<?= e($nm['folder']) ?>">
                    <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-plus-circle"></i> Register</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Modules List -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Module</th>
                        <th>Version</th>
                        <th>Author</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Core</th>
                        <th class="text-end">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($modules as $m):
                        $isCore = (int)$m['is_core'] === 1;
                        $isActive = (int)$m['is_active'] === 1;
                    ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($m['module_name']) ?></div>
                                <small class="text-muted"><code><?= e($m['module_key']) ?></code></small>
                                <?php if (!empty($m['description'])): ?>
                                    <div class="small text-muted mt-1"><?= e($m['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-light text-dark border">v<?= e($m['version']) ?></span></td>
                            <td><small><?= e($m['author'] ?: '-') ?></small></td>
                            <td class="text-center">
                                <?php if ($isActive): ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><i class="bi bi-pause-circle"></i> Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($isCore): ?>
                                    <span class="badge bg-primary"><i class="bi bi-shield-lock"></i> Core</span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if (!$isCore): ?>
                                    <form method="post" class="d-inline" onsubmit="return confirm('ยืนยัน<?= $isActive ? 'ปิด' : 'เปิด' ?>ใช้งาน module <?= e($m['module_name']) ?>?')">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="module_key" value="<?= e($m['module_key']) ?>">
                                        <input type="hidden" name="target" value="<?= $isActive ? 0 : 1 ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-<?= $isActive ? 'warning' : 'success' ?>" title="<?= $isActive ? 'ปิด' : 'เปิด' ?>">
                                            <i class="bi bi-<?= $isActive ? 'pause' : 'play' ?>"></i>
                                        </button>
                                    </form>
                                    <?php if (!$isActive): ?>
                                        <form method="post" class="d-inline" onsubmit="return confirm('ลบ module นี้? (ข้อมูลใน DB ยังอยู่)')">
                                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="module_key" value="<?= e($m['module_key']) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="ลบ"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small"><i class="bi bi-lock"></i> Core</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="alert alert-info mt-4 small">
    <i class="bi bi-info-circle"></i>
    <strong>คำแนะนำ:</strong>
    <ul class="mb-0 mt-2">
        <li>Modules ที่ติดตั้งใหม่: วางใน <code>modules/{name}/</code> พร้อม <code>manifest.json</code></li>
        <li>กด "Register" เพื่อเพิ่มเข้า DB → Sidebar จะแสดงเมนูอัตโนมัติ</li>
        <li>ปิด module ก่อนลบเสมอ — ข้อมูลใน DB จะไม่ถูกลบ</li>
        <li>Module Core ไม่สามารถปิดหรือลบได้</li>
    </ul>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>