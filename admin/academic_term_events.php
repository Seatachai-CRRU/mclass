<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/../includes/academic_events_helper.php';
ensure_academic_terms_schema();
ensure_academic_events_schema();

$termId = (int)($_GET['term_id'] ?? $_POST['term_id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM core_academic_terms WHERE id=? AND deleted_at IS NULL');
$stmt->execute([$termId]);
$term = $stmt->fetch();
if (!$term) { flash('error','ไม่พบเทอม'); redirect('/admin/academic_terms.php'); }
$term = enrich_academic_term($term);
$pageTitle = 'กำหนดการ ' . $term['term_label'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error','Invalid CSRF'); redirect('/admin/academic_term_events.php?term_id='.$termId); }
    $action = $_POST['action'] ?? '';

    if ($action === 'import_crru_2569') {
        $preset = ae_get_crru_2569_preset((int)$term['semester']);
        if (empty($preset)) { flash('error','ไม่พบเทมเพลต'); }
        else {
            $ins = db()->prepare('INSERT INTO core_academic_term_events (term_id, title, category, target_audience, start_date, end_date, notify_days_before, link_url) VALUES (?,?,?,?,?,?,?,?)');
            foreach ($preset as $p) $ins->execute([$termId, $p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6]]);
            log_action("นำเข้าปฏิทิน มร.ชร. 2569 เทอม {$term['semester']} ({$term['academic_year']})");
            flash('success','นำเข้าปฏิทิน ' . count($preset) . ' รายการแล้ว');
        }
        redirect('/admin/academic_term_events.php?term_id='.$termId);
    }

    if ($action === 'save') {
        $eventId    = (int)($_POST['event_id'] ?? 0);
        $title      = trim($_POST['title'] ?? '');
        $category   = in_array($_POST['category'] ?? 'general', ['general','register','payment','exam','grade'], true) ? $_POST['category'] : 'general';
        $audience   = in_array($_POST['target_audience'] ?? 'all', ['all','personnel','student'], true) ? $_POST['target_audience'] : 'all';
        $startDate  = trim($_POST['start_date'] ?? '');
        $endDate    = trim($_POST['end_date'] ?? '') ?: $startDate;
        $notifyDays = max(0, min(60, (int)($_POST['notify_days_before'] ?? 7)));
        $linkUrl    = trim($_POST['link_url'] ?? '') ?: null;
        $note       = trim($_POST['note'] ?? '') ?: null;

        if ($title === '' || $startDate === '') { flash('error','กรอกชื่อและวันเริ่ม'); redirect('/admin/academic_term_events.php?term_id='.$termId); }
        if (strtotime($endDate) < strtotime($startDate)) $endDate = $startDate;

        if ($eventId > 0) {
            db()->prepare('UPDATE core_academic_term_events SET title=?, category=?, target_audience=?, start_date=?, end_date=?, notify_days_before=?, link_url=?, note=? WHERE id=? AND term_id=?')
                ->execute([$title, $category, $audience, $startDate, $endDate, $notifyDays, $linkUrl, $note, $eventId, $termId]);
            flash('success','แก้ไขแล้ว');
        } else {
            db()->prepare('INSERT INTO core_academic_term_events (term_id, title, category, target_audience, start_date, end_date, notify_days_before, link_url, note) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$termId, $title, $category, $audience, $startDate, $endDate, $notifyDays, $linkUrl, $note]);
            flash('success','เพิ่มแล้ว');
        }
        redirect('/admin/academic_term_events.php?term_id='.$termId);
    }

    if ($action === 'delete') {
        $eventId = (int)($_POST['event_id'] ?? 0);
        if ($eventId > 0) {
            db()->prepare('DELETE FROM core_academic_term_events WHERE id=? AND term_id=?')->execute([$eventId, $termId]);
            flash('success','ลบแล้ว');
        }
        redirect('/admin/academic_term_events.php?term_id='.$termId);
    }
}

$events = get_term_events($termId, 'all');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="<?= e(BASE_URL) ?>/admin/academic_terms.php" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> กลับ</a>
        <h5 class="mb-0 mt-1"><i class="bi bi-calendar2-week"></i> กำหนดการ: <?= e($term['term_label']) ?></h5>
        <small class="text-muted"><?= e($term['start_date_thai']) ?> – <?= e($term['end_date_thai']) ?></small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <form method="post" class="d-inline" onsubmit="return confirm('นำเข้าปฏิทิน มร.ชร. 2569?')">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="term_id" value="<?= $termId ?>">
            <input type="hidden" name="action" value="import_crru_2569">
            <button class="btn btn-sm btn-outline-success"><i class="bi bi-cloud-download"></i> นำเข้าปฏิทิน มร.ชร. 2569</button>
        </form>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modal" onclick="openAdd()"><i class="bi bi-plus-lg"></i> เพิ่มกำหนดการ</button>
    </div>
</div>

<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead class="table-light"><tr>
        <th>ช่วงวันที่ (พ.ศ.)</th><th>กำหนดการ</th><th>หมวดหมู่</th><th class="text-center">กลุ่มเป้าหมาย</th><th class="text-center">เตือน</th><th class="text-center">สถานะ</th><th class="text-end">จัดการ</th>
    </tr></thead>
    <tbody>
        <?php if (empty($events)): ?><tr><td colspan="7" class="text-center text-muted py-4">ยังไม่มีกำหนดการ — กดปุ่ม "นำเข้าปฏิทิน" หรือ "เพิ่มกำหนดการ"</td></tr><?php endif; ?>
        <?php foreach ($events as $ev):
            $meta = ae_category_meta($ev['category']);
            $audLabel = match ($ev['target_audience']) {
                'personnel' => '<span class="badge bg-success-subtle text-success border">อาจารย์</span>',
                'student'   => '<span class="badge bg-primary-subtle text-primary border">นักศึกษา</span>',
                default     => '<span class="badge bg-secondary-subtle text-dark border">ทั้งหมด</span>',
            };
        ?>
            <tr>
                <td class="text-nowrap small"><?= e($ev['date_range_be']) ?></td>
                <td>
                    <div class="fw-semibold"><?= e($ev['title']) ?></div>
                    <?php if (!empty($ev['note'])): ?><small class="text-muted"><?= e($ev['note']) ?></small><?php endif; ?>
                </td>
                <td><span class="badge bg-<?= e($meta['color']) ?>"><?= e($meta['label']) ?></span></td>
                <td class="text-center"><?= $audLabel ?></td>
                <td class="text-center small"><?= (int)$ev['notify_days_before'] ?> วัน</td>
                <td class="text-center"><span class="badge bg-<?= e($ev['status_badge']) ?>"><?= e($ev['status_label']) ?></span></td>
                <td class="text-end text-nowrap">
                    <button class="btn btn-sm btn-outline-secondary" onclick='openEdit(<?= htmlspecialchars(json_encode($ev), ENT_QUOTES) ?>)'><i class="bi bi-pencil"></i></button>
                    <form method="post" class="d-inline" onsubmit="return confirm('ลบ?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="term_id" value="<?= $termId ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="event_id" value="<?= $ev['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table></div></div>

<div class="modal fade" id="modal" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="term_id" value="<?= $termId ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="event_id" id="ev_id" value="0">
    <div class="modal-header"><h5 id="mdlTitle">เพิ่มกำหนดการ</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label>ชื่อกำหนดการ *</label><input type="text" name="title" id="ev_title" class="form-control" required maxlength="255"></div>
        <div class="row g-3 mb-3">
            <div class="col-md-6"><label>หมวดหมู่</label><select name="category" id="ev_cat" class="form-select"><option value="general">ทั่วไป</option><option value="register">ลงทะเบียน</option><option value="payment">การเงิน</option><option value="exam">สอบ</option><option value="grade">ผลการเรียน</option></select></div>
            <div class="col-md-6"><label>กลุ่มเป้าหมาย</label><select name="target_audience" id="ev_aud" class="form-select"><option value="all">ทั้งหมด</option><option value="personnel">อาจารย์/บุคลากร</option><option value="student">นักศึกษา</option></select></div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-6"><label>วันเริ่ม *</label><input type="date" name="start_date" id="ev_start" class="form-control" required></div>
            <div class="col-md-6"><label>วันสิ้นสุด (เว้นว่าง = วันเดียว)</label><input type="date" name="end_date" id="ev_end" class="form-control"></div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-4"><label>เตือนล่วงหน้า (วัน)</label><input type="number" name="notify_days_before" id="ev_notify" class="form-control" min="0" max="60" value="7"></div>
            <div class="col-md-8"><label>ลิงก์ระบบ</label><input type="url" name="link_url" id="ev_link" class="form-control" placeholder="http://..."></div>
        </div>
        <div class="mb-0"><label>หมายเหตุ</label><input type="text" name="note" id="ev_note" class="form-control" maxlength="500"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form></div></div>

<script>
function openAdd() {
    document.getElementById('mdlTitle').innerText = 'เพิ่มกำหนดการ';
    document.getElementById('ev_id').value = 0;
    document.getElementById('ev_title').value = '';
    document.getElementById('ev_cat').value = 'general';
    document.getElementById('ev_aud').value = 'all';
    document.getElementById('ev_start').value = '';
    document.getElementById('ev_end').value = '';
    document.getElementById('ev_notify').value = 7;
    document.getElementById('ev_link').value = '';
    document.getElementById('ev_note').value = '';
}
function openEdit(d) {
    document.getElementById('mdlTitle').innerText = 'แก้ไข';
    document.getElementById('ev_id').value = d.id;
    document.getElementById('ev_title').value = d.title;
    document.getElementById('ev_cat').value = d.category;
    document.getElementById('ev_aud').value = d.target_audience;
    document.getElementById('ev_start').value = d.start_date;
    document.getElementById('ev_end').value = d.end_date;
    document.getElementById('ev_notify').value = d.notify_days_before;
    document.getElementById('ev_link').value = d.link_url || '';
    document.getElementById('ev_note').value = d.note || '';
    new bootstrap.Modal(document.getElementById('modal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>