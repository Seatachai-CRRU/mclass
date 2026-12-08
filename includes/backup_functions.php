<?php
// ============================================================
// MClass - Backup Functions
// ============================================================
define('BACKUP_DIR', 'C:\\xampp\\htdocs\\mclass_backup');
define('BACKUP_RETENTION_DAYS', 30);

function ensure_backup_dir(): void {
    if (!is_dir(BACKUP_DIR)) @mkdir(BACKUP_DIR, 0775, true);
}

function bk_format_size(int $bytes): string {
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes/1024, 1) . ' KB';
    if ($bytes < 1073741824) return round($bytes/1048576, 2) . ' MB';
    return round($bytes/1073741824, 2) . ' GB';
}

function bk_find_mysqldump(): ?string {
    $isWin = (PHP_OS_FAMILY === 'Windows');
    $candidates = $isWin
        ? ['C:\\xampp\\mysql\\bin\\mysqldump.exe', 'D:\\xampp\\mysql\\bin\\mysqldump.exe']
        : ['/usr/bin/mysqldump', '/usr/local/bin/mysqldump'];
    foreach ($candidates as $p) {
        if (@is_file($p)) return $p;
    }
    return null;
}

function backup_database(): array {
    ensure_backup_dir();
    $mysqldump = bk_find_mysqldump();
    $timestamp = date('Ymd_His');
    $filename  = "mclass_db_{$timestamp}.sql";
    $filepath  = BACKUP_DIR . DIRECTORY_SEPARATOR . $filename;

    if ($mysqldump) {
        $tmpCnf = sys_get_temp_dir() . '/.my_' . bin2hex(random_bytes(4)) . '.cnf';
        $cnf = "[client]\nhost=" . DB_HOST . "\nuser=" . DB_USER . "\npassword=" . DB_PASS . "\n";
        @file_put_contents($tmpCnf, $cnf);
        @chmod($tmpCnf, 0600);
        try {
            $cmd = escapeshellarg($mysqldump)
                . ' --defaults-extra-file=' . escapeshellarg($tmpCnf)
                . ' --single-transaction --routines --triggers --events --hex-blob'
                . ' --default-character-set=' . escapeshellarg(DB_CHARSET)
                . ' --result-file=' . escapeshellarg($filepath)
                . ' ' . escapeshellarg(DB_NAME) . ' 2>&1';
            $out = []; $ret = 0;
            @exec($cmd, $out, $ret);
            if ($ret !== 0 || !is_file($filepath) || filesize($filepath) === 0) {
                @unlink($filepath);
                throw new RuntimeException('mysqldump failed: ' . implode("\n", $out));
            }
        } finally { @unlink($tmpCnf); }
        return ['ok'=>true, 'filename'=>$filename, 'path'=>$filepath, 'size'=>filesize($filepath), 'engine'=>'mysqldump'];
    }

    @set_time_limit(0);
    $fp = @fopen($filepath, 'wb');
    if (!$fp) return ['ok'=>false, 'error'=>'Cannot open output file'];
    try {
        fwrite($fp, "-- MClass Backup (PHP PDO)\n-- Database: " . DB_NAME . "\n-- Created: " . date('Y-m-d H:i:s') . "\n\n");
        fwrite($fp, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");
        $tables = db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $safe = str_replace('`', '``', $table);
            fwrite($fp, "-- Table: $safe\nDROP TABLE IF EXISTS `$safe`;\n");
            $createRow = db()->query("SHOW CREATE TABLE `$safe`")->fetch(PDO::FETCH_ASSOC);
            $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? '';
            fwrite($fp, $createSql . ";\n\n");
            $rows = db()->query("SELECT * FROM `$safe`")->fetchAll(PDO::FETCH_ASSOC);
            if (empty($rows)) continue;
            $cols = array_keys($rows[0]);
            $colList = '`' . implode('`, `', $cols) . '`';
            foreach (array_chunk($rows, 50) as $chunk) {
                $vals = [];
                foreach ($chunk as $r) {
                    $rowVals = [];
                    foreach ($r as $v) {
                        if ($v === null) $rowVals[] = 'NULL';
                        elseif (is_int($v) || is_float($v)) $rowVals[] = (string)$v;
                        else $rowVals[] = db()->quote((string)$v);
                    }
                    $vals[] = '(' . implode(', ', $rowVals) . ')';
                }
                fwrite($fp, "INSERT INTO `$safe` ($colList) VALUES\n" . implode(",\n", $vals) . ";\n");
            }
            fwrite($fp, "\n");
        }
        fwrite($fp, "SET FOREIGN_KEY_CHECKS = 1;\n");
    } finally { fclose($fp); }

    return ['ok'=>true, 'filename'=>$filename, 'path'=>$filepath, 'size'=>filesize($filepath), 'engine'=>'PHP PDO'];
}

function backup_system_files(): array {
    ensure_backup_dir();
    @set_time_limit(300);
    $sourceDir = realpath(BASE_PATH);
    if (!$sourceDir) return ['ok'=>false, 'error'=>'Source not found'];

    $rootFolderName = basename($sourceDir);
    $filename = 'mclass_files_' . date('Ymd_His') . '.zip';
    $filepath = BACKUP_DIR . DIRECTORY_SEPARATOR . $filename;

    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($filepath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return ['ok'=>false, 'error'=>'Cannot create ZIP'];
        }
        $exclude = ['mclass_backup', 'logs', '.git', 'node_modules', 'nclass'];
        $count = 0;
        $srcNorm = str_replace('\\', '/', $sourceDir);
        $iter = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iter as $file) {
            $full = str_replace('\\', '/', $file->getPathname());
            $rel  = ltrim(substr($full, strlen($srcNorm)), '/');
            $first = explode('/', $rel)[0] ?? '';
            if (in_array($first, $exclude, true)) continue;
            if ($file->isDir()) { $zip->addEmptyDir($rootFolderName . '/' . $rel); }
            elseif ($file->isFile() && is_readable($full)) {
                $zip->addFile($full, $rootFolderName . '/' . $rel);
                $count++;
            }
        }
        $zip->close();
        if (!is_file($filepath)) return ['ok'=>false, 'error'=>'ZIP not created'];
        return ['ok'=>true, 'filename'=>$filename, 'path'=>$filepath, 'size'=>filesize($filepath), 'file_count'=>$count];
    }
    return ['ok'=>false, 'error'=>'No ZIP support'];
}

function list_backups(): array {
    ensure_backup_dir();
    $result = [];
    foreach (glob(BACKUP_DIR . '/mclass_*.{sql,zip}', GLOB_BRACE) ?: [] as $f) {
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        $type = 'SQL';
        if ($ext === 'zip') $type = 'FILES ZIP';
        $result[] = [
            'filename' => basename($f),
            'path'     => $f,
            'type'     => $type,
            'ext'      => $ext,
            'size'     => filesize($f),
            'modified' => filemtime($f),
        ];
    }
    usort($result, fn($a, $b) => $b['modified'] <=> $a['modified']);
    return $result;
}

function delete_backup_file(string $filename): array {
    $filename = basename($filename);
    $path = BACKUP_DIR . DIRECTORY_SEPARATOR . $filename;
    if (!preg_match('/^mclass_.*\.(sql|zip)$/', $filename)) return ['ok'=>false, 'error'=>'Invalid'];
    if (!is_file($path)) return ['ok'=>false, 'error'=>'Not found'];
    if (!@unlink($path)) return ['ok'=>false, 'error'=>'Permission denied'];
    return ['ok'=>true];
}