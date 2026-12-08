<?php
// ============================================================
// MClass - Admin: Manage Students
// ============================================================
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
$currentAdmin = require_admin();

$pageTitle = 'จัดการนักศึกษา';

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    export_students_csv();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash('error', 'Invalid CSRF token.');
        redirect('/admin/students.php');
    }
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        db()->prepare('UPDATE core_students SET deleted_at = NOW() WHERE id = ?')->execute([$id]);
        flash('success', 'ย้ายนักศึกษาลงถังขยะเรียบร้อยแล้ว');
        redirect('/admin/students.php');
    }

    if ($action === 'restore') {
        db()->prepare('UPDATE core_students SET deleted_at = NULL WHERE id = ?')->execute([$id]);
        flash('success', 'กู้คืนนักศึกษาเรียบร้อยแล้ว');
        redirect('/admin/students.php?tab=trash');
    }

    if ($action === 'toggle_active') {
        $stmt = db()->prepare('SELECT is_active FROM core_students WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $newStatus = $row['is_active'] ? 0 : 1;
            db()->prepare('UPDATE core_students SET is_active = ? WHERE id = ?')->execute([$newStatus, $id]);
            flash('success', 'อัปเดตสถานะเรียบร้อยแล้ว');
        }
        redirect('/admin/students.php');
    }

    if ($action === 'reset_password') {
        $code = $_POST['student_code'] ?? '';
        $defaults = generate_student_defaults($code);
        db()->prepare('UPDATE core_students SET password_hash = ?, password_hint = ? WHERE id = ?')
            ->execute([$defaults['password_hash'], $defaults['password_hint'], $id]);
        flash('success', 'รีเซ็ตรหัสผ่านเป็นรหัสนักศึกษาเรียบร้อยแล้ว');
        redirect('/admin/students.php');
    }

    if ($action === 'hard_delete') {
        if (student_has_history($id)) {
            flash('error', 'ไม่สามารถลบถาวรได้ เนื่องจากมีประวัติการใช้งาน');
        } else {
            try {
                db()->prepare('DELETE FROM core_students WHERE id = ?')->execute([$id]);
                flash('success', 'ลบข้อมูลนักศึกษาถาวรเรียบร้อยแล้ว');
            } catch (PDOException $e) {
                flash('error', 'ไม่สามารถลบได้เนื่องจากข้อมูลถูกอ้างอิงอยู่');
            }
        }
        redirect('/admin/students.php?tab=trash');
    }

    if ($action === 'save_edit') {
        $editId    = (int)($_POST['edit_id'] ?? 0);
        $prefixId  = !empty($_POST['prefix_id']) ? (int)$_POST['prefix_id'] : null;
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        if ($phone === '') $phone = '0123456789';
        $facultyId = (int)($_POST['faculty_id'] ?? 0);
        $programId = (int)($_POST['program_id'] ?? 0);
        $branchId  = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;
        $studyType = normalize_study_type($_POST['study_type'] ?? 'weekday');

        if ($firstName === '' || $facultyId <= 0 || $programId <= 0) {
            flash('error', 'กรุณากรอกข้อมูลให้ครบ (ชื่อ, คณะ, โปรแกรม)');
            redirect('/admin/students.php');
        }
        if (!preg_match('/^[0-9]+$/', $phone)) {
            flash('error', 'เบอร์โทรต้องเป็นตัวเลขเท่านั้น');
            redirect('/admin/students.php');
        }

        try {
            db()->prepare('UPDATE core_students SET prefix_id=?, first_name=?, last_name=?, phone=?, faculty_id=?, program_id=?, branch_id=?, study_type=? WHERE id=?')
                ->execute([$prefixId, $firstName, $lastName, $phone, $facultyId, $programId, $branchId, $studyType, $editId]);
            flash('success', 'แก้ไขข้อมูลนักศึกษาเรียบร้อยแล้ว');
        } catch (PDOException $e) {
            flash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
        redirect('/admin/students.php');
    }

    if ($action === 'save_single') {
        $code      = trim($_POST['student_code'] ?? '');
        $prefixId  = !empty($_POST['prefix_id']) ? (int)$_POST['prefix_id'] : null;
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        if ($phone === '') $phone = '0123456789';
        $facultyId = (int)($_POST['faculty_id'] ?? 0);
        $programId = (int)($_POST['program_id'] ?? 0);
        $branchId  = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;
        $studyType = normalize_study_type($_POST['study_type'] ?? 'weekday');

        if ($code === '' || $firstName === '' || $facultyId <= 0 || $programId <= 0) {
            flash('error', 'กรุณากรอกข้อมูลให้ครบ');
            redirect('/admin/students.php?tab=add');
        }
        if (!preg_match('/^[0-9]+$/', $code)) {
            flash('error', 'รหัสนักศึกษาต้องเป็นตัวเลขเท่านั้น');
            redirect('/admin/students.php?tab=add');
        }
        if (!preg_match('/^[0-9]+$/', $phone)) {
            flash('error', 'เบอร์โทรต้องเป็นตัวเลขเท่านั้น');
            redirect('/admin/students.php?tab=add');
        }

        $defaults = generate_student_defaults($code);
        try {
            db()->prepare('INSERT INTO core_students (student_code, prefix_id, first_name, last_name, email, phone, password_hash, password_hint, faculty_id, program_id, branch_id, study_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$code, $prefixId, $firstName, $lastName, $defaults['email'], $phone, $defaults['password_hash'], $defaults['password_hint'], $facultyId, $programId, $branchId, $studyType]);
            flash('success', 'เพิ่มนักศึกษาเรียบร้อยแล้ว (Password เริ่มต้น = รหัสนักศึกษา)');
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) flash('error', 'รหัสนักศึกษาหรืออีเมลนี้มีอยู่แล้ว');
            else flash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
        redirect('/admin/students.php');
    }
}

$prefixes  = db()->query('SELECT * FROM core_prefixes WHERE is_active=1 ORDER BY sort_order')->fetchAll();
$faculties = db()->query('SELECT * FROM core_faculties ORDER BY faculty_name')->fetchAll();
$programs  = db()->query('SELECT p.*, f.faculty_name FROM core_programs p JOIN core_faculties f ON p.faculty_id=f.id ORDER BY p.program_name')->fetchAll();
$branches  = db()->query('SELECT b.*, p.program_name FROM core_branches b JOIN core_programs p ON b.program_id=p.id ORDER BY b.branch_name')->fetchAll();

$activeTab   = $_GET['tab'] ?? 'list';
$search      = trim($_GET['q'] ?? '');
$filterFac   = (int)($_GET['faculty_id'] ?? 0);
$filterPrg   = (int)($_GET['program_id'] ?? 0);
$filterBrn   = (int)($_GET['branch_id'] ?? 0);
$filterStudy = in_array($_GET['study_type'] ?? '', ['weekday','weekend'], true) ? $_GET['study_type'] : '';

$allowedSorts = [
    'student_code' => 's.student_code',
    'name'         => 's.first_name',
    'faculty'      => 'f.faculty_name',
    'program'      => 'pr.program_name',
    'branch'       => 'b.branch_name',
    'study_type'   => 's.study_type',
    'email'        => 's.email',
    'is_active'    => 's.is_active',
];
$sort = $_GET['sort'] ?? 'student_code';
if (!array_key_exists($sort, $allowedSorts)) $sort = 'student_code';
$sortCol = $allowedSorts[$sort];
$dir = strtoupper($_GET['dir'] ?? 'ASC');
if (!in_array($dir, ['ASC','DESC'])) $dir = 'ASC';

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$students = [];
$totalRows = 0;
$totalPages = 1;

if ($activeTab === 'trash') {
    $sql = 'SELECT s.*, p.prefix_name, f.faculty_name, pr.program_name, b.branch_name
            FROM core_students s
            LEFT JOIN core_prefixes  p  ON s.prefix_id  = p.id
            LEFT JOIN core_faculties f  ON s.faculty_id = f.id
            LEFT JOIN core_programs  pr ON s.program_id = pr.id
            LEFT JOIN core_branches  b  ON s.branch_id  = b.id
            WHERE s.deleted_at IS NOT NULL
            ORDER BY s.deleted_at DESC';
    $students = db()->query($sql)->fetchAll();
    $totalRows = count($students);
} elseif ($activeTab === 'list') {
    $whereSql = ' WHERE s.deleted_at IS NULL ';
    $params = [];
    if ($search !== '') {
        $whereSql .= ' AND (s.student_code LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ?) ';
        $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
    }
    if ($filterFac > 0) { $whereSql .= ' AND s.faculty_id = ? '; $params[] = $filterFac; }
    if ($filterPrg > 0) { $whereSql .= ' AND s.program_id = ? '; $params[] = $filterPrg; }
    if ($filterBrn > 0) { $whereSql .= ' AND s.branch_id = ? ';  $params[] = $filterBrn; }
    if ($filterStudy !== '') { $whereSql .= ' AND s.study_type = ? '; $params[] = $filterStudy; }

    $cntStmt = db()->prepare('SELECT COUNT(*) FROM core_students s ' . $whereSql);
    $cntStmt->execute($params);
    $totalRows = (int)$cntStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $limit));

    $orderSql = ($sort === 'student_code')
        ? " ORDER BY s.student_code $dir "
        : " ORDER BY $sortCol $dir, s.student_code ASC ";

    $sql = 'SELECT s.*, p.prefix_name, f.faculty_name, pr.program_name, b.branch_name
            FROM core_students s
            LEFT JOIN core_prefixes  p  ON s.prefix_id  = p.id
            LEFT JOIN core_faculties f  ON s.faculty_id = f.id
            LEFT JOIN core_programs  pr ON s.program_id = pr.id
            LEFT JOIN core_branches  b  ON s.branch_id  = b.id '
            . $whereSql . $orderSql . " LIMIT $limit OFFSET $offset";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll();
}

function buildSortUrl($col, $curSort, $curDir, $filters = []) {
    $newDir = ($col === $curSort && $curDir === 'ASC') ? 'DESC' : 'ASC';
    $params = ['tab' => 'list', 'sort' => $col, 'dir' => $newDir];
    foreach ($filters as $k => $v) {
        if ($v !== '' && $v !== 0 && $v !== null) $params[$k] = $v;
    }
    return '?' . http_build_query($params);
}

$activeFilters = ['q' => $search, 'faculty_id' => $filterFac, 'program_id' => $filterPrg, 'branch_id' => $filterBrn, 'study_type' => $filterStudy];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="bi bi-mortarboard"></i> จัดการนักศึกษา</h5>
    <?php if ($activeTab === 'list'): ?>
        <a href="?export=csv" class="btn btn-sm btn-success"><i class="bi bi-download"></i> Export CSV</a>
    <?php endif; ?>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link <?= $activeTab === 'list' ? 'active' : '' ?>" href="?tab=list">รายชื่อ</a></li>
    <li class="nav-item"><a class="nav-link <?= $activeTab === 'add' ? 'active' : '' ?>" href="?tab=add">เพิ่มทีละคน</a></li>
    <li class="nav-item"><a class="nav-link <?= $activeTab === 'trash' ? 'active' : '' ?>" href="?tab=trash"><i class="bi bi-trash3"></i> ถังขยะ</a></li>
</ul>

<?php if ($activeTab === 'list' || $activeTab === 'trash'): ?>
<div class="card shadow-sm mb-3"><div class="card-body py-3">
    <form method="get" class="row g-2 align-items-end">
        <input type="hidden" name="tab" value="list">
        <div class="col-md-3"><label class="small text-muted mb-1">ค้นหา</label><input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="รหัส/ชื่อ..."></div>
        <div class="col-md-3"><label class="small text-muted mb-1">คณะ</label><select name="faculty_id" id="flt_faculty" class="form-select form-select-sm"><option value="">ทั้งหมด</option><?php foreach ($faculties as $f): ?><option value="<?= $f['id'] ?>" <?= $filterFac == $f['id'] ? 'selected' : '' ?>><?= e($f['faculty_name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="small text-muted mb-1">โปรแกรม</label><select name="program_id" id="flt_program" class="form-select form-select-sm"><option value="">ทั้งหมด</option></select></div>
        <div class="col-md-2"><label class="small text-muted mb-1">ภาค</label><select name="study_type" class="form-select form-select-sm"><option value="">ทั้งหมด</option><option value="weekday" <?= $filterStudy === 'weekday' ? 'selected' : '' ?>>จ-ศ</option><option value="weekend" <?= $filterStudy === 'weekend' ? 'selected' : '' ?>>ส-อา</option></select></div>
        <div class="col-md-2 d-flex gap-1"><button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-search"></i> ค้นหา</button><a href="?tab=list" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div>
    </form>
</div></div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th><a href="<?= e(buildSortUrl('student_code', $sort, $dir, $activeFilters)) ?>" class="text-decoration-none text-dark">รหัส <?= $sort === 'student_code' ? ($dir === 'ASC' ? '↑' : '↓') : '⇅' ?></a></th>
                        <th><a href="<?= e(buildSortUrl('name', $sort, $dir, $activeFilters)) ?>" class="text-decoration-none text-dark">ชื่อ-สกุล <?= $sort === 'name' ? ($dir === 'ASC' ? '↑' : '↓') : '⇅' ?></a></th>
                        <th>คณะ / โปรแกรม</th>
                        <th class="text-center"><a href="<?= e(buildSortUrl('study_type', $sort, $dir, $activeFilters)) ?>" class="text-decoration-none text-dark">ภาค <?= $sort === 'study_type' ? ($dir === 'ASC' ? '↑' : '↓') : '⇅' ?></a></th>
                        <th>Email / เบอร์</th>
                        <th class="text-center">สถานะ</th>
                        <th class="text-end">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?><tr><td colspan="7" class="text-center text-muted py-4">ไม่พบข้อมูล</td></tr><?php endif; ?>
                    <?php foreach ($students as $s): ?>
                        <?php $s['phone_formatted'] = format_thai_phone($s['phone']); ?>
                        <tr class="<?= $s['is_active'] ? '' : 'text-muted bg-light' ?>">
                            <td><strong><?= e($s['student_code']) ?></strong></td>
                            <td><?= e(($s['prefix_name'] ?? '') . $s['first_name'] . ' ' . $s['last_name']) ?></td>
                            <td><small><?= e($s['faculty_name']) ?><br><?= e($s['program_name']) ?><?= !empty($s['branch_name']) ? '<br>' . e($s['branch_name']) : '' ?></small></td>
                            <td class="text-center"><?= format_study_type_badge($s['study_type']) ?></td>
                            <td><small><?= e($s['email']) ?><br><?= e($s['phone_formatted']) ?></small></td>
                            <td class="text-center">
                                <?php if ($s['deleted_at']): ?><span class="badge bg-danger">ถูกลบ</span>
                                <?php elseif ($s['is_active']): ?><span class="badge bg-success">ปกติ</span>
                                <?php else: ?><span class="badge bg-warning text-dark">ระงับ</span><?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($s['deleted_at']): ?>
                                    <form method="post" class="d-inline"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn btn-sm btn-success">กู้คืน</button></form>
                                    <form method="post" class="d-inline" onsubmit="return confirm('ลบถาวร?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="hard_delete"><input type="hidden" name="id" value="<?= $s['id'] ?>"><?php $hh = student_has_history($s['id']); ?><button class="btn btn-sm btn-danger" <?= $hh ? 'disabled' : '' ?>><i class="bi bi-trash"></i></button></form>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-primary" onclick='openEditModal(<?= htmlspecialchars(json_encode($s), ENT_QUOTES) ?>)'><i class="bi bi-pencil"></i></button>
                                    <form method="post" class="d-inline" onsubmit="return confirm('เปลี่ยนสถานะ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_active"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn btn-sm btn-outline-<?= $s['is_active'] ? 'warning' : 'success' ?>"><i class="bi bi-<?= $s['is_active'] ? 'pause' : 'play' ?>"></i></button></form>
                                    <form method="post" class="d-inline" onsubmit="return confirm('รีเซ็ตรหัสผ่าน?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="id" value="<?= $s['id'] ?>"><input type="hidden" name="student_code" value="<?= e($s['student_code']) ?>"><button class="btn btn-sm btn-outline-warning"><i class="bi bi-arrow-counterclockwise"></i></button></form>
                                    <form method="post" class="d-inline" onsubmit="return confirm('ย้ายลงถังขยะ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($activeTab === 'list' && $totalPages > 1): ?>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
        <small class="text-muted">แสดง <?= count($students) ?> จาก <?= $totalRows ?> (หน้า <?= $page ?>/<?= $totalPages ?>)</small>
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">ก่อนหน้า</a></li>
            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a></li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">ถัดไป</a></li>
        </ul>
    </div>
    <?php endif; ?>
</div>

<?php elseif ($activeTab === 'add'): ?>
<div class="card shadow-sm"><div class="card-body">
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_single">
        <div class="row g-3">
            <div class="col-md-3"><label>รหัสนักศึกษา *</label><input type="text" name="student_code" class="form-control" required pattern="[0-9]+" inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')"></div>
            <div class="col-md-2"><label>คำนำหน้า</label><select name="prefix_id" class="form-select"><option value="">-</option><?php foreach ($prefixes as $p) echo "<option value='{$p['id']}'>{$p['prefix_name']}</option>"; ?></select></div>
            <div class="col-md-3"><label>ชื่อ *</label><input type="text" name="first_name" class="form-control" required></div>
            <div class="col-md-4"><label>นามสกุล *</label><input type="text" name="last_name" class="form-control" required></div>
            <div class="col-md-4"><label>เบอร์โทร</label><input type="tel" name="phone" class="form-control" pattern="[0-9]{9,20}" oninput="this.value=this.value.replace(/[^0-9]/g,'')"></div>
            <div class="col-md-4"><label>ภาคการเรียน *</label><select name="study_type" class="form-select" required><option value="weekday">จันทร์–ศุกร์</option><option value="weekend">เสาร์–อาทิตย์</option></select></div>
            <div class="col-md-4"><label>คณะ *</label><select name="faculty_id" id="add_faculty" class="form-select" required onchange="loadPrograms('add')"><option value="">เลือกคณะ</option><?php foreach ($faculties as $f) echo "<option value='{$f['id']}'>{$f['faculty_name']}</option>"; ?></select></div>
            <div class="col-md-6"><label>โปรแกรม *</label><select name="program_id" id="add_program" class="form-select" required disabled><option value="">เลือกคณะก่อน</option></select></div>
            <div class="col-md-6"><label>แขนง</label><select name="branch_id" id="add_branch" class="form-select" disabled><option value="">เลือกโปรแกรมก่อน</option></select></div>
        </div>
        <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-save"></i> บันทึก (Password เริ่มต้น = รหัส)</button>
    </form>
</div></div>
<?php endif; ?>

<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" class="modal-content">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_edit">
            <input type="hidden" name="edit_id" id="ed_id" value="0">
            <div class="modal-header"><h5 class="modal-title">แก้ไขข้อมูลนักศึกษา</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4"><label>รหัส (แก้ไม่ได้)</label><input type="text" id="ed_code" class="form-control" disabled></div>
                    <div class="col-md-3"><label>คำนำหน้า</label><select name="prefix_id" id="ed_prefix" class="form-select"><option value="">-</option><?php foreach ($prefixes as $p) echo "<option value='{$p['id']}'>{$p['prefix_name']}</option>"; ?></select></div>
                    <div class="col-md-5"><label>ชื่อ *</label><input type="text" name="first_name" id="ed_first_name" class="form-control" required></div>
                    <div class="col-md-6"><label>นามสกุล *</label><input type="text" name="last_name" id="ed_last_name" class="form-control" required></div>
                    <div class="col-md-6"><label>เบอร์โทร</label><input type="tel" name="phone" id="ed_phone" class="form-control" pattern="[0-9]{9,20}" oninput="this.value=this.value.replace(/[^0-9]/g,'')"></div>
                    <div class="col-md-4"><label>ภาคการเรียน</label><select name="study_type" id="ed_study_type" class="form-select"><option value="weekday">จ-ศ</option><option value="weekend">ส-อา</option></select></div>
                    <div class="col-md-4"><label>คณะ *</label><select name="faculty_id" id="ed_faculty" class="form-select" required onchange="loadPrograms('ed')"><option value="">เลือกคณะ</option><?php foreach ($faculties as $f) echo "<option value='{$f['id']}'>{$f['faculty_name']}</option>"; ?></select></div>
                    <div class="col-md-4"><label>โปรแกรม *</label><select name="program_id" id="ed_program" class="form-select" required onchange="loadBranches('ed')"><option value="">เลือกคณะก่อน</option></select></div>
                    <div class="col-md-6"><label>แขนง</label><select name="branch_id" id="ed_branch" class="form-select"><option value="">ไม่มีแขนง</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button><button type="submit" class="btn btn-primary">บันทึก</button></div>
        </form>
    </div>
</div>

<script>
const PROGRAMS_DATA = <?= json_encode($programs) ?>;
const BRANCHES_DATA = <?= json_encode($branches) ?>;

function loadPrograms(prefix, facultyId) {
    const facSel = document.getElementById(prefix + '_faculty');
    const facId = facultyId || (facSel ? facSel.value : 0);
    const progSel = document.getElementById(prefix + '_program');
    if (!progSel) return;
    progSel.innerHTML = '<option value="">เลือกโปรแกรม</option>';
    PROGRAMS_DATA.filter(p => p.faculty_id == facId).forEach(p => {
        progSel.innerHTML += `<option value="${p.id}">${p.program_name}</option>`;
    });
    progSel.disabled = false;
    const brnSel = document.getElementById(prefix + '_branch');
    if (brnSel) { brnSel.innerHTML = '<option value="">เลือกโปรแกรมก่อน</option>'; brnSel.disabled = true; }
}

function loadBranches(prefix, programId, selected) {
    const progSel = document.getElementById(prefix + '_program');
    const progId = programId || (progSel ? progSel.value : 0);
    const brnSel = document.getElementById(prefix + '_branch');
    if (!brnSel) return;
    brnSel.innerHTML = '<option value="">ไม่มีแขนง</option>';
    BRANCHES_DATA.filter(b => b.program_id == progId).forEach(b => {
        const sel = (selected && b.id == selected) ? 'selected' : '';
        brnSel.innerHTML += `<option value="${b.id}" ${sel}>${b.branch_name}</option>`;
    });
    brnSel.disabled = false;
}

document.getElementById('add_program')?.addEventListener('change', () => loadBranches('add'));
document.getElementById('ed_program')?.addEventListener('change', () => loadBranches('ed'));

function openEditModal(data) {
    document.getElementById('ed_id').value = data.id;
    document.getElementById('ed_code').value = data.student_code;
    document.getElementById('ed_prefix').value = data.prefix_id || '';
    document.getElementById('ed_first_name').value = data.first_name;
    document.getElementById('ed_last_name').value = data.last_name;
    document.getElementById('ed_phone').value = data.phone || '';
    document.getElementById('ed_study_type').value = data.study_type || 'weekday';
    document.getElementById('ed_faculty').value = data.faculty_id || '';
    loadPrograms('ed', data.faculty_id);
    setTimeout(() => loadBranches('ed', data.program_id, data.branch_id), 50);
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>