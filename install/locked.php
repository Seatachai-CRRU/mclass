<?php
// Already installed lock page
?>
<div class="installer-card-header">
    <h5 class="mb-0 fw-bold text-success"><i class="bi bi-lock-fill text-warning me-1"></i> ระบบได้รับการติดตั้งแล้ว</h5>
</div>
<div class="installer-card-body">
    <div class="text-center mb-4">
        <div style="font-size: 4rem;">🔒</div>
        <h5 class="fw-bold mt-3">MClass ได้รับการติดตั้งเรียบร้อยแล้ว</h5>
        <p class="text-muted mb-0">ระบบตรวจพบไฟล์ <code>config/config.php</code> หรือ lock file อยู่แล้ว</p>
    </div>

    <div class="alert alert-success">
        <i class="bi bi-check-circle-fill"></i>
        <strong>พร้อมใช้งาน:</strong>
        <a href="../index.php" class="alert-link">เปิดระบบ MClass</a>
    </div>

    <hr class="my-4">

    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <strong>ต้องการติดตั้งใหม่?</strong><br>
        <small>การปลดล็อคจะลบ <code>config/config.php</code> และ lock file — แต่ข้อมูลใน DB จะยังอยู่</small>
    </div>

    <form method="post" action="?step=unlock" onsubmit="return confirm('ยืนยันปลดล็อค?\n\nการกระทำนี้จะ:\n- ลบ config/config.php\n- ลบ install/.locked\n\nข้อมูลใน DB จะไม่ถูกลบ')">
        <input type="hidden" name="csrf" value="<?= inst_h(inst_csrf()) ?>">
        <div class="mb-3">
            <label class="form-label fw-semibold">พิมพ์คำยืนยัน: <code class="text-danger">UNLOCK MCLASS</code></label>
            <input type="text" name="confirm_word" class="form-control" required autocomplete="off" placeholder="พิมพ์ให้ตรงเป๊ะ">
        </div>
        <button type="submit" class="btn btn-warning w-100">
            <i class="bi bi-unlock"></i> ปลดล็อคและเริ่มติดตั้งใหม่
        </button>
    </form>
</div>