<?php
// ============================================================
// MClass - Shared Profile Component
// ------------------------------------------------------------
// ใช้ร่วมกับ admin/personnel/student
// ต้อง set ตัวแปรก่อน require:
//   $profileUser    = array (ข้อมูล user ปัจจุบัน)
//   $profileType    = 'admin' | 'personnel' | 'student'
//   $profileTable   = 'admins' | 'core_personnels' | 'core_students'
//   $profileCodeCol = 'email' | 'personnel_code' | 'student_code'
//   $profileHeader  = 'header.php' | 'personnel_header.php' | 'student_header.php'
//   $profileFooter  = 'footer.php' | 'personnel_footer.php' | 'student_footer.php'
//   $profileLoginUrl= '/admin/login.php' | ...
//   $pageTitle      = 'ข้อมูลส่วนตัว'
// ============================================================

// ---------- จัดการ POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash('error', 'Invalid CSRF token.');
        redirect('/' . ($profileType === 'admin' ? 'admin' : $profileType) . '/profile.php');
    }

    $action = $_POST['action'] ?? '';

    // ===== 1) อัปเดตข้อมูลส่วนตัว =====
    if ($action === 'update_info') {
        $email      = trim($_POST['email'] ?? '');
        $firstName  = trim($_POST['first_name'] ?? '');
        $lastName   = trim($_POST['last_name'] ?? '');
        $phone      = trim($_POST['phone'] ?? '');
        $lineId     = trim($_POST['line_id'] ?? '');
        $facebookId = trim($_POST['facebook_id'] ?? '');
        $wechatId   = trim($_POST['wechat_id'] ?? '');

        if ($email === '' || $firstName === '') {
            flash('error', 'กรุณากรอก Email และชื่อให้ครบ');
            redirect('/' . ($profileType === 'admin' ? 'admin' : $profileType) . '/profile.php');
        }

        // ตรวจ email ซ้ำ (ยกเว้นตัวเอง)
        $stmtCheck = db()->prepare("SELECT id FROM $profileTable WHERE email = ? AND id != ? LIMIT 1");
        $stmtCheck->execute([$email, $profileUser['id']]);
        if ($stmtCheck->fetch()) {
            flash('error', 'Email นี้ถูกใช้งานแล้ว');
            redirect('/' . ($profileType === 'admin' ? 'admin' : $profileType) . '/profile.php');
        }

        // อัปเดตข้อมูล
        if ($profileType === 'admin') {
            db()->prepare("UPDATE admins SET email=?, first_name=?, last_name=?, phone=?, line_id=?, facebook_id=?, wechat_id=? WHERE id=?")
                ->execute([$email, $firstName, $lastName, $phone, $lineId, $facebookId, $wechatId, $profileUser['id']]);
            $_SESSION['admin_name']  = trim($firstName . ' ' . $lastName);
            $_SESSION['admin_email'] = $email;
        } elseif ($profileType === 'personnel') {
            db()->prepare("UPDATE core_personnels SET email=?, first_name=?, last_name=?, phone=?, line_id=? WHERE id=?")
                ->execute([$email, $firstName, $lastName, $phone, $lineId, $profileUser['id']]);
        } else {
            db()->prepare("UPDATE core_students SET email=?, first_name=?, last_name=?, phone=? WHERE id=?")
                ->execute([$email, $firstName, $lastName, $phone, $profileUser['id']]);
        }

        // อัปโหลดรูป (ถ้ามี)
        if (!empty($_FILES['profile_image']['name'])) {
            $targetDir = UPLOAD_PATH . '/profiles/' . $profileType;
            if (!is_dir($targetDir)) mkdir($targetDir, 0775, true);

            $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png'], true) && $_FILES['profile_image']['size'] <= 2*1024*1024) {
                $newName = $profileType . '_' . $profileUser['id'] . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $targetFile = $targetDir . '/' . $newName;
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $targetFile)) {
                    $relPath = 'assets/uploads/profiles/' . $profileType . '/' . $newName;
                    // ลบรูปเก่า
                    if (!empty($profileUser['profile_image'])) {
                        $old = BASE_PATH . '/' . $profileUser['profile_image'];
                        if (is_file($old)) @unlink($old);
                    }
                    db()->prepare("UPDATE $profileTable SET profile_image=? WHERE id=?")->execute([$relPath, $profileUser['id']]);
                }
            } else {
                flash('error', 'รูปต้องเป็น jpg/png และไม่เกิน 2MB');
            }
        }

        if ($profileType === 'admin') log_action('update_profile', (int)$profileUser['id']);
        flash('success', 'อัปเดตข้อมูลเรียบร้อยแล้ว');
        redirect('/' . ($profileType === 'admin' ? 'admin' : $profileType) . '/profile.php');
    }

    // ===== 2) เปลี่ยนรหัสผ่าน =====
    if ($action === 'change_password') {
        $newPass = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (strlen($newPass) < 8) {
            flash('error', 'รหัสใหม่ต้องมีอย่างน้อย 8 ตัวอักษร');
            redirect('/' . ($profileType === 'admin' ? 'admin' : $profileType) . '/profile.php');
        }
        if ($newPass !== $confirm) {
            flash('error', 'รหัสใหม่และการยืนยันไม่ตรงกัน');
            redirect('/' . ($profileType === 'admin' ? 'admin' : $profileType) . '/profile.php');
        }

        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $pwCol = ($profileType === 'admin') ? 'password' : 'password_hash';
        db()->prepare("UPDATE $profileTable SET $pwCol = ? WHERE id = ?")->execute([$hash, $profileUser['id']]);

        if ($profileType === 'admin') log_action('change_password', (int)$profileUser['id']);
        flash('success', 'เปลี่ยนรหัสผ่านเรียบร้อยแล้ว');
        redirect('/' . ($profileType === 'admin' ? 'admin' : $profileType) . '/profile.php');
    }
}

// ---------- ค่าเริ่มต้นสำหรับแสดงผล ----------
$profileUser = current_admin() ?: current_personnel() ?: current_student();
if (!$profileUser) redirect($profileLoginUrl ?? '/login.php');

$profileImg = $profileUser['profile_image'] ?? null;
$profileImgUrl = $profileImg
    ? BASE_URL . '/' . ltrim($profileImg, '/')
    : 'https://ui-avatars.com/api/?name=' . urlencode(($profileUser['first_name'] ?? 'U') . ' ' . ($profileUser['last_name'] ?? '')) . '&size=200&background=e7f1ff&color=0d6efd';

require_once __DIR__ . '/' . $profileHeader;
?>

<div class="row g-4">
    <!-- คอลัมน์ซ้าย: ข้อมูลส่วนตัว -->
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-4"><i class="bi bi-person-lines-fill"></i> ข้อมูลส่วนตัว</h5>

                <!-- รูปโปรไฟล์ -->
                <div class="text-center mb-4">
                    <img id="profilePreview" src="<?= e($profileImgUrl) ?>" alt="Profile"
                         class="rounded-circle border shadow-sm"
                         style="width:120px; height:120px; object-fit:cover;">
                    <div class="small text-muted mt-2">
                        <?php if (!empty($profileUser['personnel_code'] ?? null)): ?>
                            รหัส: <strong><?= e($profileUser['personnel_code']) ?></strong>
                        <?php elseif (!empty($profileUser['student_code'] ?? null)): ?>
                            รหัส: <strong><?= e($profileUser['student_code']) ?></strong>
                        <?php endif; ?>
                    </div>
                </div>

                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update_info">

                    <div class="mb-3">
                        <label class="form-label">อัปโหลดรูปโปรไฟล์ใหม่ (jpg/png ≤ 2MB)</label>
                        <input type="file" name="profile_image" class="form-control form-control-sm" accept="image/jpeg,image/png"
                               onchange="previewImage(this)">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" required value="<?= e($profileUser['email']) ?>">
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">ชื่อ *</label>
                            <input type="text" name="first_name" class="form-control" required value="<?= e($profileUser['first_name']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">นามสกุล</label>
                            <input type="text" name="last_name" class="form-control" value="<?= e($profileUser['last_name']) ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">เบอร์โทร</label>
                        <input type="text" name="phone" class="form-control" value="<?= e($profileUser['phone'] ?? '') ?>">
                    </div>

                    <?php if ($profileType === 'admin'): ?>
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label class="form-label">LINE ID</label>
                                <input type="text" name="line_id" class="form-control" value="<?= e($profileUser['line_id'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Facebook ID</label>
                                <input type="text" name="facebook_id" class="form-control" value="<?= e($profileUser['facebook_id'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">WeChat</label>
                                <input type="text" name="wechat_id" class="form-control" value="<?= e($profileUser['wechat_id'] ?? '') ?>">
                            </div>
                        </div>
                    <?php elseif ($profileType === 'personnel'): ?>
                        <div class="mb-4">
                            <label class="form-label">LINE ID</label>
                            <input type="text" name="line_id" class="form-control" value="<?= e($profileUser['line_id'] ?? '') ?>">
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> บันทึกข้อมูล</button>
                </form>
            </div>
        </div>
    </div>

    <!-- คอลัมน์ขวา: เปลี่ยนรหัสผ่าน -->
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-4"><i class="bi bi-shield-lock"></i> เปลี่ยนรหัสผ่าน</h5>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="change_password">

                    <div class="mb-3">
                        <label class="form-label">รหัสผ่านใหม่ (อย่างน้อย 8 ตัวอักษร)</label>
                        <div class="input-group">
                            <input type="password" name="new_password" id="new_password" class="form-control" required minlength="8">
                            <button type="button" class="btn btn-outline-secondary toggle-pw" data-target="new_password"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">ยืนยันรหัสผ่านใหม่</label>
                        <div class="input-group">
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="8">
                            <button type="button" class="btn btn-outline-secondary toggle-pw" data-target="confirm_password"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-danger w-100"><i class="bi bi-key"></i> เปลี่ยนรหัสผ่าน</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => document.getElementById('profilePreview').src = e.target.result;
        reader.readAsDataURL(input.files[0]);
    }
}
document.querySelectorAll('.toggle-pw').forEach(btn => btn.addEventListener('click', function() {
    const inp = document.getElementById(this.dataset.target);
    const i = this.querySelector('i');
    inp.type = inp.type === 'password' ? 'text' : 'password';
    i.classList.toggle('bi-eye'); i.classList.toggle('bi-eye-slash');
}));
</script>

<?php require_once __DIR__ . '/' . $profileFooter; ?>