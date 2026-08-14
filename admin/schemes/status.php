<?php
require_once __DIR__ . '/_bootstrap.php';

scheme_require_permission($pdo, 'schemes.status');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    scheme_redirect('index.php');
}

try {
    business_verify_csrf();

    $schemeId = max(0, (int)($_POST['id'] ?? 0));
    $requestedStatus = scheme_status($_POST['status'] ?? 'Inactive');

    if ($schemeId <= 0) {
        throw new RuntimeException('Invalid scheme selected.');
    }

    $scheme = scheme_find($pdo, $schemeId);

    if (!$scheme) {
        throw new RuntimeException('Scheme not found in the selected branch.');
    }

    $databaseStatus = scheme_status_db_value($pdo, $requestedStatus);

    $statement = $pdo->prepare(
        "UPDATE chit_schemes
         SET status = ?,
             updated_by = ?,
             updated_at = NOW()
         WHERE id = ?
           AND business_id = ?
           AND branch_id = ?
           AND deleted_at IS NULL"
    );

    $statement->execute([
        $databaseStatus,
        business_current_user_id() ?: null,
        $schemeId,
        business_current_id(),
        business_current_branch_id()
    ]);

    $updatedScheme = scheme_find($pdo, $schemeId);

    if (!$updatedScheme) {
        throw new RuntimeException('Scheme status was not updated.');
    }

    $savedStatus = scheme_status($updatedScheme['status'] ?? null);

    if ($savedStatus !== $requestedStatus) {
        throw new RuntimeException(
            'The database status column did not accept the requested value. ' .
            'Current saved status: ' . $savedStatus . '.'
        );
    }

    business_log_activity(
        $pdo,
        'Schemes',
        $requestedStatus === 'Active' ? 'Activate' : 'Deactivate',
        ($requestedStatus === 'Active' ? 'Activated scheme ' : 'Deactivated scheme ') .
            $scheme['scheme_name'] . '.',
        $schemeId
    );

    scheme_flash(
        'success',
        'Scheme status changed to ' . $requestedStatus . ' successfully.'
    );
} catch (Throwable $exception) {
    scheme_flash('error', $exception->getMessage());
}

scheme_redirect('index.php');
