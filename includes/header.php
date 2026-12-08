<?php
// ============================================================
// MClass - Admin Header (Dynamic Sidebar + Notification Bell)
// ============================================================
if (!defined('BASE_URL')) exit('header.php requires bootstrap.php');

$siteName   = get_setting('site_name', APP_NAME);
$themeColor = get_setting('theme_color', '#0d6efd');
$fontFamily = get_setting('font_family', 'Sarabun');
$currentAdmin = $currentAdmin ?? current_admin();
$pageTitle = $pageTitle ?? $siteName;
$hideLayout = $hideLayout ?? false;

if (!function_exists('get_sidebar_modules')) {
    require_once __DIR__ . '/module_helper.php';
}
if (!function_exists('render_notification_bell')) {
    require_once __DIR__ . '/notification_helper.php';
}

$sidebarModules = current_admin() ? get_sidebar_modules('admin') : [];
$currentFile = basename($_SERVER['PHP_SELF']);

$isDashboardActive = $currentFile === 'dashboard.php';
$isProfileActive   = $currentFile === 'profile.php';
$isSiteActive      = in_array($currentFile, ['settings.php','backup_system.php','reset_system.php','manual.php'], true);
$isCoreActive      = in_array($currentFile, ['academic_terms.php','academic_term_events.php','classrooms.php','academic.php','prefixes.php','positions.php','students.php','personnels.php'], true);
$isModuleActive    = ($currentFile === 'modules.php') || !empty(array_filter($sidebarModules, function($sm) use ($currentFile) {
    foreach ($sm['menus'] as $menu) {
        if (basename(parse_url($menu['menu_url'], PHP_URL_PATH) ?: '') === $currentFile) return true;
    }
    return false;
}));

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
        body { font-family: var(--mc-font); }
        .mc-nav-parent { cursor: pointer; }
        .mc-nav-parent .mc-chevron { font-size: .75rem; transition: transform .2s; margin-left: auto; }
        .mc-nav-parent[aria-expanded="true"] .mc-chevron { transform: rotate(180deg); }
        .mc-nav-sub { padding-left: 3rem !important; font-size: .9rem; }
        .mc-nav-divider { border-color: rgba(255,255,255,.15); margin: .5rem 1rem; }
        @media (max-width: 991.98px) {
            .mc-sidebar { transform: translateX(-100%); }
            .mc-sidebar.mc-sidebar-open { transform: translateX(0); box-shadow: 4px 0 20px rgba(0,0,0,.3); }
            .mc-topbar { left: 0; }
            .mc-main { margin-left: 0; }
            .mc-footer { margin-left: 0; }
        }
    </style>
</head>
<body>

<?php if (!$hideLayout): ?>
    <aside class="mc-sidebar" id="mcSidebar">
        <div class="mc-sidebar-header">
            <i class="bi bi-mortarboard-fill me-2 text-primary"></i>
            <strong><?= e($siteName) ?></strong>
        </div>
        <nav class="mc-sidebar-nav">
            <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="mc-nav-link <?= $isDashboardActive ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="<?= e(BASE_URL) ?>/admin/profile.php" class="mc-nav-link <?= $isProfileActive ? 'active' : '' ?>">
                <i class="bi bi-person-circle"></i> Profile
            </a>
            <a class="mc-nav-link mc-nav-parent <?= $isSiteActive ? 'active' : '' ?>" data-bs-toggle="collapse" href="#menuSite" role="button" aria-expanded="<?= $isSiteActive ? 'true' : 'false' ?>">
                <i class="bi bi-gear-wide-connected"></i> Site Manage
                <i class="bi bi-chevron-down mc-chevron"></i>
            </a>
            <div class="collapse <?= $isSiteActive ? 'show' : '' ?>" id="menuSite">
                <a href="<?= e(BASE_URL) ?>/admin/settings.php" class="mc-nav-link mc-nav-sub <?= $currentFile === 'settings.php' ? 'active' : '' ?>"><i class="bi bi-sliders"></i> Site Settings</a>
                <a href="<?= e(BASE_URL) ?>/admin/backup_system.php" class="mc-nav-link mc-nav-sub <?= $currentFile === 'backup_system.php' ? 'active' : '' ?>"><i class="bi bi-cloud-arrow-down"></i> สำรองข้อมูล</a>
                <a href="<?= e(BASE_URL) ?>/admin/reset_system.php" class="mc-nav-link mc-nav-sub <?= $currentFile === 'reset_system.php' ? 'active' : '' ?>"><i class="bi bi-exclamation-triangle"></i> รีเซ็ตข้อมูล</a>
            </div>
            <a class="mc-nav-link mc-nav-parent <?= $isCoreActive ? 'active' : '' ?>" data-bs-toggle="collapse" href="#menuCore" role="button" aria-expanded="<?= $isCoreActive ? 'true' : 'false' ?>">
                <i class="bi bi-database-gear"></i> Core Manage
                <i class="bi bi-chevron-down mc-chevron"></i>
            </a>
            <div class="collapse <?= $isCoreActive ? 'show' : '' ?>" id="menuCore">
                <a href="<?= e(BASE_URL) ?>/admin/academic_terms.php" class="mc-nav-link mc-nav-sub <?= in_array($currentFile,['academic_terms.php','academic_term_events.php'],true) ? 'active' : '' ?>"><i class="bi bi-calendar2-range"></i> กำหนดปีการศึกษา</a>
                <a href="<?= e(BASE_URL) ?>/admin/academic.php" class="mc-nav-link mc-nav-sub <?= $currentFile === 'academic.php' ? 'active' : '' ?>"><i class="bi bi-diagram-3"></i> หน่วยงาน</a>
                <a href="<?= e(BASE_URL) ?>/admin/classrooms.php" class="mc-nav-link mc-nav-sub <?= $currentFile === 'classrooms.php' ? 'active' : '' ?>"><i class="bi bi-door-open"></i> ห้องเรียน</a>
                <a href="<?= e(BASE_URL) ?>/admin/prefixes.php" class="mc-nav-link mc-nav-sub <?= $currentFile === 'prefixes.php' ? 'active' : '' ?>"><i class="bi bi-card-heading"></i> คำนำหน้า</a>
                <a href="<?= e(BASE_URL) ?>/admin/positions.php" class="mc-nav-link mc-nav-sub <?= $currentFile === 'positions.php' ? 'active' : '' ?>"><i class="bi bi-briefcase"></i> ประเภทตำแหน่ง</a>
                <a href="<?= e(BASE_URL) ?>/admin/personnels.php" class="mc-nav-link mc-nav-sub <?= $currentFile === 'personnels.php' ? 'active' : '' ?>"><i class="bi bi-people"></i> บุคลากร</a>
                <a href="<?= e(BASE_URL) ?>/admin/students.php" class="mc-nav-link mc-nav-sub <?= $currentFile === 'students.php' ? 'active' : '' ?>"><i class="bi bi-mortarboard"></i> นักศึกษา</a>
            </div>
            <a class="mc-nav-link mc-nav-parent <?= $isModuleActive ? 'active' : '' ?>" data-bs-toggle="collapse" href="#menuModule" role="button" aria-expanded="<?= $isModuleActive ? 'true' : 'false' ?>">
                <i class="bi bi-puzzle"></i> Module Manage
                <i class="bi bi-chevron-down mc-chevron"></i>
            </a>
            <div class="collapse <?= $isModuleActive ? 'show' : '' ?>" id="menuModule">
                <a href="<?= e(BASE_URL) ?>/admin/modules.php" class="mc-nav-link mc-nav-sub <?= $currentFile === 'modules.php' ? 'active' : '' ?>">
                    <i class="bi bi-puzzle"></i> Module Manager
                </a>
                <?php foreach ($sidebarModules as $sm): ?>
                    <?php foreach ($sm['menus'] as $menu):
                        $menuUrl = $menu['menu_url'];
                        if (strpos($menuUrl, BASE_URL) === 0) $menuUrl = substr($menuUrl, strlen(BASE_URL));
                        $menuHref = rtrim(BASE_URL, '/') . '/' . ltrim($menuUrl, '/');
                        $menuFile = basename(parse_url($menu['menu_url'], PHP_URL_PATH) ?: '');
                        $menuActive = ($menuFile === $currentFile) ? 'active' : '';
                    ?>
                        <a href="<?= e($menuHref) ?>" class="mc-nav-link mc-nav-sub <?= $menuActive ?>">
                            <i class="bi <?= e($menu['menu_icon']) ?>"></i> <?= e($menu['menu_label']) ?>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
            <hr class="mc-nav-divider">
            <a href="<?= e(BASE_URL) ?>/admin/logout.php" class="mc-nav-link mc-nav-logout">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </aside>

    <div id="mcSidebarOverlay" class="d-lg-none" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1025;"></div>

    <header class="mc-topbar">
        <button class="btn btn-sm btn-outline-secondary d-lg-none me-2" id="mcSidebarToggle" aria-label="Toggle sidebar">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="mc-topbar-title"><?= e($pageTitle) ?></div>
        <div class="mc-topbar-right">
            <?php if ($currentAdmin && function_exists('render_notification_bell')): ?>
                <?= render_notification_bell('admin', (int)$currentAdmin['id'], BASE_URL . '/admin/notifications.php') ?>
            <?php endif; ?>
            <?php if ($currentAdmin): ?>
                <span class="text-muted small me-2 d-none d-sm-inline">
                    <?= e(trim(($currentAdmin['first_name'] ?? '') . ' ' . ($currentAdmin['last_name'] ?? ''))) ?>
                </span>
                <a href="<?= e(BASE_URL) ?>/admin/logout.php" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-box-arrow-right"></i><span class="d-none d-md-inline"> Logout</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <main class="mc-main">
        <?php if ($err = flash('error')): ?><div class="alert alert-danger alert-dismissible fade show"><?= e($err) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
        <?php if ($ok  = flash('success')): ?><div class="alert alert-success alert-dismissible fade show"><?= e($ok)  ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<?php else: ?>
    <main class="mc-main mc-main-full">
<?php endif; ?>