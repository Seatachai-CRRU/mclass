<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$personnel = current_personnel();
if (!$personnel) redirect('/login/personnel.php');

require_once __DIR__ . '/../includes/academic_events_helper.php';
$pageTitle = 'Dashboard';

require_once __DIR__ . '/../includes/personnel_header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small mb-1">ประเภทบุคลากร</div>
                        <div class="fs-5 fw-bold text-success"><?= $personnel['personnel_type'] === 'teacher' ? 'อาจารย์' : 'เจ้าหน้าที่' ?></div>
                    </div>
                    <i class="bi bi-person-badge fs-1 text-success opacity-25"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small mb-1">ตำแหน่ง</div>
                        <div class="fs-6 fw-bold"><?= e($personnel['position'] ?: '-') ?></div>
                    </div>
                    <i class="bi bi-briefcase fs-1 text-primary opacity-25"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small mb-1">รหัสประจำตัว</div>
                        <div class="fs-6 fw-bold"><?= e($personnel['personnel_code']) ?></div>
                    </div>
                    <i class="bi bi-hash fs-1 text-warning opacity-25"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small mb-1">Login ล่าสุด</div>
                        <div class="fs-6 fw-bold"><?= e(date('d/m/Y H:i', $_SESSION['login_at'] ?? time())) ?></div>
                    </div>
                    <i class="bi bi-clock-history fs-1 text-info opacity-25"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="mb-0 fw-bold">ยินดีต้อนรับ, <?= e($personnel['first_name'] . ' ' . $personnel['last_name']) ?>!</h5>
                <small class="text-muted">เข้าสู่ระบบ MClass Personnel Portal</small>
            </div>
            <span class="badge bg-success"><?= e($personnel['email']) ?></span>
        </div>
        <p class="text-muted mb-0">
            <i class="bi bi-info-circle me-1"></i>
            คุณสามารถเข้าถึงฟีเจอร์หลักได้จาก Sidebar ด้านซ้าย — ฟีเจอร์เพิ่มเติม (จัดการเอกสาร, ตรวจผลงานนักศึกษา, ฯลฯ) จะเปิดให้ใช้งานเมื่อ Admin เปิดโมดูลที่เกี่ยวข้อง
        </p>
    </div>
</div>

<?php render_academic_timeline_widget('personnel'); ?>

<?php require_once __DIR__ . '/../includes/personnel_footer.php'; ?>