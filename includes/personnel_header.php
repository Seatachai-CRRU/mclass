<?php
// ============================================================
// MClass - Personnel Header (Dynamic Sidebar + Notification Bell)
// ============================================================
if (!defined('BASE_URL')) exit('personnel_header.php requires bootstrap.php');

$personnel = current_personnel();
if (!$personnel) redirect('/login/personnel.php');

$siteName   = get_setting('site_name', APP_NAME);
$themeColor = get_setting('theme_color', '#0d6efd');
$fontFamily = get_setting('font_family', 'Sarabun');
$pageTitle  = $pageTitle ?? 'Personnel Portal';
$profileImg = $personnel['profile_image'] ?? null;
$profileUrl = $profileImg ? BASE_URL . '/' . $profileImg : 'https://ui-avatars.com/api/?name=' . urlencode($personnel['first_name'] . ' ' . $personnel['last_name']) . '&background=198754&color=fff';

if (!function_exists('get_sidebar_modules')) {
    require_once __DIR__ . '/module_helper.php';
}
if (!function_exists('render_notification_bell')) {
    require_once __DIR__ . '/notification_helper.php';
}
$sidebarModules = get_sidebar_modules('personnel');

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

        .personnel-sidebar {
            position: fixed; top: 0; left: 0; width: 260px; height: 100vh;
            background: linear-gradient(180deg, #198754 0%, #0f5132 100%);
            color: #fff; z-index: 1030; display: flex; flex-direction: column; overflow-y: auto;
            transition: transform 0.25s ease;
        }
        .personnel-sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.15); }
        .personnel-sidebar-header strong { color: #fff; font-size: 1.15rem; }
        .personnel-nav { padding: 12px 0; flex: 1; }
        .personnel-nav .nav-link {
            display: flex; align-items: center; gap: 10px;
            color: rgba(255,255,255,0.85); padding: 12px 24px;
            font-size: 0.95rem; border-left: 3px solid transparent;
            transition: all 0.15s; text-decoration: none;
        }
        .personnel-nav .nav-link:hover { background: rgba(255,255,255,0.1); color: #fff; }
        .personnel-nav .nav-link.active { background: rgba(255,255,255,0.15); color: #fff; border-left-color: #fff; }
        .personnel-nav .mc-chevron { font-size: 0.75rem; transition: transform 0.2s; margin-left: auto; }
        .personnel-nav .nav-link[aria-expanded="true"] .mc-chevron { transform: rotate(180deg); }
        .personnel-nav .nc-nav-sub { padding-left: 3rem !important; font-size: 0.9rem; }

        .personnel-topbar {
            position: fixed; top: 0; left: 260px; right: 0; height: 64px;
            background: #fff; border-bottom: 1px solid #e2e8f0;
            display: flex; align-items: center; padding: 0 24px;
            z-index: 1020; box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .personnel-main { margin-left: 260px; padding: 88px 24px 24px; min-height: 100vh; }
        .personnel-footer { margin-left: 260px; }

        @media (max-width: 991.98px) {
            .personnel-sidebar { transform: translateX(-100%); }
            .personnel-sidebar.open { transform: translateX(0); box-shadow: 4px 0 20px rgba(0,0,0,0.3); }
            .personnel-topbar { left: 0; }
            .personnel-main { margin-left: 0; }
            .personnel-footer { margin-left: 0; }
        }
    </style>
</head>
<body>

<aside class="personnel-sidebar" id="personnelSidebar">
    <div class="personnel-sidebar-header">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-mortarboard-fill fs-4"></i>
            <strong><?= e($siteName) ?></strong>
        </div>
        <small class="d-block mt-1" style="font-size:0.75rem; opacity:0.8">Personnel Portal</small>
    </div>
    <nav class="personnel-nav nav flex-column">
        <a href="<?= e(BASE_URL) ?>/personnel/dashboard.php" class="nav-link <?= $isDashboardActive ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a href="<?= e(BASE_URL) ?>/personnel/profile.php" class="nav-link <?= $isProfileActive ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i> ข้อมูลส่วนตัว
        </a>

        <?php if ($hasDynamicMenu): ?>
            <a class="nav-link <?= $isModuleActive ? 'active' : '' ?>" data-bs-toggle="collapse" href="#menuModulePersonnel" role="button" aria-expanded="<?= $isModuleActive ? 'true' : 'false' ?>">
                <i class="bi bi-puzzle"></i> Modules
                <i class="bi bi-chevron-down mc-chevron"></i>
            </a>
            <div class="collapse <?= $isModuleActive ? 'show' : '' ?>" id="menuModulePersonnel">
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

<div id="personnelSidebarOverlay" class="d-lg-none" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1025;"></div>

<header class="personnel-topbar">
    <button class="btn btn-sm btn-outline-secondary d-lg-none me-2" id="personnelSidebarToggle" aria-label="Toggle sidebar">
        <i class="bi bi-list fs-5"></i>
    </button>
    <h6 class="mb-0 fw-bold text-dark me-auto"><?= e($pageTitle) ?></h6>
    <div class="d-flex align-items-center gap-3">
        <?php if (function_exists('render_notification_bell')): ?>
            <?= render_notification_bell('personnel', (int)$personnel['id'], BASE_URL . '/personnel/notifications.php') ?>
        <?php endif; ?>
        <div class="text-end d-none d-md-block">
            <div class="fw-bold small"><?= e($personnel['first_name'] . ' ' . $personnel['last_name']) ?></div>
            <div class="text-muted" style="font-size:0.75rem"><?= e($personnel['personnel_code']) ?> · <?= $personnel['personnel_type'] === 'teacher' ? 'อาจารย์' : 'เจ้าหน้าที่' ?></div>
        </div>
        <img src="<?= e($profileUrl) ?>" alt="Profile" class="rounded-circle border border-2 border-success" style="width: 42px; height: 42px; object-fit: cover;">
    </div>
</header>

<main class="personnel-main">
    <?php if ($err = flash('error')): ?><div class="alert alert-danger alert-dismissible fade show"><?= e($err) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($ok  = flash('success')): ?><div class="alert alert-success alert-dismissible fade show"><?= e($ok)  ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>