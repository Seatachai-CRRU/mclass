<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$pageTitle = 'จัดการคำนำหน้า';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error','Invalid CSRF'); redirect('/admin/prefixes.php'); }
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        try {
            db()->prepare('DELETE FROM core_prefixes WHERE id=?')->execute([$id]);
            flash('success', 'ลบแล้ว');
        } catch (PDOException $e) { flash('error', 'ลบไม่ได้'); }
        redirect('/admin/prefixes.php');
    }
    if ($action === 'save') {
        $name = trim($_POST['prefix_name'] ?? '');
        $abbr = trim($_POST['abbreviation'] ?? '');
        $gender = in_array($_POST['gender'] ?? 'other', ['male','female','other'], true) ? $_POST['gender'] : 'other';
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($name === '' || $abbr === '') { flash('error','กรอกให้ครบ'); redirect('/admin/prefixes.php'); }
        try {
            if ($id > 0) {
                db()->prepare('UPDATE core_prefixes SET prefix_name=?, abbreviation=?, gender=?, sort_order=?, is_active=? WHERE id=?')
                    ->execute([$name, $abbr, $gender, $sort, $active, $id]);
                flash('success','แก้ไขแล้ว');
            } else {
                db()->prepare('INSERT INTO core_prefixes (prefix_name, abbreviation, gender, sort_order, is_active) VALUES (?,?,?,?,?)')
                    ->execute([$name, $abbr, $gender, $sort, $active]);
                flash('success','เพิ่มแล้ว');
            }
        } catch (PDOException $e) { flash('error','ชื่อซ้ำ'); }
        redirect('/admin/prefixes.php');
    }
}

$prefixes = db()->query('SELECT * FROM core_prefixes ORDER BY sort_order, prefix_name')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between mb-3">
    <h5 class="mb-0"><i class="bi bi-card-heading"></i> จัดการคำนำหน้า</h5>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#mdl" onclick="addNew()"><i class="bi bi-plus-lg"></i> เพิ่ม</button>
</div>

<div class="card shadow-sm"><div class="card-body p-0"><table class="table table-hover mb-0">
    <thead class="table-light"><tr><th>ลำดับ</th><th>ชื่อเต็ม</th><th>ตัวย่อ</th><th>เพศ</th><th class="text-center">สถานะ</th><th class="text-end">จัดการ</th></tr></thead>
    <tbody>
        <?php if (empty($prefixes)): ?><tr><td colspan="6" class="text-center text-muted py-4">ไม่พบข้อมูล</td></tr><?php endif; ?>
        <?php foreach ($prefixes as $p): ?>
            <tr class="<?= $p['is_active']?'':'text-muted' ?>">
                <td><?= $p['sort_order'] ?></td>
                <td><strong><?= e($p['prefix_name']) ?></strong></td>
                <td><?= e($p['abbreviation']) ?></td>
                <td>
                    <?php $g=['male'=>'ชาย','female'=>'หญิง','other'=>'ไม่ระบุ']; $b=['male'=>'primary','female'=>'danger','other'=>'secondary']; ?>
                    <span class="badge bg-<?= $b[$p['gender']] ?>"><?= $g[$p['gender']] ?></span>
                </td>
                <td class="text-center"><?= $p['is_active']?'<span class="badge bg-success">ใช้งาน</span>':'<span class="badge bg-secondary">ปิด</span>' ?></td>
                <td class="text-end">
                    <button class="btn btn-sm btn-outline-primary" onclick='openEdit(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)'><i class="bi bi-pencil"></i></button>
                    <form method="post" class="d-inline" onsubmit="return confirm('ลบ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table></div></div>

<div class="modal fade" id="mdl" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" id="p_id" value="0">
    <div class="modal-header"><h5 class="modal-title" id="mdlTitle">เพิ่มคำนำหน้า</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label>ชื่อเต็ม *</label><input type="text" name="prefix_name" id="p_name" class="form-control" required></div>
        <div class="mb-3"><label>ตัวย่อ *</label><input type="text" name="abbreviation" id="p_abbr" class="form-control" required></div>
        <div class="mb-3"><label>เพศ</label><select name="gender" id="p_gender" class="form-select"><option value="male">ชาย</option><option value="female">หญิง</option><option value="other" selected>ไม่ระบุ</option></select></div>
        <div class="mb-3"><label>ลำดับ</label><input type="number" name="sort_order" id="p_sort" class="form-control" value="0"></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" id="p_active" checked><label class="form-check-label" for="p_active">เปิดใช้งาน</label></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form></div></div>

<script>
function addNew() {
    document.getElementById('mdlTitle').innerText = 'เพิ่มคำนำหน้า';
    document.getElementById('p_id').value = 0;
    document.getElementById('p_name').value = '';
    document.getElementById('p_abbr').value = '';
    document.getElementById('p_gender').value = 'other';
    document.getElementById('p_sort').value = 0;
    document.getElementById('p_active').checked = true;
}
function openEdit(d) {
    document.getElementById('mdlTitle').innerText = 'แก้ไข';
    document.getElementById('p_id').value = d.id;
    document.getElementById('p_name').value = d.prefix_name;
    document.getElementById('p_abbr').value = d.abbreviation;
    document.getElementById('p_gender').value = d.gender;
    document.getElementById('p_sort').value = d.sort_order;
    document.getElementById('p_active').checked = d.is_active == 1;
    new bootstrap.Modal(document.getElementById('mdl')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>