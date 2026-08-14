<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_excel.php';

scheme_require_permission($pdo, 'schemes.view');

$schemeId = max(0, (int)($_GET['id'] ?? 0));
if ($schemeId <= 0) {
    http_response_code(400);
    exit('Invalid scheme.');
}

$scheme = scheme_find($pdo, $schemeId);
if (!$scheme) {
    http_response_code(404);
    exit('Scheme not found in the selected business/branch.');
}

$terms = scheme_terms($pdo, $schemeId);

try {
    $file = scheme_excel_create_workbook($scheme, $terms);
    $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string)($scheme['scheme_name'] ?? 'scheme'));
    $safeName = trim((string)$safeName, '-_');
    if ($safeName === '') {
        $safeName = 'scheme';
    }
    $filename = $safeName . '-plan.xls';

    if (function_exists('business_log_activity')) {
        business_log_activity(
            $pdo,
            'Schemes',
            'Export',
            'Exported scheme plan Excel without customer data: ' . ($scheme['scheme_name'] ?? '') . '.',
            $schemeId
        );
    }

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($file));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    readfile($file);
    @unlink($file);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    exit('Unable to export scheme Excel: ' . scheme_escape($e->getMessage()));
}
