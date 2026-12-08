<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (current_personnel()) redirect('/personnel/dashboard.php');

$hideLayout = true;
$pageTitle  = 'เข้าสู่ระบบ (อาจารย์/เจ้าหน้าที่)';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="mc-login-card">
    <h1 class="text-center mb-3"><i class="bi bi-person-workspace text-success"></i> บุคลากร</h1>
    <form method="post" action="personnel_process.php" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required autofocus autocomplete="username">
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <div class="input-group">
                <input type="password" name="password" id="password" class="form-control" required>
                <button type="button" class="btn btn-outline-secondary toggle-pw" data-target="password"><i class="bi bi-eye"></i></button>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Captcha</label>
            <div class="mc-captcha-wrap">
                <img id="captchaImg" src="<?= e(BASE_URL) ?>/captcha.php?ctx=user&t=<?= time() ?>"
                     alt="captcha" class="mc-captcha-img"
                     onclick="this.src='<?= e(BASE_URL) ?>/captcha.php?ctx=user&t='+Date.now()">
                <input type="text" name="captcha" class="form-control" required inputmode="numeric" pattern="[0-9]*" placeholder="ผลบวก" style="max-width:100px">
            </div>
        </div>
        <button type="submit" class="btn btn-success w-100 mb-3">เข้าสู่ระบบ</button>
        <div class="text-center"><a href="<?= e(BASE_URL) ?>/login.php" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> กลับหน้าหลัก</a></div>
    </form>
</div>
<script>
document.querySelectorAll('.toggle-pw').forEach(btn=>btn.addEventListener('click',function(){
    const inp=document.getElementById(this.dataset.target);
    const i=this.querySelector('i');
    inp.type = inp.type==='password'?'text':'password';
    i.classList.toggle('bi-eye'); i.classList.toggle('bi-eye-slash');
}));
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>