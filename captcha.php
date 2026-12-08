<?php
// MClass - SVG Captcha (ผลบวกเลข 0-9)
require_once __DIR__ . '/includes/bootstrap.php';

$ctx = (($_GET['ctx'] ?? 'admin') === 'user') ? 'user' : 'admin';

$num1 = random_int(0, 9);
$num2 = random_int(0, 9);
$answer = $num1 + $num2;

if ($ctx === 'user') {
    $_SESSION['user_captcha_answer'] = $answer;
    $_SESSION['user_captcha_time']   = time();
} else {
    $_SESSION['admin_captcha_answer'] = $answer;
    $_SESSION['admin_captcha_time']   = time();
}

$text      = $num1 . ' + ' . $num2 . ' = ?';
$fontSize  = 22;
$width     = 140;
$height    = 45;
$textColor = sprintf('#%06x', random_int(0, 0x666666));
$bgColor   = sprintf('#%06x', random_int(0xF0F0F0, 0xFFFFFF));
$angle     = random_int(-3, 3);
$noiseLines = [];
for ($i = 0; $i < 3; $i++) {
    $noiseLines[] = sprintf(
        '<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="%s" stroke-width="1" opacity="0.3"/>',
        random_int(0, $width), random_int(0, $height),
        random_int(0, $width), random_int(0, $height),
        sprintf('#%06x', random_int(0, 0xCCCCCC))
    );
}

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<svg xmlns="http://www.w3.org/2000/svg" width="<?= $width ?>" height="<?= $height ?>" viewBox="0 0 <?= $width ?> <?= $height ?>">
    <rect width="100%" height="100%" fill="<?= $bgColor ?>" rx="6"/>
    <?= implode('', $noiseLines) ?>
    <text x="<?= $width / 2 ?>" y="<?= $height / 2 + 8 ?>" text-anchor="middle"
          font-family="monospace, Courier New, monospace" font-size="<?= $fontSize ?>"
          font-weight="bold" fill="<?= $textColor ?>"
          transform="rotate(<?= $angle ?> <?= $width / 2 ?> <?= $height / 2 ?>)" letter-spacing="2"><?= htmlspecialchars($text, ENT_XML1, 'UTF-8') ?></text>
</svg>