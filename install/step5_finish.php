<?php
if (!inst_step_completed('4')) {
    header('Location: index.php?step=4');
    exit;
}
$adminEmail = $_SESSION['inst_admin']['email'] ?? 'admin@mclass.local';
?>
<div class="installer-card-header">
    <h5 class="mb-0 fw-bold text-success"><i class="bi bi-5-circle-fill me-1"></i> ขั้นที่ 5: เสร็จสิ้น</h5>
</div>
<div class="installer-card-body text-center">
    <div style="font-size: 5rem;">🎉</div>
    <h4 class="fw-bold text-success mt-3">ติดตั้งสำเร็จ!</h4>
    <p class="text-muted">MClass พร้อมใช้งานแล้ว</p>

    <div class="alert alert-info text-start mt-4">
        <h6 class="fw-bold"><i class="bi bi-key-fill"></i> ข้อมูลเข้าสู่ระบบ</h6>
        <table class="table table-sm mb-0">
            <tr><th style="width: 40%">URL</th><td><a href="../index.php"><?= inst_h(BASE_URL ?? '/mclass') ?>/index.php</a></td></tr>
            <tr><th>Admin URL</th><td><a href="../admin/login.php">/admin/login.php</a></td></tr>
            <tr><th>Email</th><td><code><?= inst_h($adminEmail) ?></code></td></tr>
            <tr><th>Password</th><td><em>(ตามที่คุณตั้งไว้ในขั้นที่ 3)</em></td></tr>
        </table>
    </div>

    <div class="alert alert-warning text-start">
        <h6 class="fw-bold"><i class="bi bi-shield-exclamation"></i> ความปลอดภัย</h6>
        <p class="mb-2">แนะนำให้ <strong>ลบโฟลเดอร์ install/</strong> ทิ้งเพื่อความปลอดภัย — ผู้ไม่หวังดีจะไม่สามารถเข้าถึงตัวติดตั้งได้</p>
        <p class="mb-0 small">หรือปล่อยไว้ — ระบบมี lock file ที่ป้องกันการติดตั้งซ้ำอยู่แล้ว</p>
    </div>

    <div class="d-grid gap-2 mt-4">
        <a href="../index.php" class="btn btn-success btn-lg">
            <i class="bi bi-box-arrow-in-right"></i> เปิดระบบ MClass
        </a>
        <a href="../admin/login.php" class="btn btn-outline-primary">
            <i class="bi bi-shield-lock"></i> ไปหน้า Admin Login
        </a>
    </div>

    <div class="mt-4 p-3 bg-light rounded">
        <small class="text-muted">
            <i class="bi bi-info-circle"></i>
            ข้อมูล Config ถูกเก็บใน <code>config/config.php</code><br>
            ไฟล์อื่นๆ: <code>install/install.log</code>, <code>install/.locked</code>
        </small>
    </div>
</div>