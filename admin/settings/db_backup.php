<?php
declare(strict_types=1);

ob_start();

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/../includes/business-auth.php';

$permissionFile = __DIR__ . '/../includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

business_login_check(true);

/* --------------------------------------------------------------------------
   BASIC HELPERS
-------------------------------------------------------------------------- */

if (!function_exists('dbb_h')) {
    function dbb_h($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('dbb_current_user_id')) {
    function dbb_current_user_id(): int
    {
        $candidates = array(
            $_SESSION['business_user']['id'] ?? 0,
            $_SESSION['user']['id'] ?? 0,
            $_SESSION['user_id'] ?? 0,
            $_SESSION['id'] ?? 0
        );

        foreach ($candidates as $candidate) {
            if ((int)$candidate > 0) {
                return (int)$candidate;
            }
        }

        return 0;
    }
}

if (!function_exists('dbb_current_user_name')) {
    function dbb_current_user_name(): string
    {
        $candidates = array(
            $_SESSION['business_user']['name'] ?? '',
            $_SESSION['user']['name'] ?? '',
            $_SESSION['name'] ?? '',
            $_SESSION['username'] ?? ''
        );

        foreach ($candidates as $candidate) {
            $candidate = trim((string)$candidate);

            if ($candidate !== '') {
                return $candidate;
            }
        }

        return 'Business Administrator';
    }
}

if (!function_exists('dbb_is_admin')) {
    function dbb_is_admin(): bool
    {
        return (
            !empty($_SESSION['is_business_admin']) ||
            !empty($_SESSION['business_user']['is_business_admin']) ||
            !empty($_SESSION['is_super_admin']) ||
            !empty($_SESSION['platform_user']['is_super_admin'])
        );
    }
}

if (!function_exists('dbb_can')) {
    function dbb_can(PDO $pdo, string $permission): bool
    {
        if (dbb_is_admin()) {
            return true;
        }

        if (!function_exists('business_can')) {
            return false;
        }

        try {
            $reflection = new ReflectionFunction('business_can');

            if ($reflection->getNumberOfParameters() >= 2) {
                return (bool)business_can($pdo, $permission);
            }

            return (bool)business_can($permission);
        } catch (Throwable $exception) {
            return false;
        }
    }
}

if (!function_exists('dbb_require_access')) {
    function dbb_require_access(PDO $pdo): void
    {
        $allowed = (
            dbb_is_admin() ||
            dbb_can($pdo, 'settings.database_backup') ||
            dbb_can($pdo, 'settings.manage') ||
            dbb_can($pdo, 'business.settings')
        );

        if (!$allowed) {
            http_response_code(403);
            exit('You do not have permission to access database backups.');
        }
    }
}

if (!function_exists('dbb_csrf_token')) {
    function dbb_csrf_token(): string
    {
        if (empty($_SESSION['db_backup_csrf'])) {
            $_SESSION['db_backup_csrf'] = bin2hex(random_bytes(32));
        }

        return (string)$_SESSION['db_backup_csrf'];
    }
}

if (!function_exists('dbb_verify_csrf')) {
    function dbb_verify_csrf($token): void
    {
        $saved = (string)($_SESSION['db_backup_csrf'] ?? '');
        $token = (string)$token;

        if ($saved === '' || !hash_equals($saved, $token)) {
            throw new RuntimeException(
                'Your security token is invalid. Refresh the page and try again.'
            );
        }
    }
}

if (!function_exists('dbb_format_bytes')) {
    function dbb_format_bytes($bytes): string
    {
        $bytes = max(0, (float)$bytes);
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        $power = $bytes > 0
            ? min((int)floor(log($bytes, 1024)), count($units) - 1)
            : 0;

        $value = $bytes / pow(1024, $power);

        return number_format($value, $power === 0 ? 0 : 2) . ' ' . $units[$power];
    }
}

if (!function_exists('dbb_safe_identifier')) {
    function dbb_safe_identifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}

if (!function_exists('dbb_safe_filename')) {
    function dbb_safe_filename(string $filename): string
    {
        return preg_replace('/[^a-zA-Z0-9._-]+/', '_', $filename);
    }
}

if (!function_exists('dbb_database_name')) {
    function dbb_database_name(PDO $pdo): string
    {
        $name = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();

        if ($name === '') {
            throw new RuntimeException('Unable to determine the active database.');
        }

        return $name;
    }
}

if (!function_exists('dbb_storage_directory')) {
    function dbb_storage_directory(): string
    {
        $directory = dirname(__DIR__, 2) . '/storage/database-backups';

        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException(
                'Unable to create the database backup storage directory.'
            );
        }

        $denyFile = $directory . '/.htaccess';

        if (!is_file($denyFile)) {
            @file_put_contents(
                $denyFile,
                "Order allow,deny\nDeny from all\nRequire all denied\n"
            );
        }

        $indexFile = $directory . '/index.html';

        if (!is_file($indexFile)) {
            @file_put_contents($indexFile, '');
        }

        return $directory;
    }
}

if (!function_exists('dbb_open_writer')) {
    function dbb_open_writer(string $path, bool $useGzip): array
    {
        if ($useGzip && function_exists('gzopen')) {
            $handle = gzopen($path, 'wb9');

            if ($handle === false) {
                throw new RuntimeException('Unable to create compressed backup file.');
            }

            return array(
                'handle' => $handle,
                'gzip' => true
            );
        }

        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Unable to create backup file.');
        }

        return array(
            'handle' => $handle,
            'gzip' => false
        );
    }
}

if (!function_exists('dbb_write')) {
    function dbb_write(array $writer, string $content): void
    {
        $result = $writer['gzip']
            ? gzwrite($writer['handle'], $content)
            : fwrite($writer['handle'], $content);

        if ($result === false) {
            throw new RuntimeException('Unable to write database backup data.');
        }
    }
}

if (!function_exists('dbb_close_writer')) {
    function dbb_close_writer(array $writer): void
    {
        if ($writer['gzip']) {
            gzclose($writer['handle']);
            return;
        }

        fclose($writer['handle']);
    }
}

if (!function_exists('dbb_column_metadata')) {
    function dbb_column_metadata(PDO $pdo, string $table): array
    {
        $safeTable = dbb_safe_identifier($table);
        $rows = $pdo->query("SHOW COLUMNS FROM {$safeTable}")
            ->fetchAll(PDO::FETCH_ASSOC);

        $metadata = array();

        foreach ($rows as $row) {
            $type = strtolower((string)($row['Type'] ?? ''));
            $metadata[(string)$row['Field']] = array(
                'binary' => (bool)preg_match(
                    '/(^|[^a-z])(binary|varbinary|tinyblob|blob|mediumblob|longblob|bit)([^a-z]|$)/',
                    $type
                ),
                'numeric' => (bool)preg_match(
                    '/^(tinyint|smallint|mediumint|int|bigint|decimal|numeric|float|double|real|year)/',
                    $type
                )
            );
        }

        return $metadata;
    }
}

if (!function_exists('dbb_sql_value')) {
    function dbb_sql_value(
        PDO $pdo,
        $value,
        array $columnMetadata
    ): string {
        if ($value === null) {
            return 'NULL';
        }

        if (!empty($columnMetadata['binary'])) {
            return '0x' . bin2hex((string)$value);
        }

        if (
            !empty($columnMetadata['numeric']) &&
            is_numeric($value)
        ) {
            return (string)$value;
        }

        $quoted = $pdo->quote((string)$value);

        return $quoted === false
            ? "''"
            : $quoted;
    }
}

if (!function_exists('dbb_list_database_objects')) {
    function dbb_list_database_objects(PDO $pdo): array
    {
        $rows = $pdo->query('SHOW FULL TABLES')
            ->fetchAll(PDO::FETCH_NUM);

        $tables = array();
        $views = array();

        foreach ($rows as $row) {
            $name = (string)($row[0] ?? '');
            $type = strtoupper((string)($row[1] ?? 'BASE TABLE'));

            if ($name === '') {
                continue;
            }

            if ($type === 'VIEW') {
                $views[] = $name;
            } else {
                $tables[] = $name;
            }
        }

        sort($tables, SORT_NATURAL | SORT_FLAG_CASE);
        sort($views, SORT_NATURAL | SORT_FLAG_CASE);

        return array(
            'tables' => $tables,
            'views' => $views
        );
    }
}

if (!function_exists('dbb_table_row_count')) {
    function dbb_table_row_count(PDO $pdo, string $table): int
    {
        $safeTable = dbb_safe_identifier($table);

        try {
            return (int)$pdo->query("SELECT COUNT(*) FROM {$safeTable}")
                ->fetchColumn();
        } catch (Throwable $exception) {
            return 0;
        }
    }
}

if (!function_exists('dbb_create_backup')) {
    function dbb_create_backup(
        PDO $pdo,
        string $directory,
        bool $useGzip,
        int $rowsPerInsert = 100
    ): array {
        $database = dbb_database_name($pdo);
        $objects = dbb_list_database_objects($pdo);

        $baseName = dbb_safe_filename(
            $database . '_' . date('Y-m-d_H-i-s') . '_full'
        );

        $extension = $useGzip && function_exists('gzopen')
            ? '.sql.gz'
            : '.sql';

        $filename = $baseName . $extension;
        $path = $directory . '/' . $filename;
        $writer = dbb_open_writer($path, $useGzip);

        $tableCount = 0;
        $viewCount = 0;
        $totalRows = 0;

        try {
            dbb_write(
                $writer,
                "-- Database Backup\n" .
                "-- Database: " . $database . "\n" .
                "-- Generated: " . date('Y-m-d H:i:s') . " Asia/Kolkata\n" .
                "-- Generated by: " . dbb_current_user_name() . "\n" .
                "-- PHP Version: " . PHP_VERSION . "\n\n" .
                "SET NAMES utf8mb4;\n" .
                "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n" .
                "SET FOREIGN_KEY_CHECKS = 0;\n" .
                "SET UNIQUE_CHECKS = 0;\n" .
                "SET AUTOCOMMIT = 0;\n" .
                "START TRANSACTION;\n\n"
            );

            foreach ($objects['tables'] as $table) {
                $safeTable = dbb_safe_identifier($table);
                $createRow = $pdo->query("SHOW CREATE TABLE {$safeTable}")
                    ->fetch(PDO::FETCH_NUM);

                $createSql = (string)($createRow[1] ?? '');

                if ($createSql === '') {
                    continue;
                }

                dbb_write(
                    $writer,
                    "\n-- --------------------------------------------------------\n" .
                    "-- Table structure for {$safeTable}\n" .
                    "-- --------------------------------------------------------\n\n" .
                    "DROP TABLE IF EXISTS {$safeTable};\n" .
                    $createSql . ";\n\n"
                );

                $columnMetadata = dbb_column_metadata($pdo, $table);
                $columns = array_keys($columnMetadata);

                if (!$columns) {
                    $tableCount++;
                    continue;
                }

                $columnSql = implode(
                    ', ',
                    array_map('dbb_safe_identifier', $columns)
                );

                $select = $pdo->query("SELECT * FROM {$safeTable}");
                $batch = array();
                $tableRows = 0;

                while ($row = $select->fetch(PDO::FETCH_ASSOC)) {
                    $values = array();

                    foreach ($columns as $column) {
                        $values[] = dbb_sql_value(
                            $pdo,
                            $row[$column] ?? null,
                            $columnMetadata[$column]
                        );
                    }

                    $batch[] = '(' . implode(', ', $values) . ')';
                    $tableRows++;
                    $totalRows++;

                    if (count($batch) >= $rowsPerInsert) {
                        dbb_write(
                            $writer,
                            "INSERT INTO {$safeTable} ({$columnSql}) VALUES\n" .
                            implode(",\n", $batch) .
                            ";\n"
                        );

                        $batch = array();
                    }
                }

                if ($batch) {
                    dbb_write(
                        $writer,
                        "INSERT INTO {$safeTable} ({$columnSql}) VALUES\n" .
                        implode(",\n", $batch) .
                        ";\n"
                    );
                }

                dbb_write(
                    $writer,
                    "\n-- {$tableRows} row(s) exported from {$safeTable}\n"
                );

                $tableCount++;
            }

            foreach ($objects['views'] as $view) {
                $safeView = dbb_safe_identifier($view);
                $createRow = $pdo->query("SHOW CREATE VIEW {$safeView}")
                    ->fetch(PDO::FETCH_ASSOC);

                $createSql = '';

                foreach ($createRow ?: array() as $key => $value) {
                    if (stripos((string)$key, 'Create View') !== false) {
                        $createSql = (string)$value;
                        break;
                    }
                }

                if ($createSql === '') {
                    continue;
                }

                dbb_write(
                    $writer,
                    "\n-- --------------------------------------------------------\n" .
                    "-- View structure for {$safeView}\n" .
                    "-- --------------------------------------------------------\n\n" .
                    "DROP VIEW IF EXISTS {$safeView};\n" .
                    $createSql . ";\n\n"
                );

                $viewCount++;
            }

            dbb_write(
                $writer,
                "\nCOMMIT;\n" .
                "SET AUTOCOMMIT = 1;\n" .
                "SET UNIQUE_CHECKS = 1;\n" .
                "SET FOREIGN_KEY_CHECKS = 1;\n"
            );

            dbb_close_writer($writer);
        } catch (Throwable $exception) {
            dbb_close_writer($writer);
            @unlink($path);
            throw $exception;
        }

        clearstatcache(true, $path);

        return array(
            'filename' => $filename,
            'path' => $path,
            'size' => is_file($path) ? (int)filesize($path) : 0,
            'tables' => $tableCount,
            'views' => $viewCount,
            'rows' => $totalRows
        );
    }
}

if (!function_exists('dbb_list_backups')) {
    function dbb_list_backups(string $directory): array
    {
        $files = array();

        foreach (glob($directory . '/*.sql*') ?: array() as $path) {
            if (!is_file($path)) {
                continue;
            }

            $filename = basename($path);

            if (!preg_match('/\.sql(?:\.gz)?$/i', $filename)) {
                continue;
            }

            $files[] = array(
                'filename' => $filename,
                'path' => $path,
                'size' => (int)filesize($path),
                'modified_at' => (int)filemtime($path),
                'compressed' => (bool)preg_match('/\.gz$/i', $filename)
            );
        }

        usort(
            $files,
            static function (array $left, array $right): int {
                return $right['modified_at'] <=> $left['modified_at'];
            }
        );

        return $files;
    }
}

if (!function_exists('dbb_resolve_backup_path')) {
    function dbb_resolve_backup_path(
        string $directory,
        string $filename
    ): string {
        $filename = basename($filename);

        if (
            $filename === '' ||
            !preg_match('/^[a-zA-Z0-9._-]+\.sql(?:\.gz)?$/', $filename)
        ) {
            throw new RuntimeException('Invalid backup file selected.');
        }

        $path = $directory . '/' . $filename;
        $realDirectory = realpath($directory);
        $realPath = realpath($path);

        if (
            $realDirectory === false ||
            $realPath === false ||
            strpos($realPath, $realDirectory . DIRECTORY_SEPARATOR) !== 0 ||
            !is_file($realPath)
        ) {
            throw new RuntimeException('Backup file was not found.');
        }

        return $realPath;
    }
}

dbb_require_access($pdo);

$csrfToken = dbb_csrf_token();
$storageDirectory = dbb_storage_directory();
$databaseName = dbb_database_name($pdo);
$successMessage = '';
$errorMessage = '';

/* --------------------------------------------------------------------------
   SECURE DOWNLOAD
-------------------------------------------------------------------------- */

if (isset($_GET['download'])) {
    try {
        $filePath = dbb_resolve_backup_path(
            $storageDirectory,
            (string)$_GET['download']
        );

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/octet-stream');
        header(
            'Content-Disposition: attachment; filename="' .
            basename($filePath) .
            '"'
        );
        header('Content-Length: ' . filesize($filePath));
        header('X-Content-Type-Options: nosniff');

        $handle = fopen($filePath, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Unable to open backup file.');
        }

        while (!feof($handle)) {
            echo fread($handle, 1024 * 1024);
            flush();
        }

        fclose($handle);
        exit;
    } catch (Throwable $exception) {
        $errorMessage = $exception->getMessage();
    }
}

/* --------------------------------------------------------------------------
   CREATE / DELETE BACKUP
-------------------------------------------------------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        dbb_verify_csrf($_POST['csrf_token'] ?? '');

        $action = trim((string)($_POST['action'] ?? ''));

        if ($action === 'create_backup') {
            @set_time_limit(0);
            @ini_set('memory_limit', '512M');

            $useGzip = (
                ($_POST['compression'] ?? 'gzip') === 'gzip' &&
                function_exists('gzopen')
            );

            $result = dbb_create_backup(
                $pdo,
                $storageDirectory,
                $useGzip,
                100
            );

            $_SESSION['db_backup_notice'] = array(
                'type' => 'success',
                'message' =>
                    'Database backup created successfully: ' .
                    $result['filename'] .
                    ' (' . dbb_format_bytes($result['size']) . ', ' .
                    number_format($result['tables']) . ' tables, ' .
                    number_format($result['rows']) . ' rows).'
            );
        } elseif ($action === 'delete_backup') {
            $filePath = dbb_resolve_backup_path(
                $storageDirectory,
                (string)($_POST['filename'] ?? '')
            );

            if (!unlink($filePath)) {
                throw new RuntimeException('Unable to delete the backup file.');
            }

            $_SESSION['db_backup_notice'] = array(
                'type' => 'success',
                'message' => 'Database backup deleted successfully.'
            );
        } elseif ($action === 'delete_all_backups') {
            $deletedCount = 0;

            foreach (dbb_list_backups($storageDirectory) as $backup) {
                if (@unlink($backup['path'])) {
                    $deletedCount++;
                }
            }

            $_SESSION['db_backup_notice'] = array(
                'type' => 'success',
                'message' =>
                    number_format($deletedCount) .
                    ' database backup file(s) deleted successfully.'
            );
        } else {
            throw new RuntimeException('Invalid database backup action.');
        }

        header('Location: ' . basename($_SERVER['PHP_SELF']));
        exit;
    } catch (Throwable $exception) {
        $errorMessage = $exception->getMessage();
    }
}

if (!empty($_SESSION['db_backup_notice'])) {
    $notice = $_SESSION['db_backup_notice'];
    unset($_SESSION['db_backup_notice']);

    if (($notice['type'] ?? '') === 'success') {
        $successMessage = (string)($notice['message'] ?? '');
    } else {
        $errorMessage = (string)($notice['message'] ?? '');
    }
}

$backups = dbb_list_backups($storageDirectory);
$totalBackupSize = 0;

foreach ($backups as $backup) {
    $totalBackupSize += (int)$backup['size'];
}

$databaseObjects = dbb_list_database_objects($pdo);
$tableCount = count($databaseObjects['tables']);
$viewCount = count($databaseObjects['views']);

$pageTitle = 'Database Backup';
$pageHeading = 'Database Backup';

include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>

    <main class="business-page-content db-backup-page">
        <section class="dbb-heading">
            <div>
                <h1>
                    <i class="bi bi-database-fill-down"></i>
                    Database Backup
                </h1>
                <p>
                    Create, download and securely manage complete SQL backups
                    of the active application database.
                </p>
            </div>

            <a href="../dashboard.php" class="dbb-button neutral">
                <i class="bi bi-arrow-left"></i>
                Back to Dashboard
            </a>
        </section>

        <?php if ($successMessage !== ''): ?>
            <div class="dbb-alert success">
                <i class="bi bi-check-circle-fill"></i>
                <?= dbb_h($successMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="dbb-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= dbb_h($errorMessage) ?>
            </div>
        <?php endif; ?>

        <section class="dbb-summary-grid">
            <article class="dbb-summary-card blue">
                <span><i class="bi bi-database-fill"></i></span>
                <div>
                    <small>Active Database</small>
                    <strong><?= dbb_h($databaseName) ?></strong>
                </div>
            </article>

            <article class="dbb-summary-card green">
                <span><i class="bi bi-table"></i></span>
                <div>
                    <small>Database Tables</small>
                    <strong><?= number_format($tableCount) ?></strong>
                </div>
            </article>

            <article class="dbb-summary-card purple">
                <span><i class="bi bi-files"></i></span>
                <div>
                    <small>Saved Backups</small>
                    <strong><?= number_format(count($backups)) ?></strong>
                </div>
            </article>

            <article class="dbb-summary-card orange">
                <span><i class="bi bi-device-ssd-fill"></i></span>
                <div>
                    <small>Backup Storage</small>
                    <strong><?= dbb_h(dbb_format_bytes($totalBackupSize)) ?></strong>
                </div>
            </article>
        </section>

        <section class="dbb-grid">
            <article class="dbb-card create-card">
                <div class="dbb-card-header">
                    <div>
                        <h2>
                            <i class="bi bi-cloud-arrow-down-fill"></i>
                            Create New Backup
                        </h2>
                        <p>
                            The backup includes table structures, table data,
                            indexes, auto-increment values and database views.
                        </p>
                    </div>
                </div>

                <form
                    method="post"
                    id="createBackupForm"
                    class="dbb-create-body"
                >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= dbb_h($csrfToken) ?>"
                    >
                    <input
                        type="hidden"
                        name="action"
                        value="create_backup"
                    >

                    <div class="dbb-field">
                        <label for="compression">Backup Format</label>
                        <select name="compression" id="compression">
                            <?php if (function_exists('gzopen')): ?>
                                <option value="gzip">
                                    Compressed SQL (.sql.gz) — Recommended
                                </option>
                            <?php endif; ?>

                            <option value="plain">
                                Standard SQL (.sql)
                            </option>
                        </select>
                    </div>

                    <div class="dbb-backup-details">
                        <div>
                            <small>Database</small>
                            <strong><?= dbb_h($databaseName) ?></strong>
                        </div>

                        <div>
                            <small>Tables</small>
                            <strong><?= number_format($tableCount) ?></strong>
                        </div>

                        <div>
                            <small>Views</small>
                            <strong><?= number_format($viewCount) ?></strong>
                        </div>

                        <div>
                            <small>Created By</small>
                            <strong><?= dbb_h(dbb_current_user_name()) ?></strong>
                        </div>
                    </div>

                    <div class="dbb-warning">
                        <i class="bi bi-shield-lock-fill"></i>
                        <span>
                            The generated backup contains the complete database.
                            Store downloaded copies securely and do not share them publicly.
                        </span>
                    </div>

                    <button type="submit" class="dbb-button primary create-button">
                        <i class="bi bi-database-fill-down"></i>
                        Create Database Backup
                    </button>
                </form>
            </article>

            <article class="dbb-card information-card">
                <div class="dbb-card-header">
                    <div>
                        <h2>
                            <i class="bi bi-info-circle-fill"></i>
                            Backup Information
                        </h2>
                        <p>Important details about this backup system.</p>
                    </div>
                </div>

                <div class="dbb-info-list">
                    <div>
                        <span><i class="bi bi-shield-check"></i></span>
                        <div>
                            <strong>Protected Storage</strong>
                            <small>
                                Backups are stored in a protected storage folder
                                and downloaded only through this authorized page.
                            </small>
                        </div>
                    </div>

                    <div>
                        <span><i class="bi bi-diagram-3-fill"></i></span>
                        <div>
                            <strong>Complete SQL Export</strong>
                            <small>
                                Includes CREATE TABLE, INSERT data and CREATE VIEW statements.
                            </small>
                        </div>
                    </div>

                    <div>
                        <span><i class="bi bi-file-earmark-zip-fill"></i></span>
                        <div>
                            <strong>GZIP Compression</strong>
                            <small>
                                Compressed backups reduce storage and download size
                                when the PHP GZIP extension is available.
                            </small>
                        </div>
                    </div>

                    <div>
                        <span><i class="bi bi-arrow-repeat"></i></span>
                        <div>
                            <strong>Restore Compatible</strong>
                            <small>
                                The SQL backup can be imported through phpMyAdmin
                                or the MySQL command line.
                            </small>
                        </div>
                    </div>
                </div>
            </article>
        </section>

        <section class="dbb-card backup-list-card">
            <div class="dbb-card-header">
                <div>
                    <h2>
                        <i class="bi bi-clock-history"></i>
                        Available Database Backups
                    </h2>
                    <p>
                        Download or remove previously generated database backup files.
                    </p>
                </div>

                <?php if ($backups): ?>
                    <form
                        method="post"
                        id="deleteAllBackupsForm"
                        class="inline-form"
                    >
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= dbb_h($csrfToken) ?>"
                        >
                        <input
                            type="hidden"
                            name="action"
                            value="delete_all_backups"
                        >

                        <button type="submit" class="dbb-button danger">
                            <i class="bi bi-trash3-fill"></i>
                            Delete All
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="dbb-table-toolbar">
                <label>
                    Show
                    <select id="backupPageSize">
                        <option value="10">10</option>
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    entries
                </label>

                <div>
                    <span>Search:</span>
                    <input
                        type="search"
                        id="backupSearch"
                        placeholder="Backup filename"
                    >
                </div>
            </div>

            <div class="dbb-table-wrap">
                <table class="dbb-table" id="backupTable">
                    <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Backup File</th>
                        <th>Format</th>
                        <th>Size</th>
                        <th>Created Date</th>
                        <th>Created Time</th>
                        <th>Actions</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if ($backups): ?>
                        <?php foreach ($backups as $index => $backup): ?>
                            <tr class="backup-row">
                                <td class="serial-number">
                                    <?= $index + 1 ?>
                                </td>

                                <td>
                                    <strong><?= dbb_h($backup['filename']) ?></strong>
                                    <small>
                                        <?= $backup['compressed']
                                            ? 'Compressed database backup'
                                            : 'Standard SQL database backup' ?>
                                    </small>
                                </td>

                                <td>
                                    <span class="format-badge <?= $backup['compressed'] ? 'gzip' : 'sql' ?>">
                                        <?= $backup['compressed'] ? 'SQL.GZ' : 'SQL' ?>
                                    </span>
                                </td>

                                <td>
                                    <?= dbb_h(dbb_format_bytes($backup['size'])) ?>
                                </td>

                                <td>
                                    <?= date('d-m-Y', $backup['modified_at']) ?>
                                </td>

                                <td>
                                    <?= date('h:i A', $backup['modified_at']) ?>
                                </td>

                                <td>
                                    <div class="dbb-actions">
                                        <a
                                            class="dbb-action download"
                                            href="?download=<?= rawurlencode($backup['filename']) ?>"
                                            title="Download backup"
                                        >
                                            <i class="bi bi-download"></i>
                                        </a>

                                        <form
                                            method="post"
                                            class="deleteBackupForm"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= dbb_h($csrfToken) ?>"
                                            >
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete_backup"
                                            >
                                            <input
                                                type="hidden"
                                                name="filename"
                                                value="<?= dbb_h($backup['filename']) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="dbb-action delete"
                                                title="Delete backup"
                                            >
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row">
                            <td colspan="7">
                                No database backups have been created yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="dbb-pagination">
                <span id="backupPageInfo">Showing 0 to 0 of 0 entries</span>

                <div>
                    <button type="button" id="backupPrevious">
                        Previous
                    </button>

                    <button type="button" id="backupNext">
                        Next
                    </button>
                </div>
            </div>
        </section>
    </main>

    <div class="dbb-loading" id="backupLoading" hidden>
        <div>
            <span class="spinner"></span>
            <strong>Creating database backup...</strong>
            <small>
                Keep this page open. Large databases may take several minutes.
            </small>
        </div>
    </div>

    <style>
        .dbb-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: var(--section-gap, 14px);
            margin-bottom: var(--section-gap, 14px);
        }

        .dbb-heading h1 {
            margin: 0;
            color: var(--heading);
            font-size: var(--page-heading-size, 23px);
            font-weight: 800;
            letter-spacing: -.025em;
        }

        .dbb-heading h1 i {
            margin-right: 7px;
            color: var(--primary);
        }

        .dbb-heading p {
            margin: 6px 0 0;
            color: var(--secondary);
            font-size: var(--paragraph-size, 11px);
        }

        .dbb-button {
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 12px;
            color: var(--secondary);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--button-radius);
            cursor: pointer;
            text-decoration: none;
            font-size: var(--button-text-size, 10px);
            font-weight: 750;
        }

        .dbb-button.primary {
            color: #fff;
            background: var(--primary);
            border-color: var(--primary);
        }

        .dbb-button.danger {
            color: #fff;
            background: var(--danger);
            border-color: var(--danger);
        }

        .dbb-button.neutral {
            color: var(--secondary);
            background: var(--card-bg);
        }

        .dbb-alert {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: var(--section-gap, 14px);
            padding: 11px 13px;
            border: 1px solid;
            border-radius: var(--card-radius);
            font-size: var(--paragraph-size, 11px);
            font-weight: 650;
        }

        .dbb-alert.success {
            color: #087a43;
            background: #e8f8ef;
            border-color: #b8e7cc;
        }

        .dbb-alert.error {
            color: #b42318;
            background: #fee9e7;
            border-color: #f6c4bf;
        }

        .dbb-summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: var(--summary-card-gap, 12px);
            margin-bottom: var(--section-gap, 14px);
        }

        .dbb-summary-card {
            min-width: 0;
            min-height: 96px;
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 15px;
            background: var(--summary-card-bg, var(--card-bg));
            border: 1px solid var(--summary-card-border, var(--border));
            border-radius: var(--summary-card-radius, 14px);
            box-shadow: var(--card-shadow);
        }

        .dbb-summary-card > span {
            flex: 0 0 46px;
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            color: #fff;
            border-radius: 50%;
            font-size: 18px;
        }

        .dbb-summary-card.blue > span {
            background: linear-gradient(135deg, #3180fb, #1769f6);
        }

        .dbb-summary-card.green > span {
            background: linear-gradient(135deg, #1bc97d, #0aa85d);
        }

        .dbb-summary-card.purple > span {
            background: linear-gradient(135deg, #7a4df5, #5b2df4);
        }

        .dbb-summary-card.orange > span {
            background: linear-gradient(135deg, #ffad2c, #ff7900);
        }

        .dbb-summary-card > div {
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .dbb-summary-card small {
            color: var(--summary-label-color, var(--secondary));
            font-size: var(--summary-label-size, 10px);
            font-weight: 650;
        }

        .dbb-summary-card strong {
            margin-top: 7px;
            overflow: hidden;
            color: var(--summary-value-color, var(--heading));
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--summary-value-size, 19px);
            line-height: 1.1;
            font-weight: 800;
        }

        .dbb-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(300px, .65fr);
            gap: var(--section-gap, 14px);
            margin-bottom: var(--section-gap, 14px);
        }

        .dbb-card {
            overflow: hidden;
            background: var(--content-card-bg, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
        }

        .dbb-card-header {
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            background: var(--content-card-header-bg, var(--card-bg));
            border-bottom: 1px solid var(--border);
        }

        .dbb-card-header h2 {
            margin: 0;
            color: var(--heading);
            font-size: var(--section-heading-size, 14px);
            font-weight: 800;
        }

        .dbb-card-header h2 i {
            margin-right: 6px;
            color: var(--primary);
        }

        .dbb-card-header p {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: var(--paragraph-size, 11px);
        }

        .dbb-create-body {
            display: grid;
            gap: 15px;
            padding: 17px;
        }

        .dbb-field label {
            display: block;
            margin-bottom: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
            font-weight: 750;
        }

        .dbb-field select {
            width: 100%;
            min-height: 42px;
            padding: 9px 11px;
            color: var(--input-text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--input-radius);
            outline: 0;
            font-size: var(--label-size, 10px);
        }

        .dbb-field select:focus {
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 11%, transparent);
        }

        .dbb-backup-details {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 9px;
        }

        .dbb-backup-details > div {
            min-width: 0;
            padding: 11px;
            background: color-mix(in srgb, var(--page-bg) 62%, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: 9px;
        }

        .dbb-backup-details small {
            display: block;
            color: var(--muted);
            font-size: 9px;
        }

        .dbb-backup-details strong {
            display: block;
            margin-top: 6px;
            overflow: hidden;
            color: var(--heading);
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 11px;
        }

        .dbb-warning {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            padding: 11px 12px;
            color: #8a5a00;
            background: #fff7df;
            border: 1px solid #f1d58a;
            border-radius: 9px;
            font-size: 10px;
            line-height: 1.55;
        }

        .create-button {
            width: 100%;
            min-height: 44px;
        }

        .dbb-info-list {
            display: grid;
            gap: 0;
        }

        .dbb-info-list > div {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 13px 15px;
            border-bottom: 1px solid var(--border);
        }

        .dbb-info-list > div:last-child {
            border-bottom: 0;
        }

        .dbb-info-list > div > span {
            flex: 0 0 36px;
            width: 36px;
            height: 36px;
            display: grid;
            place-items: center;
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 8%, var(--card-bg));
            border-radius: 9px;
            font-size: 14px;
        }

        .dbb-info-list strong {
            display: block;
            color: var(--heading);
            font-size: 10px;
        }

        .dbb-info-list small {
            display: block;
            margin-top: 4px;
            color: var(--muted);
            font-size: 9px;
            line-height: 1.5;
        }

        .backup-list-card {
            margin-bottom: var(--section-gap, 14px);
        }

        .inline-form {
            margin: 0;
        }

        .dbb-table-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border-bottom: 1px solid var(--border);
        }

        .dbb-table-toolbar label,
        .dbb-table-toolbar > div {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
        }

        .dbb-table-toolbar select,
        .dbb-table-toolbar input {
            min-height: 34px;
            padding: 6px 8px;
            color: var(--input-text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--input-radius);
            outline: 0;
            font-size: var(--label-size, 10px);
        }

        .dbb-table-toolbar input {
            width: min(270px, 42vw);
        }

        .dbb-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .dbb-table {
            width: 100%;
            min-width: 920px;
            border-collapse: collapse;
        }

        .dbb-table th,
        .dbb-table td {
            padding: 11px 12px;
            color: var(--secondary);
            text-align: left;
            vertical-align: middle;
            white-space: nowrap;
            border-bottom: 1px solid color-mix(in srgb, var(--border) 78%, transparent);
            font-size: var(--table-text-size, 10px);
        }

        .dbb-table th {
            background: color-mix(in srgb, var(--page-bg) 58%, var(--card-bg));
            font-weight: 750;
        }

        .dbb-table td strong {
            color: var(--heading);
            font-weight: 750;
        }

        .dbb-table td small {
            display: block;
            margin-top: 3px;
            color: var(--muted);
            font-size: max(calc(var(--table-text-size, 10px) - 1px), 8px);
        }

        .format-badge {
            display: inline-flex;
            min-width: 52px;
            justify-content: center;
            padding: 5px 8px;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 800;
        }

        .format-badge.gzip {
            color: #087a43;
            background: #e8f8ef;
        }

        .format-badge.sql {
            color: #1769f6;
            background: #eaf2ff;
        }

        .dbb-actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .dbb-actions form {
            margin: 0;
        }

        .dbb-action {
            width: 31px;
            height: 31px;
            display: grid;
            place-items: center;
            color: #fff;
            border: 0;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
            font-size: 11px;
        }

        .dbb-action.download {
            background: var(--primary);
        }

        .dbb-action.delete {
            background: var(--danger);
        }

        .empty-row td {
            padding: 32px 16px;
            color: var(--muted);
            text-align: center;
        }

        .dbb-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border-top: 1px solid var(--border);
        }

        .dbb-pagination > span {
            color: var(--muted);
            font-size: var(--label-size, 10px);
        }

        .dbb-pagination > div {
            display: flex;
            gap: 6px;
        }

        .dbb-pagination button {
            min-height: 32px;
            padding: 6px 10px;
            color: var(--secondary);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--button-radius);
            cursor: pointer;
            font-size: var(--button-text-size, 10px);
        }

        .dbb-pagination button:disabled {
            cursor: not-allowed;
            opacity: .45;
        }

        .dbb-loading {
            position: fixed;
            z-index: 4000;
            inset: 0;
            display: grid;
            place-items: center;
            padding: 20px;
            background: rgba(15, 23, 42, .58);
            backdrop-filter: blur(4px);
        }

        .dbb-loading[hidden] {
            display: none;
        }

        .dbb-loading > div {
            width: min(420px, 100%);
            display: flex;
            align-items: center;
            flex-direction: column;
            padding: 28px;
            color: var(--heading);
            text-align: center;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 15px;
            box-shadow: 0 24px 70px rgba(15, 23, 42, .25);
        }

        .dbb-loading strong {
            margin-top: 16px;
            font-size: 14px;
        }

        .dbb-loading small {
            margin-top: 7px;
            color: var(--muted);
            font-size: 10px;
            line-height: 1.5;
        }

        .spinner {
            width: 42px;
            height: 42px;
            border: 4px solid color-mix(in srgb, var(--primary) 18%, transparent);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: dbb-spin .75s linear infinite;
        }

        @keyframes dbb-spin {
            to {
                transform: rotate(360deg);
            }
        }

        @media (max-width: 1100px) {
            .dbb-summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .dbb-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 720px) {
            .dbb-heading,
            .dbb-card-header,
            .dbb-table-toolbar,
            .dbb-pagination {
                align-items: stretch;
                flex-direction: column;
            }

            .dbb-summary-grid,
            .dbb-backup-details {
                grid-template-columns: 1fr;
            }

            .dbb-table-toolbar input {
                width: 100%;
            }

            .dbb-button {
                width: 100%;
            }

            .dbb-summary-card strong {
                white-space: normal;
                overflow-wrap: anywhere;
            }
        }
    </style>

    <script>
    (function () {
        "use strict";

        var rows = Array.prototype.slice.call(
            document.querySelectorAll("#backupTable tbody tr.backup-row")
        );

        var state = {
            page: 1,
            size: 25,
            search: ""
        };

        function filteredRows() {
            if (!state.search) {
                return rows;
            }

            return rows.filter(function (row) {
                return row.textContent
                    .toLowerCase()
                    .indexOf(state.search) !== -1;
            });
        }

        function renderRows() {
            var filtered = filteredRows();
            var totalPages = Math.max(
                1,
                Math.ceil(filtered.length / state.size)
            );

            if (state.page > totalPages) {
                state.page = totalPages;
            }

            var start = (state.page - 1) * state.size;
            var visible = filtered.slice(start, start + state.size);

            rows.forEach(function (row) {
                row.hidden = true;
            });

            visible.forEach(function (row, index) {
                row.hidden = false;

                var serial = row.querySelector(".serial-number");

                if (serial) {
                    serial.textContent = start + index + 1;
                }
            });

            document.getElementById("backupPageInfo").textContent =
                filtered.length
                    ? "Showing " + (start + 1) + " to " +
                      (start + visible.length) + " of " +
                      filtered.length + " entries"
                    : "Showing 0 to 0 of 0 entries";

            document.getElementById("backupPrevious").disabled =
                state.page <= 1;

            document.getElementById("backupNext").disabled =
                state.page >= totalPages;
        }

        document.getElementById("backupPageSize")
            .addEventListener("change", function (event) {
                state.size = parseInt(event.target.value || 25, 10);
                state.page = 1;
                renderRows();
            });

        document.getElementById("backupSearch")
            .addEventListener("input", function (event) {
                state.search = event.target.value.toLowerCase().trim();
                state.page = 1;
                renderRows();
            });

        document.getElementById("backupPrevious")
            .addEventListener("click", function () {
                if (state.page > 1) {
                    state.page--;
                    renderRows();
                }
            });

        document.getElementById("backupNext")
            .addEventListener("click", function () {
                var filtered = filteredRows();

                if (state.page * state.size < filtered.length) {
                    state.page++;
                    renderRows();
                }
            });

        document.getElementById("createBackupForm")
            .addEventListener("submit", function () {
                document.getElementById("backupLoading").hidden = false;
            });

        document.querySelectorAll(".deleteBackupForm")
            .forEach(function (form) {
                form.addEventListener("submit", function (event) {
                    if (
                        !window.confirm(
                            "Delete this database backup permanently?"
                        )
                    ) {
                        event.preventDefault();
                    }
                });
            });

        var deleteAllForm = document.getElementById(
            "deleteAllBackupsForm"
        );

        if (deleteAllForm) {
            deleteAllForm.addEventListener("submit", function (event) {
                if (
                    !window.confirm(
                        "Delete all saved database backups permanently?"
                    )
                ) {
                    event.preventDefault();
                }
            });
        }

        renderRows();
    })();
    </script>

    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
