<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../includes/platform-auth.php';

platform_login_check();

if (!function_exists('business_h')) {
    function business_h($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('business_redirect')) {
    function business_redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('business_flash')) {
    function business_flash($type, $message)
    {
        $_SESSION['business_module_flash'] = array(
            'type' => $type,
            'message' => $message
        );
    }
}

if (!function_exists('business_get_flash')) {
    function business_get_flash()
    {
        $flash = isset($_SESSION['business_module_flash']) ? $_SESSION['business_module_flash'] : null;
        unset($_SESSION['business_module_flash']);
        return $flash;
    }
}

if (!function_exists('business_csrf_token')) {
    function business_csrf_token()
    {
        if (empty($_SESSION['business_module_csrf'])) {
            $_SESSION['business_module_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['business_module_csrf'];
    }
}

if (!function_exists('business_verify_csrf')) {
    function business_verify_csrf($token)
    {
        $sessionToken = isset($_SESSION['business_module_csrf']) ? $_SESSION['business_module_csrf'] : '';
        return $sessionToken !== '' && is_string($token) && hash_equals($sessionToken, $token);
    }
}

if (!function_exists('business_query_value')) {
    function business_query_value($pdo, $sql, $params, $default)
    {
        try {
            $statement = $pdo->prepare($sql);
            $statement->execute($params);
            $value = $statement->fetchColumn();
            return $value !== false && $value !== null ? $value : $default;
        } catch (Throwable $exception) {
            return $default;
        }
    }
}

if (!function_exists('business_get_platform_defaults')) {
    function business_get_platform_defaults($pdo)
    {
        $defaults = array(
            'default_subscription_plan' => 'Standard',
            'default_max_branch' => 1,
            'default_max_users' => 5,
            'default_max_customers' => 1000,
            'default_max_schemes' => 100
        );

        try {
            $statement = $pdo->query("SELECT default_subscription_plan, default_max_branch, default_max_users, default_max_customers, default_max_schemes FROM platform_settings WHERE id = 1 LIMIT 1");
            $row = $statement->fetch(PDO::FETCH_ASSOC);
            if (is_array($row)) {
                $defaults = array_merge($defaults, $row);
            }
        } catch (Throwable $exception) {
            // Dynamic theme settings may not have been initialized yet.
        }

        return $defaults;
    }
}

if (!function_exists('business_generate_code')) {
    function business_generate_code($pdo)
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = 'BUS-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $count = (int)business_query_value(
                $pdo,
                'SELECT COUNT(*) FROM businesses WHERE business_code = ?',
                array($code),
                0
            );
            if ($count === 0) {
                return $code;
            }
        }

        return 'BUS-' . date('YmdHis');
    }
}

if (!function_exists('business_fetch')) {
    function business_fetch($pdo, $id)
    {
        $statement = $pdo->prepare('SELECT * FROM businesses WHERE id = ? LIMIT 1');
        $statement->execute(array((int)$id));
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : null;
    }
}

if (!function_exists('business_upload_logo')) {
    function business_upload_logo($fieldName)
    {
        if (
            empty($_FILES[$fieldName]) ||
            !isset($_FILES[$fieldName]['error']) ||
            $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE
        ) {
            return null;
        }

        if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The selected logo could not be uploaded.');
        }

        if ((int)$_FILES[$fieldName]['size'] > (2 * 1024 * 1024)) {
            throw new RuntimeException('The business logo must not exceed 2 MB.');
        }

        $originalName = isset($_FILES[$fieldName]['name']) ? (string)$_FILES[$fieldName]['name'] : '';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = array('jpg', 'jpeg', 'png', 'webp');

        if (!in_array($extension, $allowedExtensions, true)) {
            throw new RuntimeException('Business logo must be a JPG, PNG or WEBP image.');
        }

        $imageInfo = @getimagesize($_FILES[$fieldName]['tmp_name']);
        if ($imageInfo === false) {
            throw new RuntimeException('The selected logo is not a valid image.');
        }

        $uploadDirectory = dirname(__DIR__) . '/uploads/businesses';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
            throw new RuntimeException('Unable to prepare the business logo directory.');
        }

        $fileName = 'business_' . date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $extension;
        $destination = $uploadDirectory . '/' . $fileName;

        if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $destination)) {
            throw new RuntimeException('Unable to save the business logo.');
        }

        return 'uploads/businesses/' . $fileName;
    }
}

if (!function_exists('business_delete_logo')) {
    function business_delete_logo($storedPath)
    {
        if (empty($storedPath)) {
            return;
        }

        $normalized = str_replace('\\', '/', (string)$storedPath);
        if (strpos($normalized, 'uploads/businesses/') !== 0) {
            return;
        }

        $absolutePath = dirname(__DIR__) . '/' . $normalized;
        if (is_file($absolutePath)) {
            @unlink($absolutePath);
        }
    }
}

if (!function_exists('business_logo_url')) {
    function business_logo_url($storedPath)
    {
        if (empty($storedPath)) {
            return '';
        }
        return '../' . ltrim((string)$storedPath, '/');
    }
}

if (!function_exists('business_log_activity')) {
    function business_log_activity($pdo, $businessId, $type, $description)
    {
        try {
            $statement = $pdo->prepare("INSERT INTO activity_logs
                (business_id, branch_id, module, activity_type, description, reference_id, employee_id, employee_name, ip_address, created_at)
                VALUES (?, NULL, 'Businesses', ?, ?, ?, NULL, ?, ?, NOW())");

            $statement->execute(array(
                (int)$businessId,
                $type,
                $description,
                (int)$businessId,
                isset($_SESSION['platform_admin_name']) ? $_SESSION['platform_admin_name'] : 'Super Admin',
                isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null
            ));
        } catch (Throwable $exception) {
            // Activity logging must not block the main action.
        }
    }
}

if (!function_exists('business_status_meta')) {
    function business_status_meta($business)
    {
        $today = date('Y-m-d');
        $status = isset($business['status']) ? $business['status'] : 'Inactive';
        $endDate = isset($business['subscription_end_date']) ? $business['subscription_end_date'] : null;

        if ($status !== 'Active') {
            return array('Inactive', 'danger');
        }

        if (empty($endDate)) {
            return array('Lifetime', 'primary');
        }

        if ($endDate < $today) {
            return array('Expired', 'danger');
        }

        if (!empty($endDate) && $endDate <= date('Y-m-d', strtotime('+30 days'))) {
            return array('Expiring Soon', 'warning');
        }

        return array('Active', 'success');
    }
}

if (!function_exists('business_subscription_progress')) {
    function business_subscription_progress($startDate, $endDate)
    {
        if (empty($startDate) || empty($endDate)) {
            return 0;
        }

        $start = strtotime($startDate);
        $end = strtotime($endDate);
        $now = time();

        if ($start === false || $end === false || $end <= $start) {
            return 0;
        }

        if ($now <= $start) {
            return 0;
        }

        if ($now >= $end) {
            return 100;
        }

        return (int)round((($now - $start) / ($end - $start)) * 100);
    }
}

if (!function_exists('business_initials')) {
    function business_initials($name)
    {
        $initials = '';
        $parts = preg_split('/\s+/', trim((string)$name));
        foreach ($parts as $part) {
            if ($part !== '') {
                $initials .= strtoupper(substr($part, 0, 1));
            }
            if (strlen($initials) >= 2) {
                break;
            }
        }
        return $initials !== '' ? $initials : 'BU';
    }
}

if (!function_exists('business_clean_phone')) {
    function business_clean_phone($value)
    {
        return trim((string)$value);
    }
}

$businessCsrfToken = business_csrf_token();
$platformAdminId = isset($_SESSION['platform_admin_id']) ? (int)$_SESSION['platform_admin_id'] : 0;
