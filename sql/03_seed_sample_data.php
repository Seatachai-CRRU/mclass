<?php
// ============================================================
// MClass - Sample Data Seeder (Personnels + Students)
// ============================================================
// CLI: php sql/03_seed_sample_data.php
// Web: /mclass/sql/03_seed_sample_data.php (ต้อง login admin)
// ============================================================

require_once __DIR__ . '/../includes/bootstrap.php';

$isCli = (php_sapi_name() === 'cli');
if (!$isCli) {
    if (!current_admin()) { http_response_code(403); exit('ต้อง login admin ก่อน'); }
    header('Content-Type: text/plain; charset=utf-8');
}

echo "=== MClass Data Seeder ===\n\n";

// ตรวจ idempotency
$cntP = (int)db()->query("SELECT COUNT(*) FROM core_personnels")->fetchColumn();
$cntS = (int)db()->query("SELECT COUNT(*) FROM core_students")->fetchColumn();

if ($cntP > 0 || $cntS > 0) {
    echo "⚠️  พบข้อมูลอยู่แล้ว (personnels=$cntP, students=$cntS)\n";
    echo "   ถ้าต้องการเพิ่มซ้ำ ให้ลบข้อมูลก่อน หรือใช้ admin/students.php เพิ่มทีละคน\n";
    exit(0);
}

// ดึง faculty/program/branch
$faculty = db()->query("SELECT id FROM core_faculties LIMIT 1")->fetchColumn();
$program = db()->query("SELECT id FROM core_programs LIMIT 1")->fetchColumn();
$branches = db()->query("SELECT id FROM core_branches ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);

if (!$faculty || !$program || empty($branches)) {
    echo "❌ ไม่พบ faculty/program/branch — กรุณารัน 01_schema.sql ก่อน\n";
    exit(1);
}
echo "✓ Faculty ID: $faculty, Program ID: $program, Branches: " . implode(',', $branches) . "\n\n";

// Prefix lookup
$prefixes = db()->query("SELECT id, prefix_name FROM core_prefixes")->fetchAll();
$prefixMap = [];
foreach ($prefixes as $p) $prefixMap[$p['prefix_name']] = (int)$p['id'];

// ============================================================
// 1) PERSONNELS (5 คน)
// ============================================================
$personnels = [
    ['100000001', 'teacher', 'นาย', 'สมชาย', 'ใจดี', 'somchai@mclass.local', '0811111111', 'อาจารย์ผู้สอน'],
    ['100000002', 'teacher', 'นางสาว', 'สมหญิง', 'รักเรียน', 'somying@mclass.local', '0822222222', 'ประธานโปรแกรมวิชา'],
    ['100000003', 'teacher', 'นาย', 'วิชัย', 'ศรีสุข', 'wichai@mclass.local', '0833333333', 'อาจารย์ผู้สอน'],
    ['100000004', 'teacher', 'นาง', 'มานี', 'ดีงาม', 'manee@mclass.local', '0844444444', 'อาจารย์ผู้สอน'],
    ['100000005', 'staff', 'นาย', 'ประเสริฐ', 'มั่นคง', 'prasert@mclass.local', '0855555555', 'เจ้าหน้าที่ฝ่ายสนับสนุน'],
];

$insertP = db()->prepare("
    INSERT INTO core_personnels
    (personnel_code, personnel_type, prefix_id, first_name, last_name, email, phone,
     password_hash, password_hint, faculty_id, program_id, branch_id, position)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

foreach ($personnels as $p) {
    [$code, $type, $prefix, $first, $last, $email, $phone, $position] = $p;
    $hash = password_hash($phone, PASSWORD_BCRYPT);
    $hint = substr($phone, 0, 2) . str_repeat('*', 8);
    $insertP->execute([
        $code, $type, $prefixMap[$prefix] ?? null, $first, $last, $email, $phone,
        $hash, $hint, $faculty, $program, $branches[0], $position
    ]);
    echo "✓ เพิ่ม $type: $first $last ($email) — pw: $phone\n";
}

echo "\n";

// ============================================================
// 2) STUDENTS (20 คน)
// ============================================================
$studentNames = [
    ['นาย', 'ธนกร', 'วงศ์ไทย'],
    ['นางสาว', 'พิมพ์ชนก', 'แสงทอง'],
    ['นาย', 'กิตติศักดิ์', 'ใจกล้า'],
    ['นางสาว', 'ณัฐริกา', 'มณีรัตน์'],
    ['นาย', 'ปวีณ', 'ศรีสมบัติ'],
    ['นางสาว', 'สุภัทรา', 'รุ่งเรือง'],
    ['นาย', 'วีระ', 'ทองดี'],
    ['นางสาว', 'ศิริพร', 'บุญมา'],
    ['นาย', 'อภิสิทธิ์', 'แสงจันทร์'],
    ['นางสาว', 'กมลชนก', 'ดีเลิศ'],
    ['นาย', 'ธีรภัทร์', 'เจริญสุข'],
    ['นางสาว', 'อารียา', 'พูลสวัสดิ์'],
    ['นาย', 'ชัยวัฒน์', 'มั่นคง'],
    ['นางสาว', 'รุ่งนภา', 'สิทธิโชค'],
    ['นาย', 'สรวิศ', 'ทองอ่อน'],
    ['นางสาว', 'เบญจวรรณ', 'ศรีทอง'],
    ['นาย', 'ปัณณธร', 'แก้วมณี'],
    ['นางสาว', 'ภัทราวดี', 'วิเศษ'],
    ['นาย', 'สหรัฐ', 'โชคดี'],
    ['นางสาว', 'อรพรรณ', 'ไพศาล'],
];

$insertS = db()->prepare("
    INSERT INTO core_students
    (student_code, prefix_id, first_name, last_name, email, phone,
     password_hash, password_hint, faculty_id, program_id, branch_id, study_type)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$baseCode = 691760001;
foreach ($studentNames as $i => $sn) {
    [$prefix, $first, $last] = $sn;
    $code = (string)($baseCode + $i);
    $email = $code . get_setting('email_domain', '@crru.ac.th');
    $phone = '0123456789';
    $hash = password_hash($code, PASSWORD_BCRYPT);
    $hint = substr($code, 0, 2) . str_repeat('*', 10);
    $branch = $branches[$i % count($branches)];
    $studyType = ($i % 3 === 0) ? 'weekend' : 'weekday';

    $insertS->execute([
        $code, $prefixMap[$prefix] ?? null, $first, $last, $email, $phone,
        $hash, $hint, $faculty, $program, $branch, $studyType
    ]);
    echo "✓ เพิ่ม student: $first $last ($email) — pw: $code\n";
}

echo "\n=== เสร็จสิ้น ===\n";
echo "Personnels: " . db()->query("SELECT COUNT(*) FROM core_personnels")->fetchColumn() . "\n";
echo "Students: " . db()->query("SELECT COUNT(*) FROM core_students")->fetchColumn() . "\n";