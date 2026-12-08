<?php
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!inst_check_csrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid CSRF token';
    } else {
        $host = trim($_POST['db_host'] ?? 'localhost');
        $name = trim($_POST['db_name'] ?? '');
        $user = trim($_POST['db_user'] ?? '');
        $pass = $_POST['db_pass'] ?? '';

        if ($name === '' || $user === '') {
            $errors[] = 'กรุณากรอกชื่อฐานข้อมูลและ username';
        } else {
            try {
                // ทดสอบเชื่อมต่อ MySQL ก่อน
                $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);

                // ตรวจว่ามี DB หรือยัง
                $stmt = $pdo->prepare("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?");
                $stmt->execute([$name]);
                $dbExists = (bool)$stmt->fetch();

                if (!$dbExists) {
                    // สร้าง DB
                    $pdo->exec("CREATE DATABASE `" . str_replace('`', '``', $name) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    inst_log("Created database: $name");
                }

                // ทดสอบเชื่อมต่อ DB ที่สร้าง
                $testPdo = inst_db_connect($host, $name, $user, $pass);

                // เก็บ config ใน session
                $_SESSION['inst_db'] = [
                    'host' => $host,
                    'name' => $name,
                    'user' => $user,
                    'pass' => $pass,
                ];
                inst_mark_completed('2');
                inst_log("DB connected: $user@$host/$name");

                header('Location: index.php?step=3');
                exit;
            } catch (PDOException $e) {
                $errors[] = 'เชื่อมต่อฐานข้อมูลไม่สำเร็จ: ' . $e->getMessage();
                inst_log('DB error: ' . $e->getMessage());
            }
        }
    }
}
?>
<div class="installer-card-header">
    <h5 class="mb-0 fw-bold"><i class="bi bi-2-circle-fill text-primary me-1"></i> ขั้นที่ 2: ฐานข้อมูล</h5>
</div>
<div class="installer-card-body">
    <p class="text-muted mb-4">กรอกข้อมูลการเชื่อมต่อฐานข้อมูล MySQL/MariaDB</p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $e): ?><div><?= inst_h($e) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf" value="<?= inst_h(inst_csrf()) ?>">

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label fw-semibold">DB Host</label>
                <input type="text" name="db_host" class="form-control" required value="<?= inst_h($_POST['db_host'] ?? 'localhost') ?>">
                <div class="form-text">ปกติใช้ <code>localhost</code></div>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">DB Name</label>
                <input type="text" name="db_name" class="form-control" required value="<?= inst_h($_POST['db_name'] ?? 'mclass_db') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">DB User</label>
                <input type="text" name="db_user" class="form-control" required value="<?= inst_h($_POST['db_user'] ?? 'root') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">DB Password</label>
                <input type="password" name="db_pass" class="form-control" value="<?= inst_h($_POST['db_pass'] ?? '') ?>">
                <div class="form-text">XAMPP default = ไม่ต้องใส่</div>
            </div>
        </div>

        <div class="alert alert-info small mt-4">
            <i class="bi bi-info-circle"></i> ระบบจะสร้างฐานข้อมูลให้อัตโนมัติ ถ้ายังไม่มี
        </div>

        <div class="d-flex justify-content-between mt-4">
            <a href="?step=1" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> ย้อนกลับ</a>
            <button type="submit" class="btn btn-primary">ทดสอบและบันทึก <i class="bi bi-arrow-right"></i></button>
        </div>
    </form>
</div>