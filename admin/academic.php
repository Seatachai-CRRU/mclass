<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$pageTitle = 'จัดการหน่วยงาน';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error','Invalid CSRF'); redirect('/admin/academic.php'); }
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'save_faculty') {
            $name = trim($_POST['name'] ?? '');
            if ($name === '') throw new Exception('กรอกชื่อคณะ');
            if ($id > 0) db()->prepare('UPDATE core_faculties SET faculty_name=? WHERE id=?')->execute([$name, $id]);
            else         db()->prepare('INSERT INTO core_faculties (faculty_name) VALUES (?)')->execute([$name]);
            flash('success','บันทึกคณะแล้ว');
        } elseif ($action === 'delete_faculty') {
            db()->prepare('DELETE FROM core_faculties WHERE id=?')->execute([$id]);
            flash('success','ลบคณะแล้ว');
        } elseif ($action === 'save_program') {
            $facId = (int)($_POST['faculty_id'] ?? 0);
            $name  = trim($_POST['name'] ?? '');
            if ($name === '' || $facId <= 0) throw new Exception('กรอกชื่อ/คณะ');
            if ($id > 0) db()->prepare('UPDATE core_programs SET faculty_id=?, program_name=? WHERE id=?')->execute([$facId, $name, $id]);
            else         db()->prepare('INSERT INTO core_programs (faculty_id, program_name) VALUES (?,?)')->execute([$facId, $name]);
            flash('success','บันทึกโปรแกรมแล้ว');
        } elseif ($action === 'delete_program') {
            db()->prepare('DELETE FROM core_programs WHERE id=?')->execute([$id]);
            flash('success','ลบโปรแกรมแล้ว');
        } elseif ($action === 'save_branch') {
            $progId = (int)($_POST['program_id'] ?? 0);
            $name   = trim($_POST['name'] ?? '');
            if ($name === '' || $progId <= 0) throw new Exception('กรอกชื่อ/โปรแกรม');
            if ($id > 0) db()->prepare('UPDATE core_branches SET program_id=?, branch_name=? WHERE id=?')->execute([$progId, $name, $id]);
            else         db()->prepare('INSERT INTO core_branches (program_id, branch_name) VALUES (?,?)')->execute([$progId, $name]);
            flash('success','บันทึกแขนงแล้ว');
        } elseif ($action === 'delete_branch') {
            db()->prepare('DELETE FROM core_branches WHERE id=?')->execute([$id]);
            flash('success','ลบแขนงแล้ว');
        }
    } catch (PDOException $e) {
        flash('error', $e->getCode()==23000 ? 'ลบไม่ได้ (มีข้อมูลอ้างอิง)' : $e->getMessage());
    } catch (Exception $e) {
        flash('error', $e->getMessage());
    }
    redirect('/admin/academic.php');
}

$faculties = db()->query('SELECT * FROM core_faculties ORDER BY id')->fetchAll();
$programs  = db()->query('SELECT p.*, f.faculty_name FROM core_programs p JOIN core_faculties f ON p.faculty_id=f.id ORDER BY p.id')->fetchAll();
$branches  = db()->query('SELECT b.*, p.program_name, f.faculty_name FROM core_branches b JOIN core_programs p ON b.program_id=p.id JOIN core_faculties f ON p.faculty_id=f.id ORDER BY b.id')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>

<h5 class="mb-3"><i class="bi bi-diagram-3"></i> จัดการหน่วยงาน</h5>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-fac">1. คณะ</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-prog">2. โปรแกรม</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-brn">3. แขนง</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tab-fac">
        <button class="btn btn-sm btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#mdlFac" onclick="resetFac()"><i class="bi bi-plus-lg"></i> เพิ่มคณะ</button>
        <div class="card shadow-sm"><table class="table mb-0">
            <thead class="table-light"><tr><th>ชื่อคณะ</th><th class="text-end">จัดการ</th></tr></thead>
            <tbody>
                <?php if (empty($faculties)): ?><tr><td colspan="2" class="text-center text-muted">ไม่พบ</td></tr><?php endif; ?>
                <?php foreach ($faculties as $f): ?>
                <tr>
                    <td><strong><?= e($f['faculty_name']) ?></strong></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" onclick='editFac(<?= htmlspecialchars(json_encode($f), ENT_QUOTES) ?>)'><i class="bi bi-pencil"></i></button>
                        <form method="post" class="d-inline" onsubmit="return confirm('ลบ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_faculty"><input type="hidden" name="id" value="<?= $f['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>

    <div class="tab-pane fade" id="tab-prog">
        <button class="btn btn-sm btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#mdlProg" onclick="resetProg()"><i class="bi bi-plus-lg"></i> เพิ่มโปรแกรม</button>
        <div class="card shadow-sm"><table class="table mb-0">
            <thead class="table-light"><tr><th>ชื่อโปรแกรม</th><th>สังกัดคณะ</th><th class="text-end">จัดการ</th></tr></thead>
            <tbody>
                <?php if (empty($programs)): ?><tr><td colspan="3" class="text-center text-muted">ไม่พบ</td></tr><?php endif; ?>
                <?php foreach ($programs as $p): ?>
                <tr>
                    <td><strong><?= e($p['program_name']) ?></strong></td>
                    <td><span class="badge bg-secondary"><?= e($p['faculty_name']) ?></span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" onclick='editProg(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)'><i class="bi bi-pencil"></i></button>
                        <form method="post" class="d-inline" onsubmit="return confirm('ลบ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_program"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>

    <div class="tab-pane fade" id="tab-brn">
        <button class="btn btn-sm btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#mdlBrn" onclick="resetBrn()"><i class="bi bi-plus-lg"></i> เพิ่มแขนง</button>
        <div class="card shadow-sm"><table class="table mb-0">
            <thead class="table-light"><tr><th>ชื่อแขนง</th><th>คณะ</th><th>โปรแกรม</th><th class="text-end">จัดการ</th></tr></thead>
            <tbody>
                <?php if (empty($branches)): ?><tr><td colspan="4" class="text-center text-muted">ไม่พบ</td></tr><?php endif; ?>
                <?php foreach ($branches as $b): ?>
                <tr>
                    <td><strong><?= e($b['branch_name']) ?></strong></td>
                    <td><span class="badge bg-secondary"><?= e($b['faculty_name']) ?></span></td>
                    <td><span class="badge bg-info text-dark"><?= e($b['program_name']) ?></span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" onclick='editBrn(<?= htmlspecialchars(json_encode($b), ENT_QUOTES) ?>)'><i class="bi bi-pencil"></i></button>
                        <form method="post" class="d-inline" onsubmit="return confirm('ลบ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_branch"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>

<!-- Modal Faculty -->
<div class="modal fade" id="mdlFac"><div class="modal-dialog"><form method="post" class="modal-content">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save_faculty">
    <input type="hidden" name="id" id="f_id" value="0">
    <div class="modal-header"><h5>คณะ</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><label>ชื่อคณะ *</label><input type="text" name="name" id="f_name" class="form-control" required></div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form></div></div>

<!-- Modal Program -->
<div class="modal fade" id="mdlProg"><div class="modal-dialog"><form method="post" class="modal-content">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save_program">
    <input type="hidden" name="id" id="p_id" value="0">
    <div class="modal-header"><h5>โปรแกรม</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label>คณะ *</label><select name="faculty_id" id="p_fac" class="form-select" required><?php foreach ($faculties as $f): ?><option value="<?= $f['id'] ?>"><?= e($f['faculty_name']) ?></option><?php endforeach; ?></select></div>
        <div class="mb-3"><label>ชื่อโปรแกรม *</label><input type="text" name="name" id="p_name" class="form-control" required></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form></div></div>

<!-- Modal Branch -->
<div class="modal fade" id="mdlBrn"><div class="modal-dialog"><form method="post" class="modal-content">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save_branch">
    <input type="hidden" name="id" id="b_id" value="0">
    <div class="modal-header"><h5>แขนง</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label>โปรแกรม *</label><select name="program_id" id="b_prog" class="form-select" required><?php foreach ($programs as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['program_name']) ?></option><?php endforeach; ?></select></div>
        <div class="mb-3"><label>ชื่อแขนง *</label><input type="text" name="name" id="b_name" class="form-control" required></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form></div></div>

<script>
function resetFac() { document.getElementById('f_id').value=0; document.getElementById('f_name').value=''; }
function editFac(d) { resetFac(); document.getElementById('f_id').value=d.id; document.getElementById('f_name').value=d.faculty_name; new bootstrap.Modal(document.getElementById('mdlFac')).show(); }
function resetProg() { document.getElementById('p_id').value=0; document.getElementById('p_name').value=''; }
function editProg(d) { resetProg(); document.getElementById('p_id').value=d.id; document.getElementById('p_fac').value=d.faculty_id; document.getElementById('p_name').value=d.program_name; new bootstrap.Modal(document.getElementById('mdlProg')).show(); }
function resetBrn() { document.getElementById('b_id').value=0; document.getElementById('b_name').value=''; }
function editBrn(d) { resetBrn(); document.getElementById('b_id').value=d.id; document.getElementById('b_prog').value=d.program_id; document.getElementById('b_name').value=d.branch_name; new bootstrap.Modal(document.getElementById('mdlBrn')).show(); }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>