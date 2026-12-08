<?php
require_once __DIR__ . '/includes/bootstrap.php';
$siteName = get_setting('site_name', APP_NAME);
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Browser ไม่รองรับ - <?= e($siteName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sarabun', Tahoma, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .unsupported-card { max-width: 600px; width: 100%; background: #fff; border-radius: 16px; padding: 40px; box-shadow: 0 20px 60px rgba(0,0,0,0.2); text-align: center; }
        .icon-warning { font-size: 5rem; color: #dc3545; margin-bottom: 20px; }
        .browser-btn { display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: transform 0.15s; margin: 6px; }
        .browser-btn:hover { transform: translateY(-2px); }
        .btn-chrome { background: #4285f4; color: #fff; }
        .btn-edge { background: #0078d4; color: #fff; }
        .btn-firefox { background: #ff7139; color: #fff; }
        .btn-safari { background: #006cff; color: #fff; }
    </style>
</head>
<body>
    <div class="unsupported-card">
        <div class="icon-warning">
            <i class="bi bi-exclamation-triangle-fill"></i>
        </div>
        <h2 class="fw-bold mb-3" style="color: #333;">Browser ของคุณไม่รองรับ</h2>
        <p class="text-muted mb-4">
            ขออภัย ระบบ <strong><?= e($siteName) ?></strong> ใช้เทคโนโลยีสมัยใหม่ (Bootstrap 5, CSS Grid, Flexbox)<br>
            ซึ่ง <strong>Internet Explorer (IE)</strong> ไม่รองรับ<br><br>
            กรุณาเปลี่ยนไปใช้ Browser เหล่านี้แทน:
        </p>

        <div class="d-flex flex-wrap justify-content-center mb-4">
            <a href="https://www.google.com/chrome/" target="_blank" class="browser-btn btn-chrome">
                <i class="bi bi-browser-chrome"></i> Google Chrome
            </a>
            <a href="https://www.microsoft.com/edge" target="_blank" class="browser-btn btn-edge">
                <i class="bi bi-microsoft"></i> Microsoft Edge
            </a>
            <a href="https://www.mozilla.org/firefox/" target="_blank" class="browser-btn btn-firefox">
                <i class="bi bi-firefox"></i> Firefox
            </a>
            <a href="https://www.apple.com/safari/" target="_blank" class="browser-btn btn-safari">
                <i class="bi bi-safari"></i> Safari
            </a>
        </div>

        <div class="alert alert-info small text-start">
            <i class="bi bi-info-circle-fill me-1"></i>
            <strong>ทำไมต้องเปลี่ยน?</strong><br>
            Internet Explorer หยุดพัฒนาและไม่ได้รับการอัปเดตความปลอดภัยตั้งแต่ปี 2022<br>
            การใช้ IE อาจทำให้ข้อมูลของคุณไม่ปลอดภัย และระบบแสดงผลผิดพลาด
        </div>

        <p class="text-muted small mt-4 mb-0">
            ระบบแนะนำให้ใช้ <strong>Google Chrome</strong> หรือ <strong>Microsoft Edge</strong> เวอร์ชันล่าสุด
        </p>
    </div>
</body>
</html>