<?php
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!inst_check_csrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid CSRF token';
    } else {
        $email    = trim($_POST['admin_email'] ?? '');
        $password = $_POST['admin_password'] ?? '';
        $confirm  = $_POST['admin_confirm'] ?? '';
        $firstName = trim($_POST['admin_first_name'] ?? 'Administrator');
        $lastName  = trim($_POST['admin_last_name'] ?? 'MClass');
        $siteName  = trim($_POST['site_name'] ?? 'MClass');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email ไม่ถูกต้อง';
        if (strlen($password) < 8) $errors[] = 'Password ต้องมีอย่างน้อย 8 ตัวอักษร';
        if (!preg_match('/[a-zA-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password ต้องมีทั้งตัวอักษรและตัวเลข';
        }
        if ($password !== $confirm) $errors[] = 'Password ยืนยันไม่ตรงกัน';
        if ($siteName === '') $errors[] = 'กรุณากรอกชื่อเว็บไซต์';

        if (empty($errors)) {
            $_SESSION['inst_admin'] = [
                'email'      => $email,
                'password'   => $password,
                'first_name' => $firstName,
                'last_name'  => $lastName,
            ];
            $_SESSION['inst_site_name'] = $siteName;
            inst_mark_completed('3');
            inst_log("Admin config prepared: $email");
            header('Location: index.php?step=4');
            exit;
        }
    }
}
?>
<div class="installer-card-header">
    <h5 class="mb-0 fw-bold"><i class="bi bi-3-circle-fill text-primary me-1"></i> ขั้นที่ 3: บัญชี Admin</h5>
</div>
<div class="installer-card-body">
    <p class="text-muted mb-4">สร้างบัญชีผู้ดูแลระบบคนแรก และตั้งชื่อเว็บไซต์</p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $e): ?><div><i class="bi bi-x-circle me-1"></i><?= inst_h($e) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf" value="<?= inst_h(inst_csrf()) ?>">

        <h6 class="text-muted mb-3"><i class="bi bi-gear"></i> ข้อมูลเว็บไซต์</h6>
        <div class="mb-3">
            <label class="form-label fw-semibold">Site Name</label>
            <input type="text" name="site_name" class="form-control" required value="<?= inst_h($_POST['site_name'] ?? 'MClass') ?>">
            <div class="form-text">ชื่อระบบที่จะแสดงใน header ทุกหน้า</div>
        </div>

        <hr class="my-4">
        <h6 class="text-muted mb-3"><i class="bi bi-shield-lock"></i> บัญชีผู้ดูแลระบบ</h6>

        <div class="mb-3">
            <label class="form-label fw-semibold">Email *</label>
            <input type="email" name="admin_email" class="form-control" required value="<?= inst_h($_POST['admin_email'] ?? 'admin@mclass.local') ?>">
            <div class="form-text">ใช้สำหรับ login เข้าระบบหลังบ้าน</div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">ชื่อ</label>
                <input type="text" name="admin_first_name" class="form-control" value="<?= inst_h($_POST['admin_first_name'] ?? 'Administrator') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">นามสกุล</label>
                <input type="text" name="admin_last_name" class="form-control" value="<?= inst_h($_POST['admin_last_name'] ?? 'MClass') ?>">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Password *</label>
                <input type="password" name="admin_password" class="form-control" required minlength="8">
                <div class="form-text">≥ 8 ตัวอักษร, มีทั้งตัวอักษร + ตัวเลข</div>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">ยืนยัน Password *</label>
                <input type="password" name="admin_confirm" class="form-control" required minlength="8">
            </div>
        </div>

        <div class="alert alert-warning small">
            <i class="bi bi-exclamation-triangle"></i>
            <strong>จดจำ Password ให้ดี</strong> — ใช้เข้าสู่ระบบหลังติดตั้งเสร็จ
        </div>

        <div class="d-flex justify-content-between mt-4">
            <a href="?step=2" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> ย้อนกลับ</a>
            <button type="submit" class="btn btn-primary">ถัดไป: ติดตั้ง <i class="bi bi-arrow-right"></i></button>
        </div>
    </form>
</div>