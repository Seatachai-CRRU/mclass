<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
$currentAdmin = require_admin();
$pageTitle = 'Site Settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error','Invalid CSRF'); redirect('/admin/settings.php'); }
    $action = $_POST['action'] ?? '';

    if ($action === 'save_general') {
        set_setting('site_name', trim($_POST['site_name'] ?? 'MClass'));
        set_setting('site_description', trim($_POST['site_description'] ?? ''));
        set_setting('site_status', ($_POST['site_status'] ?? 'on') === 'off' ? 'off' : 'on');
        set_setting('theme_color', preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['theme_color'] ?? '') ? $_POST['theme_color'] : '#0d6efd');
        set_setting('font_family', in_array($_POST['font_family'] ?? '', ['Sarabun','IBM Plex Sans Thai','Noto Sans Thai','Kanit','Prompt'], true) ? $_POST['font_family'] : 'Sarabun');
        set_setting('email_domain', trim($_POST['email_domain'] ?? '@crru.ac.th'));
        log_action('update_settings', (int)$currentAdmin['id']);
        flash('success','บันทึกการตั้งค่าทั่วไปแล้ว');
        redirect('/admin/settings.php');
    }

    if ($action === 'save_security') {
        set_setting('login_max_attempts_admin', (string)max(1,(int)($_POST['login_max_attempts_admin'] ?? 5)));
        set_setting('login_max_attempts_personnel', (string)max(1,(int)($_POST['login_max_attempts_personnel'] ?? 5)));
        set_setting('login_max_attempts_student', (string)max(1,(int)($_POST['login_max_attempts_student'] ?? 5)));
        set_setting('login_lockout_minutes', (string)max(1,(int)($_POST['login_lockout_minutes'] ?? 15)));
        log_action('update_security', (int)$currentAdmin['id']);
        flash('success','บันทึกความปลอดภัยแล้ว');
        redirect('/admin/settings.php');
    }

    if ($action === 'upload_logo' && !empty($_FILES['logo']['name'])) {
        $r = upload_image_simple($_FILES['logo'], 'logo', ['jpg','jpeg','png','svg'], 512*1024);
        if ($r['ok']) { set_setting('logo_path', $r['path']); flash('success','อัปโหลดโลโก้แล้ว'); }
        else flash('error', $r['error']);
        redirect('/admin/settings.php');
    }
    if ($action === 'upload_favicon' && !empty($_FILES['favicon']['name'])) {
        $r = upload_image_simple($_FILES['favicon'], 'favicon', ['ico','png','svg'], 128*1024);
        if ($r['ok']) { set_setting('favicon_path', $r['path']); flash('success','อัปโหลด favicon แล้ว'); }
        else flash('error', $r['error']);
        redirect('/admin/settings.php');
    }
    if ($action === 'remove_logo') { set_setting('logo_path', ''); flash('success','ลบโลโก้แล้ว'); redirect('/admin/settings.php'); }
    if ($action === 'remove_favicon') { set_setting('favicon_path', ''); flash('success','ลบ favicon แล้ว'); redirect('/admin/settings.php'); }
}

function upload_image_simple(array $file, string $prefix, array $allowed, int $maxSize): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return ['ok'=>false, 'error'=>'Upload error'];
    if ($file['size'] > $maxSize) return ['ok'=>false, 'error'=>'ไฟล์เกินขนาด'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) return ['ok'=>false, 'error'=>'นามสกุลไม่ได้รับอนุญาต'];
    $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . $prefix;
    if (!is_dir($targetDir)) mkdir($targetDir, 0775, true);
    $newName = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $targetDir . DIRECTORY_SEPARATOR . $newName)) return ['ok'=>false, 'error'=>'บันทึกไม่สำเร็จ'];
    return ['ok'=>true, 'path'=>'assets/uploads/' . $prefix . '/' . $newName];
}

require_once __DIR__ . '/../includes/header.php';
?>

<h5 class="mb-3"><i class="bi bi-sliders"></i> Site Settings</h5>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white"><h6 class="mb-0 fw-bold"><i class="bi bi-gear text-primary me-1"></i> การตั้งค่าทั่วไป</h6></div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="save_general">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Site Name *</label><input type="text" name="site_name" class="form-control" required value="<?= e(get_setting('site_name','MClass')) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Site Status</label><select name="site_status" class="form-select"><option value="on" <?= get_setting('site_status','on')==='on'?'selected':'' ?>>Online</option><option value="off" <?= get_setting('site_status','on')==='off'?'selected':'' ?>>Offline</option></select></div>
                        <div class="col-12"><label class="form-label">Site Description</label><input type="text" name="site_description" class="form-control" value="<?= e(get_setting('site_description','')) ?>" maxlength="255"></div>
                        <div class="col-md-4"><label class="form-label">Theme Color</label><input type="color" name="theme_color" class="form-control form-control-color" value="<?= e(get_setting('theme_color','#0d6efd')) ?>"></div>
                        <div class="col-md-4"><label class="form-label">Font Family</label><select name="font_family" class="form-select"><?php foreach (['Sarabun','IBM Plex Sans Thai','Noto Sans Thai','Kanit','Prompt'] as $f): ?><option value="<?= $f ?>" <?= get_setting('font_family','Sarabun')===$f?'selected':'' ?>><?= $f ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="form-label">Email Domain</label><input type="text" name="email_domain" class="form-control" value="<?= e(get_setting('email_domain','@crru.ac.th')) ?>"></div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-save"></i> บันทึก</button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white"><h6 class="mb-0 fw-bold"><i class="bi bi-shield-lock text-danger me-1"></i> ความปลอดภัย (Login)</h6></div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="save_security">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Max Attempts (Admin)</label><input type="number" name="login_max_attempts_admin" class="form-control" min="1" max="20" value="<?= e(get_setting('login_max_attempts_admin','5')) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Max Attempts (Personnel)</label><input type="number" name="login_max_attempts_personnel" class="form-control" min="1" max="20" value="<?= e(get_setting('login_max_attempts_personnel','5')) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Max Attempts (Student)</label><input type="number" name="login_max_attempts_student" class="form-control" min="1" max="20" value="<?= e(get_setting('login_max_attempts_student','5')) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Lockout Minutes</label><input type="number" name="login_lockout_minutes" class="form-control" min="1" max="120" value="<?= e(get_setting('login_lockout_minutes','15')) ?>"></div>
                    </div>
                    <button type="submit" class="btn btn-danger mt-3"><i class="bi bi-save"></i> บันทึกความปลอดภัย</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white"><h6 class="mb-0 fw-bold"><i class="bi bi-image text-primary me-1"></i> โลโก้ระบบ</h6></div>
            <div class="card-body">
                <?php $logo = get_setting('logo_path',''); ?>
                <div class="text-center mb-3 p-3 bg-light rounded">
                    <?php if (!empty($logo) && is_file(BASE_PATH . '/' . $logo)): ?>
                        <img src="<?= e(BASE_URL . '/' . $logo) ?>" alt="logo" class="img-fluid" style="max-height: 100px;">
                    <?php else: ?>
                        <div class="text-muted"><i class="bi bi-image fs-1"></i><br>ยังไม่มีโลโก้</div>
                    <?php endif; ?>
                </div>
                <form method="post" enctype="multipart/form-data" class="mb-2">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="upload_logo">
                    <input type="file" name="logo" class="form-control form-control-sm mb-2" accept="image/jpeg,image/png,image/svg+xml" required>
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-upload"></i> อัปโหลด (≤ 500KB)</button>
                </form>
                <?php if (!empty($logo)): ?>
                    <form method="post" onsubmit="return confirm('ลบโลโก้?')">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="remove_logo">
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-trash"></i> ลบโลโก้</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white"><h6 class="mb-0 fw-bold"><i class="bi bi-star text-warning me-1"></i> Favicon</h6></div>
            <div class="card-body">
                <?php $fav = get_setting('favicon_path',''); ?>
                <div class="text-center mb-3 p-3 bg-light rounded">
                    <?php if (!empty($fav) && is_file(BASE_PATH . '/' . $fav)): ?>
                        <img src="<?= e(BASE_URL . '/' . $fav) ?>" alt="favicon" style="max-height: 48px;">
                    <?php else: ?>
                        <div class="text-muted"><i class="bi bi-star fs-1"></i><br>ยังไม่มี favicon</div>
                    <?php endif; ?>
                </div>
                <form method="post" enctype="multipart/form-data" class="mb-2">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="upload_favicon">
                    <input type="file" name="favicon" class="form-control form-control-sm mb-2" accept="image/x-icon,image/png,image/svg+xml" required>
                    <button type="submit" class="btn btn-warning btn-sm w-100"><i class="bi bi-upload"></i> อัปโหลด (≤ 128KB)</button>
                </form>
                <?php if (!empty($fav)): ?>
                    <form method="post" onsubmit="return confirm('ลบ favicon?')">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="remove_favicon">
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-trash"></i> ลบ Favicon</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>