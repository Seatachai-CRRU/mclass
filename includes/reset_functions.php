<?php
// ============================================================
// MClass - Reset System Functions
// ============================================================

/**
 * คืนรายการตารางทั้งหมดที่ "ไม่ใช่ admin" (ยกเว้นตารางที่ต้องรักษาไว้)
 */
function get_reset_tables(bool $includeAdminLogs = false): array {
    $tables = [
        // ลบตามลำดับ FK (child → parent)
        'core_login_logs',
        'core_academic_term_events',
        'core_academic_terms',
        'core_students',
        'core_personnels',
        'core_classrooms',
        'core_branches',
        'core_programs',
        'core_faculties',
        'core_positions',
        'core_prefixes',
        'site_settings',
    ];
    if ($includeAdminLogs) {
        $tables[] = 'admin_logs';
    }
    return $tables;
}

/**
 * คืนรายการโฟลเดอร์ upload ที่จะลบ (relative path)
 */
function get_reset_upload_dirs(): array {
    return [
        'profiles/personnel',
        'profiles/student',
        'documents',
        'news',
        'portfolio',
    ];
}

/**
 * ลบไฟล์ทั้งหมดในโฟลเดอร์ upload ที่ระบุ (recursive)
 */
function reset_clear_upload_dir(string $relPath): int {
    $full = UPLOAD_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
    if (!is_dir($full)) return 0;
    $count = 0;
    $iter = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($full, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iter as $f) {
        if ($f->isFile()) {
            if (@unlink($f->getPathname())) $count++;
        } elseif ($f->isDir()) {
            @rmdir($f->getPathname());
        }
    }
    return $count;
}

/**
 * Execute reset — ลบข้อมูลทั้งหมดในตารางที่ระบุ
 *
 * @return array ['ok'=>bool, 'tables'=>[table=>count], 'files'=>int, 'errors'=>[]]
 */
function execute_reset(bool $includeAdminLogs = false, bool $clearUploads = false): array {
    $result = ['ok'=>false, 'tables'=>[], 'files'=>0, 'errors'=>[]];
    $tables = get_reset_tables($includeAdminLogs);

    try {
        db()->beginTransaction();
        foreach ($tables as $table) {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) continue;
            try {
                $cnt = (int)db()->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
                db()->exec("DELETE FROM `$table`");
                $result['tables'][$table] = $cnt;
            } catch (Throwable $e) {
                // ถ้าตารางไม่มีอยู่ ให้ข้าม
                if (strpos($e->getMessage(), "doesn't exist") !== false) {
                    $result['tables'][$table] = 0;
                    continue;
                }
                throw $e;
            }
        }
        db()->commit();
        $result['ok'] = true;
    } catch (Throwable $e) {
        db()->rollBack();
        $result['errors'][] = $e->getMessage();
        return $result;
    }

    if ($clearUploads) {
        foreach (get_reset_upload_dirs() as $dir) {
            $result['files'] += reset_clear_upload_dir($dir);
        }
    }

    return $result;
}