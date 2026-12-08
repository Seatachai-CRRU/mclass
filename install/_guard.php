<?php
// ============================================================
// MClass - Installer Guard (HTTP Basic Auth)
// ============================================================
// ต้อง login ก่อนเข้าถึง installer ทุกหน้า
// Credentials: ตั้งค่าได้ที่ INSTALL_USER / INSTALL_PASS ด้านล่าง
// ============================================================

// กำหนด credentials (เปลี่ยนได้ตามต้องการ)
const INSTALL_USER = 'admin';
const INSTALL_PASS = 'P@ssw0rd';

// Session เริ่มจาก _helpers.php แล้ว (session_name = MCLASS_INSTALL)
if (session_status() === PHP_SESSION_NONE) {
    session_name('MCLASS_INSTALL');
    session_start();
}

// ถ้า logout → ลบ session auth แล้ว redirect
if (isset($_GET['_logout'])) {
    unset($_SESSION['inst_auth']);
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

// ตรวจสอบว่า login แล้วหรือยัง
$isLoggedIn = !empty($_SESSION['inst_auth']) && $_SESSION['inst_auth'] === true;

if (!$isLoggedIn) {
    // ตรวจ HTTP Basic Auth header
    $user = $_SERVER['PHP_AUTH_USER'] ?? '';
    $pass = $_SERVER['PHP_AUTH_PW'] ?? '';

    // Fallback สำหรับ server ที่ไม่ส่ง PHP_AUTH_USER (FastCGI/CGI)
    if ($user === '' && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $auth = $_SERVER['HTTP_AUTHORIZATION'];
        if (stripos($auth, 'Basic ') === 0) {
            $decoded = base64_decode(substr($auth, 6));
            if ($decoded && strpos($decoded, ':') !== false) {
                [$user, $pass] = explode(':', $decoded, 2);
            }
        }
    }

    // ตรวจ credentials
    if ($user === INSTALL_USER && $pass === INSTALL_PASS) {
        // Login สำเร็จ
        $_SESSION['inst_auth'] = true;
        $_SESSION['inst_auth_time'] = time();
    } else {
        // Login ไม่สำเร็จ → แสดงหน้า login (HTTP 401)
        http_response_code(401);
        header('WWW-Authenticate: Basic realm="MClass Installer"');
        header('Content-Type: text/html; charset=utf-8');
        ?>
        <!doctype html>
        <html lang="th">
        <head>
            <meta charset="utf-8">
            <title>401 Unauthorized - MClass Installer</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
            <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
            <style>body { font-family: 'Sarabun', sans-serif; background: linear-gradient(135deg, #e0e7ff, #f5f7fa); min-height: 100vh; display: flex; align-items: center; justify-content: center; }</style>
        </head>
        <body>
            <div class="card shadow-lg border-0" style="max-width: 500px;">
                <div class="card-body p-5 text-center">
                    <div style="font-size: 4rem;">🔒</div>
                    <h4 class="fw-bold mt-3">ต้องเข้าสู่ระบบก่อน</h4>
                    <p class="text-muted mb-0">Installer นี้ต้องใช้ username/password เพื่อเข้าถึง</p>
                    <hr>
                    <p class="small text-muted mb-0">
                        กรุณา refresh หน้าเพื่อกรอก Basic Auth<br>
                        (หรือรัน <code>curl -u admin:P@ssw0rd</code>)
                    </p>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}