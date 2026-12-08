<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$pageTitle = 'จัดการห้องเรียน';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error','Invalid CSRF'); redirect('/admin/classrooms.php'); }
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        db()->prepare('UPDATE core_classrooms SET deleted_at=NOW() WHERE id=?')->execute([$id]);
        flash('success','ย้ายลงถังขยะแล้ว'); redirect('/admin/classrooms.php');
    }
    if ($action === 'restore') {
        db()->prepare('UPDATE core_classrooms SET deleted_at=NULL WHERE id=?')->execute([$id]);
        flash('success','กู้คืนแล้ว'); redirect('/admin/classrooms.php?tab=trash');
    }
    if ($action === 'toggle_active') {
        $r = db()->prepare('SELECT is_active FROM core_classrooms WHERE id=?'); $r->execute([$id]); $row = $r->fetch();
        if ($row) {
            db()->prepare('UPDATE core_classrooms SET is_active=? WHERE id=?')->execute([$row['is_active']?0:1, $id]);
            flash('success','อัปเดตสถานะแล้ว');
        }
        redirect('/admin/classrooms.php');
    }
    if ($action === 'save') {
        $code = trim($_POST['room_code'] ?? '');
        $loc  = trim($_POST['location'] ?? '');
        if ($code === '') { flash('error','กรอกรหัสห้อง'); redirect('/admin/classrooms.php'); }
        try {
            if ($id > 0) {
                db()->prepare('UPDATE core_classrooms SET room_code=?, location=? WHERE id=?')->execute([$code, $loc, $id]);
                flash('success','แก้ไขแล้ว');
            } else {
                db()->prepare('INSERT INTO core_classrooms (room_code, location) VALUES (?,?)')->execute([$code, $loc]);
                flash('success','เพิ่มแล้ว');
            }
        } catch (PDOException $e) { flash('error','รหัสห้องซ้ำ'); }
        redirect('/admin/classrooms.php');
    }
}

$activeTab = $_GET['tab'] ?? 'list';
$search = trim($_GET['q'] ?? '');
if ($activeTab === 'trash') {
    $rooms = db()->query('SELECT * FROM core_classrooms WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC')->fetchAll();
} else {
    $sql = 'SELECT * FROM core_classrooms WHERE deleted_at IS NULL';
    $params = [];
    if ($search !== '') { $sql .= ' AND (room_code LIKE ? OR location LIKE ?)'; $params = ["%$search%", "%$search%"]; }
    $sql .= ' ORDER BY room_code ASC';
    $stmt = db()->prepare($sql); $stmt->execute($params); $rooms = $stmt->fetchAll();
}
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between mb-3">
    <h5 class="mb-0"><i class="bi bi-door-open"></i> จัดการห้องเรียน</h5>
    <?php if ($activeTab !== 'trash'): ?>
    <div class="d-flex gap-2">
        <form method="get" class="d-flex"><input type="text" name="q" class="form-control form-control-sm" placeholder="ค้นหา..." value="<?= e($search) ?>"><button class="btn btn-sm btn-outline-secondary ms-1"><i class="bi bi-search"></i></button></form>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#mdl" onclick="addNew()"><i class="bi bi-plus-lg"></i> เพิ่ม</button>
    </div>
    <?php endif; ?>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link <?= $activeTab==='list'?'active':'' ?>" href="?tab=list">รายการ</a></li>
    <li class="nav-item"><a class="nav-link <?= $activeTab==='trash'?'active':'' ?>" href="?tab=trash"><i class="bi bi-trash3"></i> ถังขยะ</a></li>
</ul>

<div class="card shadow-sm"><table class="table table-hover mb-0">
    <thead class="table-light"><tr><th>รหัส</th><th>ที่ตั้ง</th><th class="text-center">สถานะ</th><th class="text-end">จัดการ</th></tr></thead>
    <tbody>
        <?php if (empty($rooms)): ?><tr><td colspan="4" class="text-center text-muted py-4">ไม่พบข้อมูล</td></tr><?php endif; ?>
        <?php foreach ($rooms as $r): ?>
        <tr class="<?= $r['is_active']?'':'text-muted bg-light' ?>">
            <td><strong><?= e($r['room_code']) ?></strong></td>
            <td><?= e($r['location'] ?: '-') ?></td>
            <td class="text-center">
                <?php if ($r['deleted_at']): ?><span class="badge bg-danger">ถูกลบ</span>
                <?php elseif ($r['is_active']): ?><span class="badge bg-success">ปกติ</span>
                <?php else: ?><span class="badge bg-warning text-dark">ระงับ</span><?php endif; ?>
            </td>
            <td class="text-end">
                <?php if ($r['deleted_at']): ?>
                    <form method="post" class="d-inline"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-success">กู้คืน</button></form>
                <?php else: ?>
                    <button class="btn btn-sm btn-outline-primary" onclick='openEdit(<?= htmlspecialchars(json_encode($r), ENT_QUOTES) ?>)'><i class="bi bi-pencil"></i></button>
                    <form method="post" class="d-inline" onsubmit="return confirm('เปลี่ยนสถานะ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_active"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-<?= $r['is_active']?'warning':'success' ?>"><i class="bi bi-<?= $r['is_active']?'pause':'play' ?>"></i></button></form>
                    <form method="post" class="d-inline" onsubmit="return confirm('ย้ายลงถังขยะ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table></div>

<div class="modal fade" id="mdl" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" id="r_id" value="0">
    <div class="modal-header"><h5 id="mdlTitle">เพิ่มห้องเรียน</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label>รหัสห้อง *</label><input type="text" name="room_code" id="r_code" class="form-control" required></div>
        <div class="mb-3"><label>ที่ตั้ง</label><input type="text" name="location" id="r_loc" class="form-control"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form></div></div>

<script>
function addNew() { document.getElementById('mdlTitle').innerText='เพิ่มห้องเรียน'; document.getElementById('r_id').value=0; document.getElementById('r_code').value=''; document.getElementById('r_loc').value=''; }
function openEdit(d) { document.getElementById('mdlTitle').innerText='แก้ไข'; document.getElementById('r_id').value=d.id; document.getElementById('r_code').value=d.room_code; document.getElementById('r_loc').value=d.location||''; new bootstrap.Modal(document.getElementById('mdl')).show(); }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>