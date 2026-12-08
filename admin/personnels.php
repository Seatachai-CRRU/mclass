<?php
// ============================================================
// MClass - Admin: Manage Personnels
// ============================================================
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
$currentAdmin = require_admin();

$pageTitle = 'จัดการบุคลากร';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error', 'Invalid CSRF'); redirect('/admin/personnels.php'); }
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        db()->prepare('UPDATE core_personnels SET deleted_at=NOW() WHERE id=?')->execute([$id]);
        flash('success', 'ย้ายบุคลากรลงถังขยะแล้ว');
        redirect('/admin/personnels.php');
    }
    if ($action === 'restore') {
        db()->prepare('UPDATE core_personnels SET deleted_at=NULL WHERE id=?')->execute([$id]);
        flash('success', 'กู้คืนบุคลากรแล้ว');
        redirect('/admin/personnels.php?tab=trash');
    }
    if ($action === 'toggle_active') {
        $r = db()->prepare('SELECT is_active FROM core_personnels WHERE id=?');
        $r->execute([$id]);
        $row = $r->fetch();
        if ($row) {
            db()->prepare('UPDATE core_personnels SET is_active=? WHERE id=?')->execute([$row['is_active']?0:1, $id]);
            flash('success', 'อัปเดตสถานะแล้ว');
        }
        redirect('/admin/personnels.php');
    }
    if ($action === 'reset_password') {
        $phone = $_POST['phone'] ?? '0123456789';
        $hash  = password_hash($phone, PASSWORD_BCRYPT);
        $hint  = substr($phone, 0, 2) . str_repeat('*', 8);
        db()->prepare('UPDATE core_personnels SET password_hash=?, password_hint=? WHERE id=?')->execute([$hash, $hint, $id]);
        flash('success', 'รีเซ็ตรหัสผ่านเป็นเบอร์โทรแล้ว');
        redirect('/admin/personnels.php');
    }
    if ($action === 'hard_delete') {
        try {
            db()->prepare('DELETE FROM core_personnels WHERE id=?')->execute([$id]);
            flash('success', 'ลบถาวรแล้ว');
        } catch (PDOException $e) {
            flash('error', 'ลบไม่ได้ (ถูกอ้างอิง)');
        }
        redirect('/admin/personnels.php?tab=trash');
    }
    if ($action === 'save_single') {
        $type = ($_POST['personnel_type'] ?? 'teacher') === 'staff' ? 'staff' : 'teacher';
        $prefixId = !empty($_POST['prefix_id']) ? (int)$_POST['prefix_id'] : null;
        $first = trim($_POST['first_name'] ?? '');
        $last  = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '0123456789');
        $pos   = trim($_POST['position'] ?? '');
        $fac   = !empty($_POST['faculty_id']) ? (int)$_POST['faculty_id'] : null;
        $prg   = !empty($_POST['program_id']) ? (int)$_POST['program_id'] : null;
        $brn   = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;

        if ($first === '' || $email === '') { flash('error','กรอกชื่อ/email'); redirect('/admin/personnels.php?tab=add'); }

        $lastCode = db()->query("SELECT personnel_code FROM core_personnels ORDER BY personnel_code DESC LIMIT 1")->fetchColumn();
        $newCode  = $lastCode ? (string)((int)$lastCode + 1) : '100000001';

        $hash = password_hash($phone, PASSWORD_BCRYPT);
        $hint = substr($phone, 0, 2) . str_repeat('*', 8);

        try {
            db()->prepare('INSERT INTO core_personnels (personnel_code, personnel_type, prefix_id, first_name, last_name, email, phone, password_hash, password_hint, faculty_id, program_id, branch_id, position) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$newCode, $type, $prefixId, $first, $last, $email, $phone, $hash, $hint, $fac, $prg, $brn, $pos ?: null]);
            flash('success', "เพิ่มบุคลากรแล้ว (code: $newCode, pw: $phone)");
        } catch (PDOException $e) {
            flash('error', $e->getCode()==23000 ? 'Email ซ้ำ' : $e->getMessage());
        }
        redirect('/admin/personnels.php');
    }
    if ($action === 'save_edit') {
        $editId = (int)($_POST['edit_id'] ?? 0);
        $prefixId = !empty($_POST['prefix_id']) ? (int)$_POST['prefix_id'] : null;
        $first = trim($_POST['first_name'] ?? '');
        $last  = trim($_POST['last_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '0123456789');
        $pos   = trim($_POST['position'] ?? '');
        $fac   = !empty($_POST['faculty_id']) ? (int)$_POST['faculty_id'] : null;
        $prg   = !empty($_POST['program_id']) ? (int)$_POST['program_id'] : null;
        $brn   = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;

        try {
            db()->prepare('UPDATE core_personnels SET prefix_id=?, first_name=?, last_name=?, phone=?, position=?, faculty_id=?, program_id=?, branch_id=? WHERE id=?')
                ->execute([$prefixId, $first, $last, $phone, $pos ?: null, $fac, $prg, $brn, $editId]);
            flash('success', 'แก้ไขแล้ว');
        } catch (PDOException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/personnels.php');
    }
}

$prefixes  = db()->query('SELECT * FROM core_prefixes WHERE is_active=1 ORDER BY sort_order')->fetchAll();
$faculties = db()->query('SELECT * FROM core_faculties ORDER BY faculty_name')->fetchAll();
$programs  = db()->query('SELECT p.*, f.faculty_name FROM core_programs p JOIN core_faculties f ON p.faculty_id=f.id ORDER BY p.program_name')->fetchAll();
$branches  = db()->query('SELECT b.*, p.program_name FROM core_branches b JOIN core_programs p ON b.program_id=p.id ORDER BY b.branch_name')->fetchAll();
$positionsList = [];
try { $positionsList = db()->query('SELECT position_name FROM core_positions WHERE is_active=1 ORDER BY sort_order')->fetchAll(); } catch (Throwable $e) {}

$activeTab = $_GET['tab'] ?? 'list';
$search    = trim($_GET['q'] ?? '');
$filterType = in_array($_GET['type'] ?? '', ['teacher','staff'], true) ? $_GET['type'] : '';

$students = [];
$totalRows = 0;
$totalPages = 1;
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

if ($activeTab === 'trash') {
    $rs = db()->query("SELECT p.*, pf.prefix_name, f.faculty_name, pr.program_name
                       FROM core_personnels p
                       LEFT JOIN core_prefixes pf ON p.prefix_id=pf.id
                       LEFT JOIN core_faculties f ON p.faculty_id=f.id
                       LEFT JOIN core_programs pr ON p.program_id=pr.id
                       WHERE p.deleted_at IS NOT NULL ORDER BY p.deleted_at DESC");
    $personnels = $rs->fetchAll();
    $totalRows = count($personnels);
} elseif ($activeTab === 'list') {
    $whereSql = ' WHERE p.deleted_at IS NULL ';
    $params = [];
    if ($search !== '') {
        $whereSql .= ' AND (p.personnel_code LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ? OR p.email LIKE ?) ';
        array_push($params, "%$search%","%$search%","%$search%","%$search%");
    }
    if ($filterType !== '') { $whereSql .= ' AND p.personnel_type = ? '; $params[] = $filterType; }

    $cnt = db()->prepare('SELECT COUNT(*) FROM core_personnels p ' . $whereSql);
    $cnt->execute($params);
    $totalRows = (int)$cnt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $limit));

    $sql = 'SELECT p.*, pf.prefix_name, f.faculty_name, pr.program_name
            FROM core_personnels p
            LEFT JOIN core_prefixes pf ON p.prefix_id=pf.id
            LEFT JOIN core_faculties f ON p.faculty_id=f.id
            LEFT JOIN core_programs pr ON p.program_id=pr.id '
            . $whereSql . " ORDER BY p.personnel_code ASC LIMIT $limit OFFSET $offset";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $personnels = $stmt->fetchAll();
} else {
    $personnels = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="bi bi-people"></i> จัดการบุคลากร</h5>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link <?= $activeTab==='list'?'active':'' ?>" href="?tab=list">รายชื่อ</a></li>
    <li class="nav-item"><a class="nav-link <?= $activeTab==='add'?'active':'' ?>" href="?tab=add">เพิ่มบุคลากร</a></li>
    <li class="nav-item"><a class="nav-link <?= $activeTab==='trash'?'active':'' ?>" href="?tab=trash"><i class="bi bi-trash3"></i> ถังขยะ</a></li>
</ul>

<?php if ($activeTab === 'list'): ?>
<div class="card shadow-sm mb-3"><div class="card-body py-3">
    <form method="get" class="row g-2 align-items-end">
        <input type="hidden" name="tab" value="list">
        <div class="col-md-6"><label class="small text-muted mb-1">ค้นหา</label><input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="รหัส/ชื่อ/email..."></div>
        <div class="col-md-4"><label class="small text-muted mb-1">ประเภท</label><select name="type" class="form-select form-select-sm"><option value="">ทั้งหมด</option><option value="teacher" <?= $filterType==='teacher'?'selected':'' ?>>อาจารย์</option><option value="staff" <?= $filterType==='staff'?'selected':'' ?>>เจ้าหน้าที่</option></select></div>
        <div class="col-md-2 d-flex gap-1"><button class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-search"></i> ค้นหา</button><a href="?tab=list" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div>
    </form>
</div></div>
<?php endif; ?>

<?php if ($activeTab === 'list' || $activeTab === 'trash'): ?>
<div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead class="table-light"><tr>
            <th>รหัส</th><th>ชื่อ-สกุล</th><th>ตำแหน่ง</th><th>Email / เบอร์</th><th class="text-center">สถานะ</th><th class="text-end">จัดการ</th>
        </tr></thead>
        <tbody>
            <?php if (empty($personnels)): ?><tr><td colspan="6" class="text-center text-muted py-4">ไม่พบข้อมูล</td></tr><?php endif; ?>
            <?php foreach ($personnels as $p): ?>
                <tr class="<?= $p['is_active']?'':'text-muted bg-light' ?>">
                    <td><strong><?= e($p['personnel_code']) ?></strong></td>
                    <td>
                        <?= e(($p['prefix_name']??'') . $p['first_name'] . ' ' . $p['last_name']) ?>
                        <br><small class="text-muted"><?= $p['personnel_type']==='teacher'?'อาจารย์':'เจ้าหน้าที่' ?></small>
                    </td>
                    <td><small><?= e($p['position'] ?? '-') ?></small></td>
                    <td><small><?= e($p['email']) ?><br><?= e(format_thai_phone($p['phone'])) ?></small></td>
                    <td class="text-center">
                        <?php if ($p['deleted_at']): ?><span class="badge bg-danger">ถูกลบ</span>
                        <?php elseif ($p['is_active']): ?><span class="badge bg-success">ปกติ</span>
                        <?php else: ?><span class="badge bg-warning text-dark">ระงับ</span><?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <?php if ($p['deleted_at']): ?>
                            <form method="post" class="d-inline"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-success">กู้คืน</button></form>
                            <form method="post" class="d-inline" onsubmit="return confirm('ลบถาวร?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="hard_delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button></form>
                        <?php else: ?>
                            <button class="btn btn-sm btn-outline-primary" onclick='openEditModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)'><i class="bi bi-pencil"></i></button>
                            <form method="post" class="d-inline" onsubmit="return confirm('เปลี่ยนสถานะ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_active"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-outline-<?= $p['is_active']?'warning':'success' ?>"><i class="bi bi-<?= $p['is_active']?'pause':'play' ?>"></i></button></form>
                            <form method="post" class="d-inline" onsubmit="return confirm('รีเซ็ตรหัสผ่าน?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="phone" value="<?= e($p['phone']) ?>"><button class="btn btn-sm btn-outline-warning"><i class="bi bi-arrow-counterclockwise"></i></button></form>
                            <form method="post" class="d-inline" onsubmit="return confirm('ย้ายลงถังขยะ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div></div>
<?php if ($activeTab === 'list' && $totalPages > 1): ?>
<div class="card-footer bg-white d-flex justify-content-between align-items-center">
    <small class="text-muted"><?= count($personnels) ?>/<?= $totalRows ?> (หน้า <?= $page ?>/<?= $totalPages ?>)</small>
    <ul class="pagination pagination-sm mb-0">
        <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$page-1])) ?>">ก่อนหน้า</a></li>
        <li class="page-item <?= $page>=$totalPages?'disabled':'' ?>"><a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$page+1])) ?>">ถัดไป</a></li>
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
            <div class="col-md-3"><label>ประเภท *</label><select name="personnel_type" class="form-select" required><option value="teacher">อาจารย์</option><option value="staff">เจ้าหน้าที่</option></select></div>
            <div class="col-md-3"><label>คำนำหน้า</label><select name="prefix_id" class="form-select"><option value="">-</option><?php foreach ($prefixes as $pf): ?><option value="<?= $pf['id'] ?>"><?= e($pf['prefix_name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><label>ชื่อ *</label><input type="text" name="first_name" class="form-control" required></div>
            <div class="col-md-3"><label>นามสกุล *</label><input type="text" name="last_name" class="form-control" required></div>
            <div class="col-md-6"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
            <div class="col-md-6"><label>เบอร์โทร (=รหัสผ่านเริ่มต้น)</label><input type="text" name="phone" class="form-control" value="0123456789"></div>
            <div class="col-md-6"><label>ตำแหน่ง</label><select name="position" class="form-select"><option value="">-</option><?php foreach ($positionsList as $pos): ?><option value="<?= e($pos['position_name']) ?>"><?= e($pos['position_name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label>คณะ</label><select name="faculty_id" id="add_faculty" class="form-select" onchange="loadPrograms('add')"><option value="">-</option><?php foreach ($faculties as $f): ?><option value="<?= $f['id'] ?>"><?= e($f['faculty_name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label>โปรแกรม</label><select name="program_id" id="add_program" class="form-select" onchange="loadBranches('add')"><option value="">-</option></select></div>
            <div class="col-md-6"><label>แขนง</label><select name="branch_id" id="add_branch" class="form-select"><option value="">-</option></select></div>
        </div>
        <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-save"></i> บันทึก (auto-code)</button>
    </form>
</div></div>

<?php endif; ?>

<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg"><form method="post" class="modal-content">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_edit">
        <input type="hidden" name="edit_id" id="ed_id" value="0">
        <div class="modal-header"><h5 class="modal-title">แก้ไขบุคลากร</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="row g-3">
                <div class="col-md-4"><label>รหัส</label><input type="text" id="ed_code" class="form-control" disabled></div>
                <div class="col-md-3"><label>คำนำหน้า</label><select name="prefix_id" id="ed_prefix" class="form-select"><option value="">-</option><?php foreach ($prefixes as $pf): ?><option value="<?= $pf['id'] ?>"><?= e($pf['prefix_name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-5"><label>ชื่อ *</label><input type="text" name="first_name" id="ed_first" class="form-control" required></div>
                <div class="col-md-6"><label>นามสกุล *</label><input type="text" name="last_name" id="ed_last" class="form-control" required></div>
                <div class="col-md-6"><label>เบอร์โทร</label><input type="text" name="phone" id="ed_phone" class="form-control"></div>
                <div class="col-md-6"><label>ตำแหน่ง</label><select name="position" id="ed_position" class="form-select"><option value="">-</option><?php foreach ($positionsList as $pos): ?><option value="<?= e($pos['position_name']) ?>"><?= e($pos['position_name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label>คณะ</label><select name="faculty_id" id="ed_faculty" class="form-select" onchange="loadPrograms('ed')"><option value="">-</option><?php foreach ($faculties as $f): ?><option value="<?= $f['id'] ?>"><?= e($f['faculty_name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label>โปรแกรม</label><select name="program_id" id="ed_program" class="form-select" onchange="loadBranches('ed')"><option value="">-</option></select></div>
                <div class="col-md-6"><label>แขนง</label><select name="branch_id" id="ed_branch" class="form-select"><option value="">-</option></select></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button><button type="submit" class="btn btn-primary">บันทึก</button></div>
    </form></div>
</div>

<script>
const PROGRAMS_DATA = <?= json_encode($programs) ?>;
const BRANCHES_DATA = <?= json_encode($branches) ?>;
function loadPrograms(prefix, facId) {
    const fSel = document.getElementById(prefix+'_faculty');
    const fid = facId || (fSel ? fSel.value : 0);
    const pSel = document.getElementById(prefix+'_program');
    if (!pSel) return;
    pSel.innerHTML = '<option value="">-</option>';
    PROGRAMS_DATA.filter(p=>p.faculty_id==fid).forEach(p=>{ pSel.innerHTML += `<option value="${p.id}">${p.program_name}</option>`; });
    const bSel = document.getElementById(prefix+'_branch');
    if (bSel) { bSel.innerHTML = '<option value="">-</option>'; }
}
function loadBranches(prefix, progId, sel) {
    const pSel = document.getElementById(prefix+'_program');
    const pid = progId || (pSel ? pSel.value : 0);
    const bSel = document.getElementById(prefix+'_branch');
    if (!bSel) return;
    bSel.innerHTML = '<option value="">-</option>';
    BRANCHES_DATA.filter(b=>b.program_id==pid).forEach(b=>{
        const s = (sel && b.id==sel)?'selected':'';
        bSel.innerHTML += `<option value="${b.id}" ${s}>${b.branch_name}</option>`;
    });
}
function openEditModal(d) {
    document.getElementById('ed_id').value = d.id;
    document.getElementById('ed_code').value = d.personnel_code;
    document.getElementById('ed_prefix').value = d.prefix_id || '';
    document.getElementById('ed_first').value = d.first_name;
    document.getElementById('ed_last').value = d.last_name;
    document.getElementById('ed_phone').value = d.phone || '';
    document.getElementById('ed_position').value = d.position || '';
    document.getElementById('ed_faculty').value = d.faculty_id || '';
    loadPrograms('ed', d.faculty_id);
    setTimeout(()=>loadBranches('ed', d.program_id, d.branch_id), 50);
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>