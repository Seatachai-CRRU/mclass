<?php
// ============================================================
// MClass - Module Helper Functions
// ============================================================

function get_active_modules(): array {
    try {
        return db()->query("
            SELECT * FROM core_modules
            WHERE is_active = 1 AND is_core = 0
            ORDER BY id ASC
        ")->fetchAll();
    } catch (Throwable $e) {
        error_log('[MClass][get_active_modules] ' . $e->getMessage());
        return [];
    }
}

/**
 * ดึง menus ของ module ตาม role (admin/personnel/student)
 */
function get_module_menus(string $moduleKey, ?string $role = null): array {
    try {
        $sql = "SELECT * FROM module_menus WHERE module_key = ?";
        $params = [$moduleKey];

        if ($role !== null) {
            // กรอง role: รับ role ตรง หรือ 'all' หรือ NULL
            $sql .= " AND (role IS NULL OR role = 'all' OR role = ?)";
            $params[] = $role;
        }

        $sql .= " ORDER BY sort_order ASC, id ASC";

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[MClass][get_module_menus] ' . $e->getMessage());
        return [];
    }
}

/**
 * ดึงเมนูทั้งหมดของ modules ที่ active สำหรับ role ที่ระบุ
 */
function get_sidebar_modules(?string $role = 'admin'): array {
    $modules = get_active_modules();
    $result = [];

    foreach ($modules as $m) {
        $menus = get_module_menus($m['module_key'], $role);
        if (!empty($menus)) {
            $result[] = [
                'module' => $m,
                'menus'  => $menus,
            ];
        }
    }

    return $result;
}

function scan_new_modules(): array {
    $modulesDir = BASE_PATH . '/modules';
    if (!is_dir($modulesDir)) return [];

    $registered = db()->query("SELECT module_key FROM core_modules")->fetchAll(PDO::FETCH_COLUMN);
    $registered = array_map('strtolower', $registered);

    $found = [];
    foreach (scandir($modulesDir) as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $path = $modulesDir . '/' . $entry;
        if (!is_dir($path)) continue;

        $manifestFile = $path . '/manifest.json';
        if (!is_file($manifestFile)) continue;

        $manifest = json_decode(file_get_contents($manifestFile), true);
        if (!$manifest || empty($manifest['key'])) continue;

        $isRegistered = in_array(strtolower($manifest['key']), $registered, true);

        $found[] = [
            'folder'        => $entry,
            'manifest'      => $manifest,
            'is_registered' => $isRegistered,
            'path'          => $path,
        ];
    }
    return $found;
}

function register_module_from_manifest(string $folder): array {
    $manifestFile = BASE_PATH . '/modules/' . $folder . '/manifest.json';
    if (!is_file($manifestFile)) {
        return ['ok' => false, 'error' => 'ไม่พบ manifest.json'];
    }

    $manifest = json_decode(file_get_contents($manifestFile), true);
    if (!$manifest || empty($manifest['key'])) {
        return ['ok' => false, 'error' => 'manifest.json ไม่ถูกต้อง'];
    }

    try {
        db()->beginTransaction();

        db()->prepare("
            INSERT INTO core_modules (module_key, module_name, version, author, description, is_active, is_core)
            VALUES (?, ?, ?, ?, ?, 0, 0)
            ON DUPLICATE KEY UPDATE module_name = VALUES(module_name), version = VALUES(version)
        ")->execute([
            $manifest['key'],
            $manifest['name'] ?? $manifest['key'],
            $manifest['version'] ?? '1.0.0',
            $manifest['author'] ?? null,
            $manifest['description'] ?? null,
        ]);

        // ลบเมนูเก่าก่อน (ถ้ามี) แล้ว insert ใหม่
        db()->prepare("DELETE FROM module_menus WHERE module_key = ?")->execute([$manifest['key']]);

        if (!empty($manifest['menus']) && is_array($manifest['menus'])) {
            $sort = 0;
            foreach ($manifest['menus'] as $menu) {
                $sort += 10;
                $role = $menu['role'] ?? null;
                if ($role !== null && !in_array($role, ['admin','personnel','student','all'], true)) {
                    $role = null;
                }
                db()->prepare("
                    INSERT INTO module_menus (module_key, menu_label, menu_icon, menu_url, sort_order, role)
                    VALUES (?, ?, ?, ?, ?, ?)
                ")->execute([
                    $manifest['key'],
                    $menu['label'] ?? 'Menu',
                    $menu['icon'] ?? 'bi-circle',
                    $menu['url'] ?? '/',
                    $sort,
                    $role,
                ]);
            }
        }

        db()->commit();
        return ['ok' => true, 'key' => $manifest['key']];
    } catch (Throwable $e) {
        db()->rollBack();
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}