<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$pageTitle = 'จัดการประเภทตำแหน่ง';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error','Invalid CSRF'); redirect('/admin/positions.php'); }
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        try {
            db()->prepare('DELETE FROM core_positions WHERE id=?')->execute([$id]);
            flash('success', 'ลบแล้ว');
        } catch (PDOException $e) { flash('error', 'ลบไม่ได้'); }
        redirect('/admin/positions.php');
    }
    if ($action === 'save') {
        $name = trim($_POST['position_name'] ?? '');
        $wl   = in_array($_POST['workload_type'] ?? '', ['ฝ่ายบริการ','ฝ่ายการสอน','ฝ่ายสนับสนุน'], true) ? $_POST['workload_type'] : 'ฝ่ายการสอน';
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($name === '') { flash('error','กรอกชื่อ'); redirect('/admin/positions.php'); }
        try {
            if ($id > 0) {
                db()->prepare('UPDATE core_positions SET position_name=?, workload_type=?, sort_order=?, is_active=? WHERE id=?')
                    ->execute([$name, $wl, $sort, $active, $id]);
                flash('success','แก้ไขแล้ว');
            } else {
                db()->prepare('INSERT INTO core_positions (position_name, workload_type, sort_order, is_active) VALUES (?,?,?,?)')
                    ->execute([$name, $wl, $sort, $active]);
                flash('success','เพิ่มแล้ว');
            }
        } catch (PDOException $e) { flash('error','ชื่อซ้ำ'); }
        redirect('/admin/positions.php');
    }
}

$positions = db()->query('SELECT * FROM core_positions ORDER BY sort_order, position_name')->fetchAll();
$counts = [];
try {
    $rs = db()->query('SELECT position, COUNT(*) AS cnt FROM core_personnels WHERE deleted_at IS NULL AND position IS NOT NULL GROUP BY position');
    foreach ($rs->fetchAll() as $r) $counts[$r['position']] = (int)$r['cnt'];
} catch (Throwable $e) {}

function wl_badge($wl) {
    return match($wl) {
        'ฝ่ายบริการ' => '<span class="badge bg-primary">ฝ่ายบริการ</span>',
        'ฝ่ายการสอน' => '<span class="badge bg-success">ฝ่ายการสอน</span>',
        'ฝ่ายสนับสนุน' => '<span class="badge bg-info text-dark">ฝ่ายสนับสนุน</span>',
        default => '<span class="badge bg-secondary">'.$wl.'</span>',
    };
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between mb-3">
    <h5 class="mb-0"><i class="bi bi-briefcase"></i> จัดการประเภทตำแหน่ง</h5>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#mdl" onclick="addNew()"><i class="bi bi-plus-lg"></i> เพิ่ม</button>
</div>

<div class="card shadow-sm"><div class="card-body p-0"><table class="table table-hover mb-0">
    <thead class="table-light"><tr><th>ลำดับ</th><th>ชื่อตำแหน่ง</th><th class="text-center">ภาระงาน</th><th class="text-center">จำนวน</th><th class="text-center">สถานะ</th><th class="text-end">จัดการ</th></tr></thead>
    <tbody>
        <?php if (empty($positions)): ?><tr><td colspan="6" class="text-center text-muted py-4">ไม่พบข้อมูล</td></tr><?php endif; ?>
        <?php foreach ($positions as $p): ?>
            <tr class="<?= $p['is_active']?'':'text-muted' ?>">
                <td><?= $p['sort_order'] ?></td>
                <td><strong><?= e($p['position_name']) ?></strong></td>
                <td class="text-center"><?= wl_badge($p['workload_type']) ?></td>
                <td class="text-center"><?= $counts[$p['position_name']] ?? 0 ?> คน</td>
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
    <div class="modal-header"><h5 class="modal-title" id="mdlTitle">เพิ่มตำแหน่ง</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label>ชื่อตำแหน่ง *</label><input type="text" name="position_name" id="p_name" class="form-control" required></div>
        <div class="mb-3"><label>ภาระงาน *</label><select name="workload_type" id="p_wl" class="form-select"><option value="ฝ่ายบริการ">ฝ่ายบริการ</option><option value="ฝ่ายการสอน" selected>ฝ่ายการสอน</option><option value="ฝ่ายสนับสนุน">ฝ่ายสนับสนุน</option></select></div>
        <div class="mb-3"><label>ลำดับ</label><input type="number" name="sort_order" id="p_sort" class="form-control" value="0"></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" id="p_active" checked><label class="form-check-label" for="p_active">เปิดใช้งาน</label></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form></div></div>

<script>
function addNew() {
    document.getElementById('mdlTitle').innerText = 'เพิ่มตำแหน่ง';
    document.getElementById('p_id').value = 0;
    document.getElementById('p_name').value = '';
    document.getElementById('p_wl').value = 'ฝ่ายการสอน';
    document.getElementById('p_sort').value = 0;
    document.getElementById('p_active').checked = true;
}
function openEdit(d) {
    document.getElementById('mdlTitle').innerText = 'แก้ไข';
    document.getElementById('p_id').value = d.id;
    document.getElementById('p_name').value = d.position_name;
    document.getElementById('p_wl').value = d.workload_type;
    document.getElementById('p_sort').value = d.sort_order;
    document.getElementById('p_active').checked = d.is_active == 1;
    new bootstrap.Modal(document.getElementById('mdl')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>