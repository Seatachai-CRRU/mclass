<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$student = current_student();
if (!$student) redirect('/login/student.php');

require_once __DIR__ . '/../includes/academic_events_helper.php';
$pageTitle = 'Dashboard';

// ดึงข้อมูลเพิ่มเติม
$facultyName = null;
$programName = null;
$branchName  = null;
try {
    $stmt = db()->prepare("
        SELECT f.faculty_name, p.program_name, b.branch_name
        FROM core_students s
        LEFT JOIN core_faculties f ON s.faculty_id = f.id
        LEFT JOIN core_programs  p ON s.program_id = p.id
        LEFT JOIN core_branches  b ON s.branch_id  = b.id
        WHERE s.id = ?
    ");
    $stmt->execute([$student['id']]);
    $row = $stmt->fetch();
    if ($row) {
        $facultyName = $row['faculty_name'];
        $programName = $row['program_name'];
        $branchName  = $row['branch_name'];
    }
} catch (Throwable $e) {}

$studyTypeLabel = ($student['study_type'] ?? 'weekday') === 'weekend' ? 'เสาร์–อาทิตย์' : 'จันทร์–ศุกร์';
$studyTypeBadge = ($student['study_type'] ?? 'weekday') === 'weekend' ? 'warning' : 'info';

require_once __DIR__ . '/../includes/student_header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">รหัสนักศึกษา</div>
                <div class="fs-5 fw-bold text-primary"><?= e($student['student_code']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">หลักสูตร</div>
                <div class="fs-6 fw-bold"><?= e($programName ?: '-') ?></div>
                <div class="text-muted small"><?= e($branchName ?: '') ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">ภาคการเรียน</div>
                <span class="badge bg-<?= $studyTypeBadge ?> fs-6"><?= e($studyTypeLabel) ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Login ล่าสุด</div>
                <div class="fs-6 fw-bold"><?= e(date('d/m/Y H:i', $_SESSION['login_at'] ?? time())) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="mb-0 fw-bold">ยินดีต้อนรับ, <?= e($student['first_name'] . ' ' . $student['last_name']) ?>!</h5>
                <small class="text-muted">
                    <?php if ($facultyName): ?><?= e($facultyName) ?><?php endif; ?>
                    <?php if ($programName): ?> · <?= e($programName) ?><?php endif; ?>
                </small>
            </div>
            <span class="badge bg-primary"><?= e($student['email']) ?></span>
        </div>
        <p class="text-muted mb-0">
            <i class="bi bi-info-circle me-1"></i>
            คุณสามารถเข้าถึงฟีเจอร์หลักได้จาก Sidebar ด้านซ้าย — ฟีเจอร์เพิ่มเติม (แฟ้มสะสมงาน, รายวิชา, ฯลฯ) จะเปิดให้ใช้งานเมื่อ Admin เปิดโมดูลที่เกี่ยวข้อง
        </p>
    </div>
</div>

<?php render_academic_timeline_widget('student'); ?>

<?php require_once __DIR__ . '/../includes/student_footer.php'; ?>