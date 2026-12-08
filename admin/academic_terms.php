<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/../includes/academic_events_helper.php';
ensure_academic_terms_schema();
ensure_academic_events_schema();
$pageTitle = 'กำหนดปีการศึกษา';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error','Invalid CSRF'); redirect('/admin/academic_terms.php'); }
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete' && $id > 0) {
        $s = db()->prepare('SELECT academic_year, semester, is_current FROM core_academic_terms WHERE id=?');
        $s->execute([$id]); $row = $s->fetch();
        if ($row) {
            if ((int)$row['is_current'] === 1) { flash('error','ลบเทอมปัจจุบันไม่ได้'); redirect('/admin/academic_terms.php'); }
            db()->prepare('UPDATE core_academic_terms SET deleted_at=NOW() WHERE id=?')->execute([$id]);
            log_action("ลบปีการศึกษา {$row['semester']}/{$row['academic_year']}");
            flash('success','ย้ายลงถังขยะแล้ว');
        }
        redirect('/admin/academic_terms.php');
    }
    if ($action === 'restore' && $id > 0) {
        db()->prepare('UPDATE core_academic_terms SET deleted_at=NULL WHERE id=?')->execute([$id]);
        flash('success','กู้คืนแล้ว'); redirect('/admin/academic_terms.php?tab=trash');
    }
    if ($action === 'set_current' && $id > 0) {
        $s = db()->prepare('SELECT id, academic_year, semester FROM core_academic_terms WHERE id=? AND deleted_at IS NULL');
        $s->execute([$id]); $row = $s->fetch();
        if ($row) {
            db()->exec('UPDATE core_academic_terms SET is_current=0');
            db()->prepare('UPDATE core_academic_terms SET is_current=1, is_active=1 WHERE id=?')->execute([$id]);
            log_action("ตั้งเทอมปัจจุบันเป็น {$row['semester']}/{$row['academic_year']}");
            flash('success', "ตั้งเทอม {$row['semester']}/{$row['academic_year']} เป็นปัจจุบันแล้ว");
        }
        redirect('/admin/academic_terms.php');
    }
    if ($action === 'toggle_active' && $id > 0) {
        $s = db()->prepare('SELECT is_active, is_current FROM core_academic_terms WHERE id=?');
        $s->execute([$id]); $row = $s->fetch();
        if ($row) {
            if ((int)$row['is_current']===1 && (int)$row['is_active']===1) { flash('error','ระงับเทอมปัจจุบันไม่ได้'); redirect('/admin/academic_terms.php'); }
            db()->prepare('UPDATE core_academic_terms SET is_active=? WHERE id=?')->execute([$row['is_active']?0:1, $id]);
            flash('success','อัปเดตสถานะแล้ว');
        }
        redirect('/admin/academic_terms.php');
    }
    if ($action === 'save') {
        $year  = trim($_POST['academic_year'] ?? '');
        $sem   = (int)($_POST['semester'] ?? 0);
        $start = trim($_POST['start_date'] ?? '');
        $end   = trim($_POST['end_date'] ?? '');
        $note  = trim($_POST['note'] ?? '');
        $isCur = !empty($_POST['is_current']) ? 1 : 0;

        if (!preg_match('/^\d{4}$/', $year)) { flash('error','ปีการศึกษาต้องเป็น 4 หลัก'); redirect('/admin/academic_terms.php'); }
        if (!in_array($sem, [1,2,3], true)) { flash('error','เทอมไม่ถูกต้อง'); redirect('/admin/academic_terms.php'); }
        if ($start === '' || $end === '') { flash('error','กรอกวันที่ให้ครบ'); redirect('/admin/academic_terms.php'); }
        if (strtotime($end) <= strtotime($start)) { flash('error','วันที่สิ้นสุดต้องหลังวันที่เริ่ม'); redirect('/admin/academic_terms.php'); }

        $dup = db()->prepare('SELECT COUNT(*) FROM core_academic_terms WHERE academic_year=? AND semester=? AND deleted_at IS NULL AND id!=?');
        $dup->execute([$year, $sem, $id]);
        if ((int)$dup->fetchColumn() > 0) { flash('error',"เทอม {$sem}/{$year} มีอยู่แล้ว"); redirect('/admin/academic_terms.php'); }

        try {
            if ($id === 0 && $isCur === 0) {
                $cnt = (int)db()->query('SELECT COUNT(*) FROM core_academic_terms WHERE deleted_at IS NULL')->fetchColumn();
                if ($cnt === 0) $isCur = 1;
            }
            if ($isCur === 1) db()->exec('UPDATE core_academic_terms SET is_current=0');

            if ($id > 0) {
                db()->prepare('UPDATE core_academic_terms SET academic_year=?, semester=?, start_date=?, end_date=?, note=?, is_current=?, is_active=1 WHERE id=?')
                    ->execute([$year, $sem, $start, $end, $note ?: null, $isCur, $id]);
                log_action("แก้ไขกำหนดปีการศึกษา {$sem}/{$year}");
                flash('success',"แก้ไข {$sem}/{$year} แล้ว");
            } else {
                db()->prepare('INSERT INTO core_academic_terms (academic_year, semester, start_date, end_date, note, is_current, is_active) VALUES (?,?,?,?,?,?,1)')
                    ->execute([$year, $sem, $start, $end, $note ?: null, $isCur]);
                log_action("เพิ่มกำหนดปีการศึกษา {$sem}/{$year}");
                flash('success',"เพิ่ม {$sem}/{$year} แล้ว");
            }
        } catch (Throwable $e) {
            flash('error', 'เกิดข้อผิดพลาด');
        }
        redirect('/admin/academic_terms.php');
    }
}

$activeTab = $_GET['tab'] ?? 'list';
$filterYear = trim($_GET['year'] ?? '');
$yearsList = db()->query('SELECT DISTINCT academic_year FROM core_academic_terms WHERE deleted_at IS NULL ORDER BY academic_year DESC')->fetchAll(PDO::FETCH_COLUMN);

if ($activeTab === 'trash') {
    $terms = db()->query('SELECT * FROM core_academic_terms WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC')->fetchAll();
} else {
    $sql = 'SELECT * FROM core_academic_terms WHERE deleted_at IS NULL';
    $params = [];
    if ($filterYear !== '') { $sql .= ' AND academic_year = ?'; $params[] = $filterYear; }
    $sql .= ' ORDER BY academic_year DESC, semester DESC';
    $stmt = db()->prepare($sql); $stmt->execute($params); $terms = $stmt->fetchAll();
}
$terms = array_map(fn($r) => enrich_academic_term($r), $terms);
$currTerm = get_current_term();
$nextTerms = get_upcoming_terms(1);
$nextTerm = $nextTerms[0] ?? null;
$termAlerts = get_term_notifications();
$eventCounts = db()->query('SELECT term_id, COUNT(*) FROM core_academic_term_events GROUP BY term_id')->fetchAll(PDO::FETCH_KEY_PAIR);

$defaultThaiYear = (string)((int)date('Y') + 543);
$suggestYear = $defaultThaiYear;
$suggestSem = 1;
$latestStmt = db()->query('SELECT academic_year, semester FROM core_academic_terms WHERE deleted_at IS NULL ORDER BY academic_year DESC, semester DESC LIMIT 1');
if ($latest = $latestStmt->fetch()) {
    if ((int)$latest['semester'] < 3) { $suggestYear = (string)$latest['academic_year']; $suggestSem = (int)$latest['semester']+1; }
    else { $suggestYear = (string)((int)$latest['academic_year']+1); $suggestSem = 1; }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="mb-0"><i class="bi bi-calendar2-range"></i> กำหนดปีการศึกษาและภาคเรียน</h5>
        <small class="text-muted">ตั้งค่าปี เทอม 1–3 และช่วงวันเปิด–ปิดภาคเรียน</small>
    </div>
    <?php if ($activeTab !== 'trash'): ?>
    <div class="d-flex gap-2">
        <?php if (!empty($yearsList)): ?>
        <form method="get" class="d-flex gap-1">
            <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">-- ทุกปี --</option>
                <?php foreach ($yearsList as $yr): ?>
                    <option value="<?= e($yr) ?>" <?= $filterYear===(string)$yr?'selected':'' ?>>ปี <?= e($yr) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php endif; ?>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modal" onclick="openAdd()"><i class="bi bi-plus-lg"></i> เพิ่ม</button>
    </div>
    <?php endif; ?>
</div>

<?php if (!empty($termAlerts)): ?>
<div class="mb-3">
    <?php foreach ($termAlerts as $al): ?>
        <div class="alert alert-<?= e($al['type']) ?> py-2 px-3 mb-2 d-flex align-items-start gap-2">
            <i class="bi <?= e($al['icon']) ?> fs-5 mt-1"></i>
            <div><div class="fw-semibold"><?= e($al['title']) ?></div><div class="small"><?= e($al['message']) ?></div></div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="card shadow-sm h-100 border-primary-subtle"><div class="card-body">
            <div class="text-muted small fw-semibold mb-1"><i class="bi bi-pin-angle-fill text-primary"></i> ภาคเรียนปัจจุบัน</div>
            <?php if ($currTerm): ?>
                <div class="fs-5 fw-bold text-primary mb-1"><?= e($currTerm['term_label']) ?></div>
                <div class="small text-muted mb-2"><?= e($currTerm['start_date_thai']) ?> – <?= e($currTerm['end_date_thai']) ?> (<?= (int)$currTerm['total_days'] ?> วัน)</div>
                <div class="progress" style="height:8px;"><div class="progress-bar bg-primary" style="width:<?= e($currTerm['progress_percent']) ?>%"></div></div>
                <div class="d-flex justify-content-between small text-muted mt-1">
                    <span><?= e($currTerm['progress_percent']) ?>%</span>
                    <span><?= e($currTerm['phase_label']) ?></span>
                </div>
            <?php else: ?>
                <div class="text-muted py-2">ยังไม่ได้กำหนด</div>
            <?php endif; ?>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small fw-semibold mb-1"><i class="bi bi-calendar-plus text-success"></i> ภาคเรียนถัดไป</div>
            <?php if ($nextTerm): ?>
                <div class="fs-5 fw-bold text-dark mb-1"><?= e($nextTerm['term_label']) ?></div>
                <div class="small text-muted"><?= e($nextTerm['start_date_thai']) ?> – <?= e($nextTerm['end_date_thai']) ?></div>
            <?php else: ?>
                <div class="text-muted py-2">ยังไม่มีกำหนดล่วงหน้า</div>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link <?= $activeTab==='list'?'active':'' ?>" href="?tab=list">รายการ</a></li>
    <li class="nav-item"><a class="nav-link <?= $activeTab==='trash'?'active':'' ?>" href="?tab=trash"><i class="bi bi-trash3"></i> ถังขยะ</a></li>
</ul>

<div class="card shadow-sm"><table class="table table-hover mb-0 align-middle">
    <thead class="table-light"><tr>
        <th>ปีการศึกษา</th><th>ภาคเรียน</th><th>วันที่</th><th class="text-center">ระยะเวลา</th><th>สถานะ</th><th class="text-center">ระบบ</th><th class="text-end">จัดการ</th>
    </tr></thead>
    <tbody>
        <?php if (empty($terms)): ?><tr><td colspan="7" class="text-center text-muted py-4">ไม่พบข้อมูล</td></tr><?php endif; ?>
        <?php foreach ($terms as $t):
            $isCur = (int)$t['is_current']===1;
            $isAct = (int)$t['is_active']===1;
        ?>
            <tr class="<?= !$isAct?'text-muted bg-light':($isCur?'table-primary bg-opacity-10':'') ?>">
                <td><strong><?= e($t['academic_year']) ?></strong><?php if ($isCur && !$t['deleted_at']): ?> <span class="badge bg-primary">ปัจจุบัน</span><?php endif; ?></td>
                <td><div class="fw-semibold"><?= e(format_semester_name((int)$t['semester'])) ?></div><?php if (!empty($t['note'])): ?><small class="text-muted"><?= e($t['note']) ?></small><?php endif; ?></td>
                <td><small><?= e($t['start_date_thai']) ?><br>– <?= e($t['end_date_thai']) ?></small></td>
                <td class="text-center"><span class="badge bg-light text-dark border"><?= (int)$t['total_days'] ?> วัน</span></td>
                <td>
                    <?php if ($t['deleted_at']): ?><span class="badge bg-danger">ในถังขยะ</span>
                    <?php else: ?><span class="badge bg-<?= e($t['phase_badge']) ?>"><?= e($t['phase_label']) ?></span><?php endif; ?>
                </td>
                <td class="text-center">
                    <?php if ($t['deleted_at']): ?><span class="badge bg-danger">ลบ</span>
                    <?php elseif ($isAct): ?><span class="badge bg-success">เปิด</span>
                    <?php else: ?><span class="badge bg-warning text-dark">ระงับ</span><?php endif; ?>
                </td>
                <td class="text-end text-nowrap">
                    <?php if ($t['deleted_at']): ?>
                        <form method="post" class="d-inline"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn btn-sm btn-success"><i class="bi bi-arrow-counterclockwise"></i> กู้คืน</button></form>
                    <?php else: ?>
                        <?php if (!$isCur && $isAct): ?>
                            <form method="post" class="d-inline"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="set_current"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn btn-sm btn-outline-primary" title="ตั้งเป็นเทอมปัจจุบัน"><i class="bi bi-pin-angle"></i></button></form>
                        <?php endif; ?>
                        <a href="?term_id=<?= $t['id'] ?>" onclick="window.location='<?= e(BASE_URL) ?>/admin/academic_term_events.php?term_id=<?= $t['id'] ?>';return false;" class="btn btn-sm btn-outline-info" title="กำหนดการ"><i class="bi bi-calendar2-week"></i> <?php if (!empty($eventCounts[$t['id']])): ?><span class="badge bg-info text-dark"><?= $eventCounts[$t['id']] ?></span><?php endif; ?></a>
                        <button class="btn btn-sm btn-outline-secondary" onclick='openEdit(<?= htmlspecialchars(json_encode($t), ENT_QUOTES) ?>)'><i class="bi bi-pencil"></i></button>
                        <form method="post" class="d-inline" onsubmit="return confirm('เปลี่ยนสถานะ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_active"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn btn-sm btn-outline-<?= $isAct?'warning':'success' ?>"><i class="bi bi-<?= $isAct?'pause':'play' ?>"></i></button></form>
                        <form method="post" class="d-inline" onsubmit="return confirm('ย้ายลงถังขยะ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table></div>

<div class="modal fade" id="modal" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" id="t_id" value="0">
    <div class="modal-header"><h5 id="mdlTitle">เพิ่มกำหนดปีการศึกษา</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="row g-3 mb-3">
            <div class="col-md-6"><label>ปีการศึกษา (พ.ศ.) *</label><input type="text" name="academic_year" id="t_year" class="form-control" required pattern="\d{4}" maxlength="4"></div>
            <div class="col-md-6"><label>เทอม *</label><select name="semester" id="t_sem" class="form-select" required><option value="1">เทอม 1</option><option value="2">เทอม 2</option><option value="3">เทอม 3 (ฤดูร้อน)</option></select></div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-6"><label>วันเริ่ม *</label><input type="date" name="start_date" id="t_start" class="form-control" required></div>
            <div class="col-md-6"><label>วันสิ้นสุด *</label><input type="date" name="end_date" id="t_end" class="form-control" required></div>
        </div>
        <div class="mb-3"><label>หมายเหตุ</label><input type="text" name="note" id="t_note" class="form-control" maxlength="255"></div>
        <div class="form-check p-3 rounded border bg-light">
            <input class="form-check-input" type="checkbox" name="is_current" value="1" id="t_cur">
            <label class="form-check-label fw-semibold" for="t_cur">กำหนดเป็น "ภาคเรียนปัจจุบัน" ทันที</label>
        </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form></div></div>

<script>
const SUGGEST_YEAR = '<?= $suggestYear ?>';
const SUGGEST_SEM = <?= (int)$suggestSem ?>;
function openAdd() {
    document.getElementById('mdlTitle').innerText = 'เพิ่มกำหนดปีการศึกษา';
    document.getElementById('t_id').value = 0;
    document.getElementById('t_year').value = SUGGEST_YEAR;
    document.getElementById('t_sem').value = SUGGEST_SEM;
    document.getElementById('t_start').value = '';
    document.getElementById('t_end').value = '';
    document.getElementById('t_note').value = '';
    document.getElementById('t_cur').checked = false;
}
function openEdit(d) {
    document.getElementById('mdlTitle').innerText = 'แก้ไข';
    document.getElementById('t_id').value = d.id;
    document.getElementById('t_year').value = d.academic_year;
    document.getElementById('t_sem').value = d.semester;
    document.getElementById('t_start').value = d.start_date;
    document.getElementById('t_end').value = d.end_date;
    document.getElementById('t_note').value = d.note || '';
    document.getElementById('t_cur').checked = d.is_current == 1;
    new bootstrap.Modal(document.getElementById('modal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>