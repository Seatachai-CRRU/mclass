<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (current_admin())     redirect('/admin/dashboard.php');
if (current_student())   redirect('/student/dashboard.php');
if (current_personnel()) redirect('/personnel/dashboard.php');

$hideLayout = true;
$pageTitle  = 'เข้าสู่ระบบ';
require_once __DIR__ . '/includes/header.php';
?>
<div class="mc-login-card text-center" style="max-width:500px;">
    <h1 class="mb-4"><i class="bi bi-mortarboard-fill text-primary"></i> <?= e(get_setting('site_name', APP_NAME)) ?></h1>
    <p class="text-muted mb-4">กรุณาเลือกประเภทผู้ใช้งานเพื่อเข้าสู่ระบบ</p>
    <div class="d-grid gap-3">
        <a href="<?= e(BASE_URL) ?>/login/student.php" class="btn btn-outline-primary btn-lg text-start py-3 px-4">
            <i class="bi bi-person-badge fs-4 me-3"></i>
            <strong>นักศึกษา</strong>
            <div class="small text-muted fw-normal ms-5" style="font-size:.8rem">สำหรับนักศึกษาเข้าเรียน/ดูเกรด</div>
        </a>
        <a href="<?= e(BASE_URL) ?>/login/personnel.php" class="btn btn-outline-success btn-lg text-start py-3 px-4">
            <i class="bi bi-person-workspace fs-4 me-3"></i>
            <strong>อาจารย์ / เจ้าหน้าที่</strong>
            <div class="small text-muted fw-normal ms-5" style="font-size:.8rem">สำหรับบุคลากรสายวิชาการและสายสนับสนุน</div>
        </a>
        <a href="<?= e(BASE_URL) ?>/admin/login.php" class="btn btn-outline-dark btn-lg text-start py-3 px-4">
            <i class="bi bi-shield-lock-fill fs-4 me-3"></i>
            <strong>ผู้ดูแลระบบ (Admin)</strong>
            <div class="small text-muted fw-normal ms-5" style="font-size:.8rem">สำหรับผู้จัดการระบบหลังบ้าน</div>
        </a>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>