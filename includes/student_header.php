<?php
// ============================================================
// MClass - Student Header (Dynamic Sidebar + Notification Bell)
// ============================================================
if (!defined('BASE_URL')) exit('student_header.php requires bootstrap.php');

$student = current_student();
if (!$student) redirect('/login/student.php');

$siteName   = get_setting('site_name', APP_NAME);
$themeColor = get_setting('theme_color', '#0d6efd');
$fontFamily = get_setting('font_family', 'Sarabun');
$pageTitle  = $pageTitle ?? 'Student Portal';
$profileImg = $student['profile_image'] ?? null;
$profileUrl = $profileImg ? BASE_URL . '/' . $profileImg : 'https://ui-avatars.com/api/?name=' . urlencode($student['first_name'] . ' ' . $student['last_name']) . '&background=0d6efd&color=fff';

if (!function_exists('get_sidebar_modules')) {
    require_once __DIR__ . '/module_helper.php';
}
if (!function_exists('render_notification_bell')) {
    require_once __DIR__ . '/notification_helper.php';
}
$sidebarModules = get_sidebar_modules('student');

$currentFile = basename($_SERVER['PHP_SELF']);
$isDashboardActive = $currentFile === 'dashboard.php';
$isProfileActive   = $currentFile === 'profile.php';

$hasDynamicMenu = !empty($sidebarModules);
$isModuleActive = false;
foreach ($sidebarModules as $sm) {
    foreach ($sm['menus'] as $menu) {
        if (basename(parse_url($menu['menu_url'], PHP_URL_PATH) ?: '') === $currentFile) {
            $isModuleActive = true;
            break 2;
        }
    }
}

$googleFont = 'Sarabun:wght@400;500;600;700';
if ($fontFamily === 'IBM Plex Sans Thai') $googleFont = 'IBM+Plex+Sans+Thai:wght@400;500;600;700';
if ($fontFamily === 'Noto Sans Thai')     $googleFont = 'Noto+Sans+Thai:wght@400;500;600;700';
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - <?= e($siteName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=<?= e($googleFont) ?>&display=swap" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
    <style>
        :root { --mc-primary: <?= e($themeColor) ?>; --mc-font: '<?= e($fontFamily) ?>', system-ui, sans-serif; }
        body { font-family: var(--mc-font); background-color: #f5f7fa; }

        .student-sidebar {
            position: fixed; top: 0; left: 0; width: 260px; height: 100vh;
            background: linear-gradient(180deg, #0d6efd 0%, #0a4dbf 100%);
            color: #fff; z-index: 1030; display: flex; flex-direction: column; overflow-y: auto;
            transition: transform 0.25s ease;
        }
        .student-sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.15); }
        .student-sidebar-header strong { color: #fff; font-size: 1.15rem; }
        .student-nav { padding: 12px 0; flex: 1; }
        .student-nav .nav-link {
            display: flex; align-items: center; gap: 10px;
            color: rgba(255,255,255,0.85); padding: 12px 24px;
            font-size: 0.95rem; border-left: 3px solid transparent;
            transition: all 0.15s; text-decoration: none;
        }
        .student-nav .nav-link:hover { background: rgba(255,255,255,0.1); color: #fff; }
        .student-nav .nav-link.active { background: rgba(255,255,255,0.15); color: #fff; border-left-color: #fff; }
        .student-nav .mc-chevron { font-size: 0.75rem; transition: transform 0.2s; margin-left: auto; }
        .student-nav .nav-link[aria-expanded="true"] .mc-chevron { transform: rotate(180deg); }
        .student-nav .nc-nav-sub { padding-left: 3rem !important; font-size: 0.9rem; }

        .student-topbar {
            position: fixed; top: 0; left: 260px; right: 0; height: 64px;
            background: #fff; border-bottom: 1px solid #e2e8f0;
            display: flex; align-items: center; padding: 0 24px;
            z-index: 1020; box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .student-main { margin-left: 260px; padding: 88px 24px 24px; min-height: 100vh; }
        .student-footer { margin-left: 260px; }

        @media (max-width: 991.98px) {
            .student-sidebar { transform: translateX(-100%); }
            .student-sidebar.open { transform: translateX(0); box-shadow: 4px 0 20px rgba(0,0,0,0.3); }
            .student-topbar { left: 0; }
            .student-main { margin-left: 0; }
            .student-footer { margin-left: 0; }
        }
    </style>
</head>
<body>

<aside class="student-sidebar" id="studentSidebar">
    <div class="student-sidebar-header">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-mortarboard-fill fs-4"></i>
            <strong><?= e($siteName) ?></strong>
        </div>
        <small class="d-block mt-1" style="font-size:0.75rem; opacity:0.8">Student Portal</small>
    </div>
    <nav class="student-nav nav flex-column">
        <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="nav-link <?= $isDashboardActive ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a href="<?= e(BASE_URL) ?>/student/profile.php" class="nav-link <?= $isProfileActive ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i> ข้อมูลส่วนตัว
        </a>

        <?php if ($hasDynamicMenu): ?>
            <a class="nav-link <?= $isModuleActive ? 'active' : '' ?>" data-bs-toggle="collapse" href="#menuModuleStudent" role="button" aria-expanded="<?= $isModuleActive ? 'true' : 'false' ?>">
                <i class="bi bi-puzzle"></i> Modules
                <i class="bi bi-chevron-down mc-chevron"></i>
            </a>
            <div class="collapse <?= $isModuleActive ? 'show' : '' ?>" id="menuModuleStudent">
                <?php foreach ($sidebarModules as $sm): ?>
                    <?php foreach ($sm['menus'] as $menu):
                        $menuUrl = $menu['menu_url'];
                        if (strpos($menuUrl, BASE_URL) === 0) {
                            $menuUrl = substr($menuUrl, strlen(BASE_URL));
                        }
                        $menuHref = rtrim(BASE_URL, '/') . '/' . ltrim($menuUrl, '/');
                        $menuFile = basename(parse_url($menu['menu_url'], PHP_URL_PATH) ?: '');
                        $menuActive = ($menuFile === $currentFile) ? 'active' : '';
                    ?>
                        <a href="<?= e($menuHref) ?>" class="nav-link nc-nav-sub <?= $menuActive ?>">
                            <i class="bi <?= e($menu['menu_icon']) ?>"></i> <?= e($menu['menu_label']) ?>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <hr style="border-color: rgba(255,255,255,0.15); margin: 12px 20px;">
        <a href="<?= e(BASE_URL) ?>/logout.php" class="nav-link" style="color:#ffb8b8">
            <i class="bi bi-box-arrow-right"></i> ออกจากระบบ
        </a>
    </nav>
</aside>

<div id="studentSidebarOverlay" class="d-lg-none" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1025;"></div>

<header class="student-topbar">
    <button class="btn btn-sm btn-outline-secondary d-lg-none me-2" id="studentSidebarToggle" aria-label="Toggle sidebar">
        <i class="bi bi-list fs-5"></i>
    </button>
    <h6 class="mb-0 fw-bold text-dark me-auto"><?= e($pageTitle) ?></h6>
    <div class="d-flex align-items-center gap-3">
        <?php if (function_exists('render_notification_bell')): ?>
            <?= render_notification_bell('student', (int)$student['id'], BASE_URL . '/student/notifications.php') ?>
        <?php endif; ?>
        <div class="text-end d-none d-md-block">
            <div class="fw-bold small"><?= e($student['first_name'] . ' ' . $student['last_name']) ?></div>
            <div class="text-muted" style="font-size:0.75rem"><?= e($student['student_code']) ?></div>
        </div>
        <img src="<?= e($profileUrl) ?>" alt="Profile" class="rounded-circle border border-2 border-primary" style="width: 42px; height: 42px; object-fit: cover;">
    </div>
</header>

<main class="student-main">
    <?php if ($err = flash('error')): ?><div class="alert alert-danger alert-dismissible fade show"><?= e($err) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($ok  = flash('success')): ?><div class="alert alert-success alert-dismissible fade show"><?= e($ok)  ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>