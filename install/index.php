<?php
require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/_guard.php';

$step = $_GET['step'] ?? '1';
$allowed = ['1','2','3','4','5','locked','unlock'];
if (!in_array($step, $allowed, true)) $step = '1';

// ถ้าติดตั้งแล้ว และไม่อยู่ในหน้า locked/unlock → redirect
if (inst_is_installed() && !in_array($step, ['locked','unlock'], true)) {
    header('Location: index.php?step=locked');
    exit;
}

// ถ้ายังไม่ติดตั้ง แต่เข้า locked → กลับ step1
if (!inst_is_installed() && $step === 'locked') {
    header('Location: index.php?step=1');
    exit;
}

// Unlock action
if ($step === 'unlock' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!inst_check_csrf($_POST['csrf'] ?? null)) {
        $_SESSION['inst_flash_error'] = 'Invalid CSRF token';
        header('Location: index.php?step=locked');
        exit;
    }
    $word = trim($_POST['confirm_word'] ?? '');
    if ($word === 'UNLOCK MCLASS') {
        @unlink(__DIR__ . '/.locked');
        @unlink(inst_root() . '/config/config.php');
        $_SESSION['inst_completed'] = [];
        inst_log('Installer unlocked by user');
        header('Location: index.php?step=1');
        exit;
    }
    $_SESSION['inst_flash_error'] = 'คำยืนยันไม่ถูกต้อง ต้องพิมพ์ "UNLOCK MCLASS"';
    header('Location: index.php?step=locked');
    exit;
}

// State machine — ตรวจการเข้าถึง step
$stepNum = (int)$step;
if ($stepNum > 0 && !inst_step_accessible($step, $stepNum)) {
    $_SESSION['inst_flash_error'] = 'กรุณาทำขั้นตอนก่อนหน้าให้เสร็จก่อน';
    header('Location: index.php?step=1');
    exit;
}

// Route
$stepFiles = [
    '1' => 'step1_requirements.php',
    '2' => 'step2_database.php',
    '3' => 'step3_admin.php',
    '4' => 'step4_install.php',
    '5' => 'step5_finish.php',
    'locked' => 'locked.php',
];

$siteName = 'MClass Installer';
$stepLabels = [
    '1' => 'ตรวจสอบระบบ',
    '2' => 'ฐานข้อมูล',
    '3' => 'บัญชี Admin',
    '4' => 'ติดตั้ง',
    '5' => 'เสร็จสิ้น',
];
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= inst_h($siteName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sarabun', system-ui, sans-serif; background: linear-gradient(135deg, #e0e7ff 0%, #f5f7fa 100%); min-height: 100vh; padding: 40px 20px; }
        .installer-wrap { max-width: 800px; margin: 0 auto; }
        .installer-header { text-align: center; margin-bottom: 24px; }
        .installer-header h1 { font-weight: 700; color: #1e293b; font-size: 1.8rem; }
        .progress-steps { display: flex; justify-content: space-between; margin-bottom: 30px; position: relative; }
        .progress-steps::before { content: ''; position: absolute; top: 20px; left: 10%; right: 10%; height: 3px; background: #cbd5e1; z-index: 0; }
        .step-item { flex: 1; text-align: center; position: relative; z-index: 1; }
        .step-circle { width: 40px; height: 40px; border-radius: 50%; background: #fff; border: 3px solid #cbd5e1; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; color: #94a3b8; margin-bottom: 6px; }
        .step-item.active .step-circle { background: #0d6efd; border-color: #0d6efd; color: #fff; box-shadow: 0 0 0 4px rgba(13,110,253,0.2); }
        .step-item.done .step-circle { background: #198754; border-color: #198754; color: #fff; }
        .step-label { font-size: 0.8rem; color: #64748b; font-weight: 600; }
        .step-item.active .step-label { color: #0d6efd; }
        .step-item.done .step-label { color: #198754; }
        .installer-card { background: #fff; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.08); overflow: hidden; }
        .installer-card-header { padding: 20px 24px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        .installer-card-body { padding: 28px 24px; }
        .installer-footer { text-align: center; margin-top: 20px; color: #94a3b8; font-size: 0.85rem; }
    </style>
</head>
<body>
<div class="installer-wrap">
    <div class="installer-header">
        <h1><i class="bi bi-mortarboard-fill text-primary"></i> MClass Installer</h1>
        <p class="text-muted">ตัวช่วยติดตั้งระบบจัดการการศึกษา MClass</p>
    </div>

    <?php if ($stepNum >= 1 && $stepNum <= 5): ?>
    <div class="progress-steps">
        <?php foreach ($stepLabels as $num => $label):
            $cls = '';
            if ((int)$num < $stepNum) $cls = 'done';
            elseif ((int)$num === $stepNum) $cls = 'active';
        ?>
            <div class="step-item <?= $cls ?>">
                <div class="step-circle">
                    <?php if ($cls === 'done'): ?><i class="bi bi-check-lg"></i><?php else: ?><?= $num ?><?php endif; ?>
                </div>
                <div class="step-label"><?= inst_h($label) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($err = ($_SESSION['inst_flash_error'] ?? null)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= inst_h($err) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['inst_flash_error']); ?>
    <?php endif; ?>

    <?php if ($ok = ($_SESSION['inst_flash_success'] ?? null)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= inst_h($ok) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['inst_flash_success']); ?>
    <?php endif; ?>

    <div class="installer-card">
        <?php
        $stepFile = $stepFiles[$step] ?? $stepFiles['1'];
        $stepPath = __DIR__ . '/' . $stepFile;
        if (is_file($stepPath)) {
            require $stepPath;
        } else {
            echo '<div class="installer-card-body"><div class="alert alert-warning mb-0">ไม่พบไฟล์ ' . inst_h($stepFile) . '</div></div>';
        }
        ?>
    </div>

    <div class="installer-footer">
        &copy; <?= date('Y') ?> MClass v1.0.0 — Installer
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>