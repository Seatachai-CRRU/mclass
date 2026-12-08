<?php
// ============================================================
// MClass - Academic Term Events & Timeline Widget
// ============================================================

function ensure_academic_terms_schema(): void {
    static $done = false; if ($done) return; $done = true;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS `core_academic_terms` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `academic_year` varchar(10) NOT NULL,
            `semester` tinyint(1) unsigned NOT NULL,
            `start_date` date NOT NULL,
            `end_date` date NOT NULL,
            `note` varchar(255) DEFAULT NULL,
            `is_current` tinyint(1) NOT NULL DEFAULT 0,
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `deleted_at` datetime DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_term_year_sem` (`academic_year`,`semester`),
            KEY `idx_term_dates` (`start_date`,`end_date`),
            KEY `idx_term_current` (`is_current`,`is_active`,`deleted_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) { error_log('[MClass] ensure_terms: ' . $e->getMessage()); }
}

function ensure_academic_events_schema(): void {
    static $done = false; if ($done) return; $done = true;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS `core_academic_term_events` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `term_id` int(10) unsigned NOT NULL,
            `title` varchar(255) NOT NULL,
            `category` enum('general','register','payment','exam','grade') NOT NULL DEFAULT 'general',
            `target_audience` enum('all','personnel','student') NOT NULL DEFAULT 'all',
            `start_date` date NOT NULL,
            `end_date` date NOT NULL,
            `notify_days_before` tinyint(3) unsigned NOT NULL DEFAULT 7,
            `link_url` varchar(500) DEFAULT NULL,
            `note` varchar(500) DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_term_date` (`term_id`,`start_date`),
            KEY `idx_audience` (`target_audience`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) { error_log('[MClass] ensure_events: ' . $e->getMessage()); }
}

function ae_format_be_date(string $date): string {
    $ts = strtotime($date); if (!$ts) return $date;
    return date('d-m-', $ts) . ((int)date('Y', $ts) + 543);
}

function ae_category_meta(string $cat): array {
    return match ($cat) {
        'register' => ['label' => 'ลงทะเบียน',     'color' => 'primary',   'icon' => 'bi-pencil-square'],
        'payment'  => ['label' => 'การเงิน',        'color' => 'warning',   'icon' => 'bi-cash-coin'],
        'exam'     => ['label' => 'สอบ',            'color' => 'danger',    'icon' => 'bi-journal-check'],
        'grade'    => ['label' => 'ผลการเรียน',     'color' => 'success',   'icon' => 'bi-award'],
        default    => ['label' => 'ทั่วไป',         'color' => 'secondary', 'icon' => 'bi-calendar-event'],
    };
}

function ae_get_crru_2569_preset(int $semester): array {
    $orasis = 'http://orasis.crru.ac.th/orasis_crru/sis/login';
    $presets = [
        1 => [
            ['ลงทะเบียนเรียนระบบออนไลน์ (ORASIS)', 'register', 'student', '2026-05-26', '2026-06-19', 7, $orasis],
            ['ขอเปิดวิชาเรียนใหม่ / ลงเรียนซ้ำ (F, W, U)', 'register', 'all', '2026-06-02', '2026-06-12', 5, null],
            ['วันเปิดภาคเรียน (เริ่มต้นการเรียนการสอน)', 'general', 'all', '2026-06-08', '2026-06-08', 7, null],
            ['ยื่นคำร้องเพิ่ม-ถอน / เรียนสมทบ / เกินหน่วยกิต', 'register', 'all', '2026-06-08', '2026-06-19', 5, $orasis],
            ['ชำระค่าธรรมเนียมการศึกษา', 'payment', 'student', '2026-06-29', '2026-07-28', 7, null],
            ['สอบกลางภาค', 'exam', 'all', '2026-08-03', '2026-08-07', 10, null],
            ['วันสุดท้ายยื่นคำร้องขอยกเลิกวิชาเรียน (ติด W)', 'register', 'all', '2026-08-28', '2026-08-28', 7, null],
            ['สอบปลายภาค', 'exam', 'all', '2026-09-28', '2026-10-09', 10, null],
            ['คณะส่งผลการเรียนถึงสำนักส่งเสริมวิชาการฯ', 'grade', 'personnel', '2026-10-22', '2026-10-22', 7, null],
            ['อนุมัติผลการเรียน', 'grade', 'all', '2026-11-18', '2026-11-18', 3, null],
        ],
        2 => [
            ['ลงทะเบียนเรียนระบบออนไลน์ (ORASIS)', 'register', 'student', '2026-10-12', '2026-11-06', 7, $orasis],
            ['วันเปิดภาคเรียน (เริ่มต้นการเรียนการสอน)', 'general', 'all', '2026-10-26', '2026-10-26', 7, null],
            ['ชำระค่าธรรมเนียมการศึกษา', 'payment', 'student', '2026-11-16', '2026-12-16', 7, null],
            ['สอบกลางภาค', 'exam', 'all', '2026-12-21', '2026-12-25', 10, null],
            ['สอบปลายภาค', 'exam', 'all', '2027-02-15', '2027-02-26', 10, null],
            ['อนุมัติผลการเรียน', 'grade', 'all', '2027-04-08', '2027-04-08', 3, null],
        ],
        3 => [
            ['ลงทะเบียนเรียนระบบออนไลน์ (ORASIS)', 'register', 'student', '2027-03-01', '2027-03-19', 7, $orasis],
            ['วันเปิดภาคเรียน', 'general', 'all', '2027-03-15', '2027-03-15', 7, null],
            ['ชำระค่าธรรมเนียมการศึกษา', 'payment', 'student', '2027-04-01', '2027-04-30', 7, null],
            ['สอบกลางภาค', 'exam', 'all', '2027-04-19', '2027-04-23', 10, null],
            ['สอบปลายภาค', 'exam', 'all', '2027-05-17', '2027-05-21', 10, null],
            ['อนุมัติผลการเรียน', 'grade', 'all', '2027-06-24', '2027-06-24', 3, null],
        ],
    ];
    return $presets[$semester] ?? [];
}

function get_term_events(int $termId, string $audience = 'all'): array {
    ensure_academic_events_schema();
    $sql = 'SELECT * FROM core_academic_term_events WHERE term_id = ?';
    $params = [$termId];
    if ($audience === 'personnel' || $audience === 'student') {
        $sql .= ' AND target_audience IN ("all", ?)';
        $params[] = $audience;
    }
    $sql .= ' ORDER BY start_date ASC, end_date ASC, id ASC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $today = strtotime(date('Y-m-d'));
    foreach ($rows as &$r) {
        $s = strtotime($r['start_date']);
        $e = strtotime($r['end_date']);
        $notifyDays = (int)$r['notify_days_before'];

        if ($today > $e) {
            $r['status'] = 'past'; $r['status_label'] = 'ผ่านไปแล้ว'; $r['status_badge'] = 'secondary';
        } elseif ($today >= $s && $today <= $e) {
            $left = (int)round(($e - $today) / 86400);
            $r['status'] = 'ongoing';
            $r['status_label'] = $left === 0 ? 'วันสุดท้ายวันนี้!' : "กำลังดำเนินการ (เหลือ {$left} วัน)";
            $r['status_badge'] = 'danger';
        } else {
            $until = (int)round(($s - $today) / 86400);
            if ($until <= $notifyDays) {
                $r['status'] = 'soon'; $r['status_label'] = "อีก {$until} วัน"; $r['status_badge'] = 'warning text-dark';
            } else {
                $r['status'] = 'upcoming'; $r['status_label'] = "อีก {$until} วัน"; $r['status_badge'] = 'light text-dark border';
            }
        }
        $r['date_range_be'] = ($r['start_date'] === $r['end_date'])
            ? ae_format_be_date($r['start_date'])
            : ae_format_be_date($r['start_date']) . ' ถึง ' . ae_format_be_date($r['end_date']);
    }
    unset($r);
    return $rows;
}

function format_semester_name(int $semester, bool $short = false): string {
    if ($short) {
        return match ($semester) { 1 => 'เทอม 1', 2 => 'เทอม 2', 3 => 'เทอม 3 (ฤดูร้อน)', default => "เทอม $semester" };
    }
    return match ($semester) { 1 => 'ภาคเรียนที่ 1', 2 => 'ภาคเรียนที่ 2', 3 => 'ภาคเรียนที่ 3 (ฤดูร้อน)', default => "ภาคเรียนที่ $semester" };
}

function enrich_academic_term(array $term, ?string $refDate = null, int $nearStartDays = 14, int $nearEndDays = 15): array {
    $todayStr = $refDate ?: date('Y-m-d');
    $today = new DateTimeImmutable($todayStr);
    $start = new DateTimeImmutable($term['start_date']);
    $end   = new DateTimeImmutable($term['end_date']);
    $sem = (int)$term['semester'];
    $yr  = (string)$term['academic_year'];
    $totalDays = max(1, (int)$start->diff($end)->days + 1);
    $phase = 'ongoing'; $phaseLabel = 'กำลังดำเนินการ'; $phaseBadge = 'success';
    $daysUntilStart = 0; $daysRemaining = 0; $daysAfterEnd = 0;
    $progressPercent = 0.0; $isNearStart = false; $isNearEnd = false;

    if ($today < $start) {
        $phase = 'upcoming'; $daysUntilStart = (int)$today->diff($start)->days;
        $isNearStart = ($daysUntilStart <= $nearStartDays);
        $phaseLabel = $isNearStart ? "ใกล้เปิดเทอม (อีก {$daysUntilStart} วัน)" : "กำหนดล่วงหน้า (อีก {$daysUntilStart} วัน)";
        $phaseBadge = $isNearStart ? 'info text-dark' : 'secondary';
        $daysRemaining = $totalDays; $progressPercent = 0.0;
    } elseif ($today > $end) {
        $phase = 'ended'; $daysAfterEnd = (int)$end->diff($today)->days;
        $phaseLabel = 'สิ้นสุดภาคเรียนแล้ว'; $phaseBadge = 'dark';
        $daysRemaining = 0; $progressPercent = 100.0;
    } else {
        $phase = 'ongoing';
        $daysRemaining = (int)$today->diff($end)->days;
        $elapsedDays = (int)$start->diff($today)->days + 1;
        $progressPercent = min(100.0, max(0.0, round(($elapsedDays / $totalDays) * 100, 1)));
        $isNearEnd = ($daysRemaining <= $nearEndDays);
        if ($isNearEnd) {
            $phaseLabel = ($daysRemaining === 0) ? 'วันสุดท้ายของภาคเรียน' : "ใกล้ปิดเทอม (เหลือ {$daysRemaining} วัน)";
            $phaseBadge = 'warning text-dark';
        } else {
            $phaseLabel = "กำลังเปิดเรียน (เหลือ {$daysRemaining} วัน)";
            $phaseBadge = 'success';
        }
    }
    $term['term_code'] = "{$sem}/{$yr}";
    $term['term_label'] = format_semester_name($sem) . " ปีการศึกษา {$yr}";
    $term['term_short_label'] = format_semester_name($sem, true) . "/{$yr}";
    $term['start_date_thai'] = format_thai_date($term['start_date']);
    $term['end_date_thai'] = format_thai_date($term['end_date']);
    $term['phase'] = $phase;
    $term['phase_label'] = $phaseLabel;
    $term['phase_badge'] = $phaseBadge;
    $term['total_days'] = $totalDays;
    $term['days_until_start'] = $daysUntilStart;
    $term['days_remaining'] = $daysRemaining;
    $term['days_after_end'] = $daysAfterEnd;
    $term['progress_percent'] = $progressPercent;
    $term['is_near_start'] = $isNearStart;
    $term['is_near_end'] = $isNearEnd;
    return $term;
}

function get_current_term(): ?array {
    ensure_academic_terms_schema();
    try {
        $stmt = db()->query("SELECT * FROM core_academic_terms WHERE deleted_at IS NULL AND is_active = 1 AND is_current = 1 ORDER BY academic_year DESC, semester DESC LIMIT 1");
        $row = $stmt->fetch();
        if (!$row) {
            $today = date('Y-m-d');
            $stmt = db()->prepare("SELECT * FROM core_academic_terms WHERE deleted_at IS NULL AND is_active = 1 AND start_date <= ? AND end_date >= ? ORDER BY start_date ASC LIMIT 1");
            $stmt->execute([$today, $today]);
            $row = $stmt->fetch();
        }
        if (!$row) {
            $stmt = db()->query("SELECT * FROM core_academic_terms WHERE deleted_at IS NULL AND is_active = 1 ORDER BY end_date DESC LIMIT 1");
            $row = $stmt->fetch();
        }
        return $row ? enrich_academic_term($row) : null;
    } catch (Throwable $e) { return null; }
}

function get_upcoming_terms(int $limit = 5): array {
    ensure_academic_terms_schema();
    try {
        $today = date('Y-m-d');
        $stmt = db()->prepare("SELECT * FROM core_academic_terms WHERE deleted_at IS NULL AND is_active = 1 AND start_date > ? ORDER BY start_date ASC LIMIT " . max(1,(int)$limit));
        $stmt->execute([$today]);
        return array_map(fn($r) => enrich_academic_term($r, $today), $stmt->fetchAll());
    } catch (Throwable $e) { return []; }
}

function get_term_notifications(int $nearStartDays = 14, int $nearEndDays = 15): array {
    ensure_academic_terms_schema();
    $alerts = [];
    try {
        $today = date('Y-m-d');
        $stmt = db()->query("SELECT * FROM core_academic_terms WHERE deleted_at IS NULL AND is_active = 1 ORDER BY start_date ASC");
        $allTerms = $stmt->fetchAll();
        if (empty($allTerms)) {
            $alerts[] = ['type'=>'warning','icon'=>'bi-calendar-plus','title'=>'ยังไม่ได้กำหนดปีการศึกษา','message'=>'กรุณาเพิ่มข้อมูลปีการศึกษาและวันเริ่มต้น–สิ้นสุดภาคเรียน'];
            return $alerts;
        }
        $enriched = array_map(fn($t) => enrich_academic_term($t, $today, $nearStartDays, $nearEndDays), $allTerms);
        foreach ($enriched as $t) {
            if ($t['phase'] === 'upcoming' && $t['is_near_start']) {
                $alerts[] = ['type'=>'info','icon'=>'bi-alarm','title'=>"ใกล้เปิดเทอม ({$t['term_label']})",'message'=>"เปิด {$t['start_date_thai']} — อีก {$t['days_until_start']} วัน"];
            } elseif ($t['phase'] === 'ongoing' && $t['is_near_end']) {
                $alerts[] = ['type'=>'warning','icon'=>'bi-hourglass-bottom','title'=>"ใกล้ปิดเทอม ({$t['term_label']})",'message'=>"เหลือ {$t['days_remaining']} วัน"];
            }
        }
        return $alerts;
    } catch (Throwable $e) { return []; }
}

function render_academic_timeline_widget(string $audience = 'student'): void {
    ensure_academic_events_schema();
    $currTerm = get_current_term();
    if (!$currTerm) return;
    $events = get_term_events((int)$currTerm['id'], $audience);
    if (empty($events)) return;
    $alerts = array_values(array_filter($events, fn($ev) => in_array($ev['status'], ['ongoing', 'soon'], true)));
    $accent = ($audience === 'personnel') ? 'success' : 'primary';
    ?>
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-0 text-<?= $accent ?>"><i class="bi bi-calendar2-week"></i> ปฏิทินและกำหนดการวิชาการ</h5>
                <small class="text-muted"><?= e($currTerm['term_label']) ?> (<?= e($currTerm['start_date_thai']) ?> – <?= e($currTerm['end_date_thai']) ?>)</small>
            </div>
            <span class="badge bg-<?= e($currTerm['phase_badge']) ?>"><?= e($currTerm['phase_label']) ?></span>
        </div>
        <div class="card-body p-4">
            <?php if (!empty($alerts)): ?>
                <div class="alert alert-warning mb-4">
                    <div class="fw-bold mb-2"><i class="bi bi-bell-fill text-danger"></i> แจ้งเตือนกำหนดการ</div>
                    <ul class="mb-0 ps-3 small">
                        <?php foreach ($alerts as $al): ?>
                            <li class="mb-1"><strong><?= e($al['title']) ?></strong> <span class="text-muted">(<?= e($al['date_range_be']) ?>)</span> <span class="badge bg-<?= e($al['status_badge']) ?>"><?= e($al['status_label']) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div style="position: relative; padding-left: 1.75rem;">
                <div style="position: absolute; left: .55rem; top: .25rem; bottom: .25rem; width: 2px; background: #dee2e6;"></div>
                <?php foreach ($events as $ev):
                    $meta = ae_category_meta($ev['category']);
                    $dotClass = match ($ev['status']) {
                        'ongoing' => 'bg-danger', 'soon' => 'bg-warning', 'past' => 'bg-secondary', default => 'bg-' . $meta['color'],
                    };
                ?>
                    <div style="position: relative; padding-bottom: 1rem; <?= $ev['status']==='past'?'opacity:.55':'' ?>">
                        <span style="position:absolute; left:-1.52rem; top:.25rem; width:.85rem; height:.85rem; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 2px #dee2e6;" class="<?= $dotClass ?>"></span>
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-semibold <?= $ev['status']==='ongoing'?'text-danger':'' ?>">
                                    <i class="bi <?= e($meta['icon']) ?> text-<?= e($meta['color']) ?> me-1"></i><?= e($ev['title']) ?>
                                </div>
                                <div class="small text-muted"><i class="bi bi-clock"></i> <?= e($ev['date_range_be']) ?></div>
                            </div>
                            <span class="badge bg-<?= e($ev['status_badge']) ?>"><?= e($ev['status_label']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
}