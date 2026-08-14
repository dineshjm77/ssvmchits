<?php
require_once __DIR__ . '/includes/business-auth.php';

$permissionFile = __DIR__ . '/includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

business_login_check(true);

if (function_exists('business_require_permission')) {
    business_require_permission($pdo, 'bidding_sms.view');
} elseif (function_exists('business_can') && !business_can($pdo, 'bidding_sms.view')) {
    http_response_code(403);
    exit('You do not have permission to view Bidding Info SMS.');
}

if (!function_exists('bid_h')) {
    function bid_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('bid_table_exists')) {
    function bid_table_exists(PDO $pdo, string $table): bool
    {
        try {
            $statement = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($table));
            return (bool)$statement->fetchColumn();
        } catch (Throwable $exception) {
            return false;
        }
    }
}

if (!function_exists('bid_columns')) {
    function bid_columns(PDO $pdo, string $table): array
    {
        try {
            $safeTable = str_replace('`', '``', $table);
            $rows = $pdo->query("SHOW COLUMNS FROM `{$safeTable}`")
                ->fetchAll(PDO::FETCH_ASSOC);

            $columns = [];
            foreach ($rows as $row) {
                $columns[(string)$row['Field']] = true;
            }

            return $columns;
        } catch (Throwable $exception) {
            return [];
        }
    }
}

if (!function_exists('bid_phone')) {
    function bid_phone($value): string
    {
        $digits = preg_replace('/\D+/', '', (string)$value);

        if (strlen($digits) === 10) {
            return '91' . $digits;
        }

        if (strlen($digits) === 12 && substr($digits, 0, 2) === '91') {
            return $digits;
        }

        return $digits;
    }
}

if (!function_exists('bid_money')) {
    function bid_money($value): string
    {
        return number_format((float)$value, 2);
    }
}

if (!function_exists('bid_date')) {
    function bid_date($value): string
    {
        if (!$value) {
            return '—';
        }

        $timestamp = strtotime((string)$value);
        return $timestamp ? date('d-m-Y', $timestamp) : '—';
    }
}

if (!function_exists('bid_current_business_id')) {
    function bid_current_business_id(): int
    {
        return function_exists('business_current_id')
            ? (int)business_current_id()
            : (int)($_SESSION['business_id'] ?? 0);
    }
}

if (!function_exists('bid_current_branch_id')) {
    function bid_current_branch_id(): int
    {
        return function_exists('business_current_branch_id')
            ? (int)business_current_branch_id()
            : (int)($_SESSION['branch_id'] ?? 0);
    }
}

$pageTitle = 'Bidding Info SMS';
$pageHeading = 'Bidding Info SMS';

$businessId = bid_current_business_id();
$branchId = bid_current_branch_id();

$selectedDay = trim((string)($_GET['day'] ?? ''));
$search = trim((string)($_GET['search'] ?? ''));
$selectedSchemeId = max(0, (int)($_GET['scheme_id'] ?? 0));
$selectedTermId = max(0, (int)($_GET['term_id'] ?? 0));

$validDays = [];
for ($dayNumber = 1; $dayNumber <= 31; $dayNumber++) {
    $validDays[] = str_pad((string)$dayNumber, 2, '0', STR_PAD_LEFT);
}

if (!in_array($selectedDay, $validDays, true)) {
    $selectedDay = '';
}

$errorMessage = '';
$schemeRows = [];
$selectedTerm = null;
$recipientRows = [];

$termsTableExists = bid_table_exists($pdo, 'chit_scheme_terms');
$schemesTableExists = bid_table_exists($pdo, 'chit_schemes');
$bookingsTableExists = bid_table_exists($pdo, 'tbl_scheme_customer_bookings');

$recipientCountExpression = '0';

if ($bookingsTableExists) {
    $bookingColumns = bid_columns($pdo, 'tbl_scheme_customer_bookings');

    $bookingScope = [
        'b.scheme_id = s.id'
    ];

    if (isset($bookingColumns['business_id'])) {
        $bookingScope[] = 'b.business_id = s.business_id';
    }

    if (isset($bookingColumns['branch_id'])) {
        $bookingScope[] = 'b.branch_id = s.branch_id';
    }

    if (isset($bookingColumns['booking_status'])) {
        $bookingScope[] = "LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'";
    }

    $recipientCountExpression = '(
        SELECT COUNT(*)
        FROM tbl_scheme_customer_bookings b
        WHERE ' . implode(' AND ', $bookingScope) . '
    )';
}

if (!$termsTableExists || !$schemesTableExists) {
    $errorMessage = 'The chit_schemes or chit_scheme_terms table is missing. Create schemes and term schedules first.';
} elseif ($selectedDay !== '') {
    try {
        $where = [
            's.business_id = ?',
            's.branch_id = ?',
            'DAY(t.term_date) = ?',
            't.term_date >= CURDATE()'
        ];

        $params = [
            $businessId,
            $branchId,
            (int)$selectedDay
        ];

        $schemeColumns = bid_columns($pdo, 'chit_schemes');

        if (isset($schemeColumns['deleted_at'])) {
            $where[] = 's.deleted_at IS NULL';
        }

        if (isset($schemeColumns['status'])) {
            $where[] = "LOWER(TRIM(CAST(s.status AS CHAR))) IN ('active', '1', 'yes', 'enabled')";
        }

        if ($search !== '') {
            $where[] = '(
                s.scheme_name LIKE ?
                OR s.scheme_code LIKE ?
                OR CAST(s.scheme_amount AS CHAR) LIKE ?
            )';

            $searchValue = '%' . $search . '%';
            $params[] = $searchValue;
            $params[] = $searchValue;
            $params[] = $searchValue;
        }

        $sql = "
            SELECT
                t.id AS term_id,
                t.term_no,
                t.term_date,
                t.payable_amount,
                t.discount_amount,
                t.payout_amount,
                s.id AS scheme_id,
                s.scheme_code,
                s.scheme_name,
                s.scheme_mode,
                s.scheme_amount,
                s.member_limit,
                s.duration_months,
                s.duration_weeks,
                s.due_frequency,
                {$recipientCountExpression} AS recipient_count
            FROM chit_scheme_terms t
            INNER JOIN chit_schemes s
                ON s.id = t.scheme_id
               AND s.business_id = t.business_id
               AND s.branch_id = t.branch_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY t.term_date ASC, s.scheme_name ASC
            LIMIT 250
        ";

        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $schemeRows = $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $exception) {
        $errorMessage = 'Unable to load bidding schedule: ' . $exception->getMessage();
    }
}

if ($selectedSchemeId > 0 && $selectedTermId > 0 && $termsTableExists && $schemesTableExists) {
    try {
        $schemeColumns = bid_columns($pdo, 'chit_schemes');

        $termWhere = [
            's.id = ?',
            't.id = ?',
            's.business_id = ?',
            's.branch_id = ?'
        ];

        if (isset($schemeColumns['deleted_at'])) {
            $termWhere[] = 's.deleted_at IS NULL';
        }

        $termStatement = $pdo->prepare("
            SELECT
                t.id AS term_id,
                t.term_no,
                t.term_date,
                t.payable_amount,
                t.discount_amount,
                t.payout_amount,
                s.id AS scheme_id,
                s.scheme_code,
                s.scheme_name,
                s.scheme_mode,
                s.scheme_amount,
                s.member_limit,
                s.due_frequency
            FROM chit_scheme_terms t
            INNER JOIN chit_schemes s
                ON s.id = t.scheme_id
               AND s.business_id = t.business_id
               AND s.branch_id = t.branch_id
            WHERE " . implode(' AND ', $termWhere) . "
            LIMIT 1
        ");

        $termStatement->execute([
            $selectedSchemeId,
            $selectedTermId,
            $businessId,
            $branchId
        ]);

        $selectedTerm = $termStatement->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($selectedTerm && $bookingsTableExists) {
            $customerTable = '';

            foreach (['customers', 'tbl_customer'] as $candidateTable) {
                if (bid_table_exists($pdo, $candidateTable)) {
                    $customerTable = $candidateTable;
                    break;
                }
            }

            if ($customerTable !== '') {
                $bookingColumns = bid_columns($pdo, 'tbl_scheme_customer_bookings');
                $customerColumns = bid_columns($pdo, $customerTable);

                $customerNameColumn = isset($customerColumns['name'])
                    ? 'name'
                    : (isset($customerColumns['customer_name']) ? 'customer_name' : '');

                $phoneColumn = isset($customerColumns['phone'])
                    ? 'phone'
                    : (isset($customerColumns['mobile']) ? 'mobile' : '');

                $whatsappColumn = isset($customerColumns['whatsapp'])
                    ? 'whatsapp'
                    : '';

                $customerCodeColumn = isset($customerColumns['customer_code'])
                    ? 'customer_code'
                    : (isset($customerColumns['code']) ? 'code' : '');

                if (
                    $customerNameColumn !== '' &&
                    $phoneColumn !== '' &&
                    isset($bookingColumns['customer_id']) &&
                    isset($bookingColumns['scheme_id'])
                ) {
                    $recipientWhere = [
                        'b.scheme_id = ?'
                    ];

                    $recipientParams = [$selectedSchemeId];

                    if (isset($bookingColumns['business_id'])) {
                        $recipientWhere[] = 'b.business_id = ?';
                        $recipientParams[] = $businessId;
                    }

                    if (isset($bookingColumns['branch_id'])) {
                        $recipientWhere[] = 'b.branch_id = ?';
                        $recipientParams[] = $branchId;
                    }

                    if (isset($bookingColumns['booking_status'])) {
                        $recipientWhere[] = "LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'";
                    }

                    if (isset($customerColumns['business_id'])) {
                        $recipientWhere[] = 'c.business_id = ?';
                        $recipientParams[] = $businessId;
                    }

                    if (isset($customerColumns['branch_id'])) {
                        $recipientWhere[] = 'c.branch_id = ?';
                        $recipientParams[] = $branchId;
                    }

                    if (isset($customerColumns['deleted_at'])) {
                        $recipientWhere[] = 'c.deleted_at IS NULL';
                    }

                    $customerCodeSelect = $customerCodeColumn !== ''
                        ? "c.`{$customerCodeColumn}` AS customer_code"
                        : "'' AS customer_code";

                    $whatsappSelect = $whatsappColumn !== ''
                        ? "c.`{$whatsappColumn}` AS whatsapp"
                        : "'' AS whatsapp";

                    $recipientSql = "
                        SELECT
                            c.id AS customer_id,
                            c.`{$customerNameColumn}` AS customer_name,
                            c.`{$phoneColumn}` AS phone,
                            {$whatsappSelect},
                            {$customerCodeSelect}
                        FROM tbl_scheme_customer_bookings b
                        INNER JOIN `{$customerTable}` c
                            ON c.id = b.customer_id
                        WHERE " . implode(' AND ', $recipientWhere) . "
                        ORDER BY c.`{$customerNameColumn}` ASC
                    ";

                    $recipientStatement = $pdo->prepare($recipientSql);
                    $recipientStatement->execute($recipientParams);
                    $recipientRows = $recipientStatement->fetchAll(PDO::FETCH_ASSOC);
                }
            }
        }
    } catch (Throwable $exception) {
        if ($errorMessage === '') {
            $errorMessage = 'Unable to load scheme customers: ' . $exception->getMessage();
        }
    }
}

$totalUpcomingTerms = count($schemeRows);
$totalRecipients = 0;
$uniqueSchemes = [];

foreach ($schemeRows as $schemeRow) {
    $totalRecipients += (int)$schemeRow['recipient_count'];
    $uniqueSchemes[(int)$schemeRow['scheme_id']] = true;
}

$selectedDayLabel = $selectedDay !== '' ? (int)$selectedDay : 0;

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content">
        <section class="bid-page-heading">
            <div>
                <h1>Bidding Information SMS / WhatsApp</h1>
                <p>
                    Select a date number to view upcoming bidding terms and contact confirmed scheme customers.
                </p>
            </div>
        </section>

        <?php if ($errorMessage !== ''): ?>
            <div class="bid-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span><?= bid_h($errorMessage) ?></span>
            </div>
        <?php endif; ?>

        <section class="bid-stat-grid">
            <article class="bid-stat-card">
                <span class="bid-stat-icon blue">
                    <i class="bi bi-calendar-event-fill"></i>
                </span>
                <div>
                    <small>Selected Date</small>
                    <strong><?= $selectedDayLabel > 0 ? $selectedDayLabel : '—' ?></strong>
                </div>
            </article>

            <article class="bid-stat-card">
                <span class="bid-stat-icon green">
                    <i class="bi bi-grid-3x3-gap-fill"></i>
                </span>
                <div>
                    <small>Matching Schemes</small>
                    <strong><?= number_format(count($uniqueSchemes)) ?></strong>
                </div>
            </article>

            <article class="bid-stat-card">
                <span class="bid-stat-icon orange">
                    <i class="bi bi-calendar-check-fill"></i>
                </span>
                <div>
                    <small>Upcoming Terms</small>
                    <strong><?= number_format($totalUpcomingTerms) ?></strong>
                </div>
            </article>

            <article class="bid-stat-card">
                <span class="bid-stat-icon purple">
                    <i class="bi bi-people-fill"></i>
                </span>
                <div>
                    <small>Confirmed Recipients</small>
                    <strong><?= number_format($totalRecipients) ?></strong>
                </div>
            </article>
        </section>

        <section class="bid-card">
            <div class="bid-card-header">
                <div>
                    <h2>Select Bidding Date</h2>
                    <p>The page shows future scheme terms matching the selected day of the month.</p>
                </div>
            </div>

            <form method="get" class="bid-filter-form">
                <div class="bid-field">
                    <label for="day">Date Number <span>*</span></label>
                    <select name="day" id="day" required>
                        <option value="">Select Date</option>
                        <?php foreach ($validDays as $day): ?>
                            <option value="<?= bid_h($day) ?>" <?= $selectedDay === $day ? 'selected' : '' ?>>
                                <?= (int)$day ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="bid-field">
                    <label for="search">Scheme Search</label>
                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="<?= bid_h($search) ?>"
                        placeholder="Scheme name, code or amount"
                    >
                </div>

                <div class="bid-filter-actions">
                    <button type="submit" class="bid-btn primary">
                        <i class="bi bi-search"></i>
                        Show Schemes
                    </button>

                    <a href="bid_info_sms.php" class="bid-btn">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        Reset
                    </a>
                </div>
            </form>
        </section>

        <section class="bid-card" style="margin-top:var(--section-gap,17px)">
            <div class="bid-card-header">
                <div>
                    <h2>Upcoming Bidding Schedule</h2>
                    <p>
                        <?= $selectedDay !== ''
                            ? 'Future terms falling on date ' . (int)$selectedDay . '.'
                            : 'Select a date number to load schemes.' ?>
                    </p>
                </div>
            </div>

            <div class="bid-table-wrap">
                <table class="bid-table">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Scheme</th>
                        <th>Frequency</th>
                        <th>Scheme Amount</th>
                        <th>Member Limit</th>
                        <th>Term</th>
                        <th>Bidding Date</th>
                        <th>Payable Amount</th>
                        <th>Recipients</th>
                        <th>Action</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if ($schemeRows): ?>
                        <?php foreach ($schemeRows as $index => $row): ?>
                            <?php
                            $rowUrl = 'bid_info_sms.php?' . http_build_query([
                                'day' => $selectedDay,
                                'search' => $search,
                                'scheme_id' => (int)$row['scheme_id'],
                                'term_id' => (int)$row['term_id']
                            ]);
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <div class="bid-scheme-cell">
                                        <span>
                                            <i class="bi <?= $row['due_frequency'] === 'Weekly'
                                                ? 'bi-calendar-week-fill'
                                                : 'bi-calendar3' ?>"></i>
                                        </span>

                                        <div>
                                            <strong><?= bid_h($row['scheme_name']) ?></strong>
                                            <small><?= bid_h($row['scheme_code'] ?: 'No code') ?></small>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="bid-badge">
                                        <?= bid_h($row['due_frequency'] ?: 'Monthly') ?>
                                    </span>
                                </td>

                                <td>₹<?= bid_money($row['scheme_amount']) ?></td>
                                <td><?= number_format((int)$row['member_limit']) ?></td>
                                <td><?= number_format((int)$row['term_no']) ?></td>
                                <td><?= bid_h(bid_date($row['term_date'])) ?></td>
                                <td>₹<?= bid_money($row['payable_amount']) ?></td>
                                <td><?= number_format((int)$row['recipient_count']) ?></td>

                                <td>
                                    <?php if ((int)$row['recipient_count'] > 0): ?>
                                        <a href="<?= bid_h($rowUrl) ?>" class="bid-action-btn" title="View Customers">
                                            <i class="bi bi-send-fill"></i>
                                            Send Message
                                        </a>
                                    <?php else: ?>
                                        <span class="bid-muted">No customers</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10">
                                <div class="bid-empty">
                                    <i class="bi bi-calendar-x"></i>
                                    <strong>
                                        <?= $selectedDay === ''
                                            ? 'Select a date'
                                            : 'No upcoming bidding terms found' ?>
                                    </strong>
                                    <span>
                                        <?= $selectedDay === ''
                                            ? 'Choose a date number above to view matching scheme terms.'
                                            : 'No future active scheme term falls on the selected date.' ?>
                                    </span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if ($selectedTerm): ?>
            <section class="bid-card" id="recipientSection" style="margin-top:var(--section-gap,17px)">
                <div class="bid-card-header recipient-header">
                    <div>
                        <h2>Confirmed Customers</h2>
                        <p>
                            <?= bid_h($selectedTerm['scheme_name']) ?>
                            · Term <?= number_format((int)$selectedTerm['term_no']) ?>
                            · <?= bid_h(bid_date($selectedTerm['term_date'])) ?>
                        </p>
                    </div>

                    <button type="button" class="bid-btn" id="copyCommonMessage">
                        <i class="bi bi-copy"></i>
                        Copy Message
                    </button>
                </div>

                <?php
                $commonMessage = "Bidding Information\n"
                    . "Scheme: " . $selectedTerm['scheme_name'] . "\n"
                    . "Scheme Amount: ₹" . bid_money($selectedTerm['scheme_amount']) . "\n"
                    . "Term No: " . (int)$selectedTerm['term_no'] . "\n"
                    . "Bidding Date: " . bid_date($selectedTerm['term_date']) . "\n"
                    . "Payable Amount: ₹" . bid_money($selectedTerm['payable_amount']) . "\n"
                    . "Please contact the office for further details.";
                ?>

                <textarea id="commonBidMessage" class="bid-message-preview" readonly><?= bid_h($commonMessage) ?></textarea>

                <div class="bid-table-wrap">
                    <table class="bid-table">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Phone</th>
                            <th>WhatsApp</th>
                            <th>SMS</th>
                        </tr>
                        </thead>

                        <tbody>
                        <?php if ($recipientRows): ?>
                            <?php foreach ($recipientRows as $index => $customer): ?>
                                <?php
                                $rawPhone = trim((string)($customer['whatsapp'] ?: $customer['phone']));
                                $sendPhone = bid_phone($rawPhone);

                                $personalMessage = "Dear " . $customer['customer_name'] . ",\n\n"
                                    . $commonMessage;

                                $whatsappUrl = $sendPhone !== ''
                                    ? 'https://wa.me/' . $sendPhone . '?text=' . rawurlencode($personalMessage)
                                    : '';

                                $smsPhone = $sendPhone !== '' ? '+' . $sendPhone : '';
                                $smsUrl = $smsPhone !== ''
                                    ? 'sms:' . $smsPhone . '?body=' . rawurlencode($personalMessage)
                                    : '';
                                ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <div class="bid-customer-cell">
                                            <span>
                                                <?= bid_h(
                                                    strtoupper(
                                                        substr(
                                                            preg_replace('/[^A-Za-z0-9]/', '', $customer['customer_name']),
                                                            0,
                                                            2
                                                        )
                                                    ) ?: 'CU'
                                                ) ?>
                                            </span>

                                            <div>
                                                <strong><?= bid_h($customer['customer_name']) ?></strong>
                                                <small><?= bid_h($customer['customer_code'] ?: 'No code') ?></small>
                                            </div>
                                        </div>
                                    </td>

                                    <td><?= bid_h($customer['phone'] ?: '—') ?></td>

                                    <td>
                                        <?php if ($whatsappUrl !== ''): ?>
                                            <a
                                                href="<?= bid_h($whatsappUrl) ?>"
                                                target="_blank"
                                                rel="noopener"
                                                class="bid-action-btn whatsapp"
                                            >
                                                <i class="bi bi-whatsapp"></i>
                                                WhatsApp
                                            </a>
                                        <?php else: ?>
                                            <span class="bid-muted">No number</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($smsUrl !== ''): ?>
                                            <a href="<?= bid_h($smsUrl) ?>" class="bid-action-btn sms">
                                                <i class="bi bi-chat-dots-fill"></i>
                                                SMS
                                            </a>
                                        <?php else: ?>
                                            <span class="bid-muted">No number</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5">
                                    <div class="bid-empty">
                                        <i class="bi bi-people"></i>
                                        <strong>No confirmed customers found</strong>
                                        <span>Add or confirm customers in this scheme before sending messages.</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <style>
        .bid-page-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: var(--section-gap, 17px);
            margin-bottom: var(--section-gap, 17px);
        }

        .bid-page-heading h1 {
            margin: 0;
            color: var(--heading);
            font-size: var(--page-heading-size, 24px);
            font-weight: 800;
            letter-spacing: -.025em;
        }

        .bid-page-heading p {
            margin: 7px 0 0;
            color: var(--secondary);
            font-size: var(--paragraph-size, 11px);
            line-height: 1.6;
        }

        .bid-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: var(--section-gap, 17px);
            padding: 13px 15px;
            border: 1px solid;
            border-radius: 10px;
            font-size: var(--paragraph-size, 11px);
            line-height: 1.5;
            font-weight: 650;
        }

        .bid-alert.error {
            color: color-mix(in srgb, var(--danger) 78%, #000);
            background: color-mix(in srgb, var(--danger) 7%, var(--card-bg));
            border-color: color-mix(in srgb, var(--danger) 25%, var(--border));
        }

        .bid-stat-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: var(--summary-card-gap, 15px);
            margin-bottom: var(--section-gap, 17px);
        }

        .bid-stat-card {
            min-height: var(--summary-card-height, 108px);
            display: flex;
            align-items: center;
            gap: 13px;
            padding: var(--summary-card-padding-y, 16px) var(--summary-card-padding-x, 16px);
            background: var(--summary-card-bg, var(--card-bg));
            border: 1px solid var(--summary-card-border, var(--border));
            border-radius: var(--summary-card-radius, var(--card-radius));
            box-shadow: var(--card-shadow);
        }

        .bid-stat-icon {
            flex: 0 0 var(--summary-icon-box-size, 45px);
            width: var(--summary-icon-box-size, 45px);
            height: var(--summary-icon-box-size, 45px);
            display: grid;
            place-items: center;
            border-radius: 50%;
            font-size: var(--summary-icon-size, 18px);
        }

        .bid-stat-icon.blue {
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 10%, var(--card-bg));
        }

        .bid-stat-icon.green {
            color: var(--success);
            background: color-mix(in srgb, var(--success) 10%, var(--card-bg));
        }

        .bid-stat-icon.orange {
            color: var(--warning);
            background: color-mix(in srgb, var(--warning) 11%, var(--card-bg));
        }

        .bid-stat-icon.purple {
            color: #7a4df5;
            background: #f0ebff;
        }

        .bid-stat-card > div {
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .bid-stat-card small {
            color: var(--summary-label-color, var(--secondary));
            font-size: var(--summary-label-size, 10px);
            font-weight: 650;
        }

        .bid-stat-card strong {
            margin-top: 7px;
            color: var(--summary-value-color, var(--heading));
            font-size: var(--summary-value-size, 22px);
            line-height: 1;
            font-weight: 800;
        }

        .bid-card {
            overflow: hidden;
            background: var(--content-card-bg, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
        }

        .bid-card-header {
            min-height: 66px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding:
                var(--content-card-header-padding-y, 14px)
                var(--content-card-header-padding-x, 17px);
            background: var(--content-card-header-bg, var(--card-bg));
            border-bottom: 1px solid var(--border);
        }

        .bid-card-header h2 {
            margin: 0;
            color: var(--heading);
            font-size: var(--section-heading-size, 14px);
            font-weight: 800;
        }

        .bid-card-header p {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: var(--paragraph-size, 11px);
        }

        .bid-filter-form {
            display: grid;
            grid-template-columns: minmax(170px, .55fr) minmax(240px, 1fr) auto;
            gap: 12px;
            align-items: end;
            padding:
                var(--content-card-body-padding-y, 17px)
                var(--content-card-body-padding-x, 17px);
        }

        .bid-field label {
            display: block;
            margin-bottom: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
            font-weight: 700;
        }

        .bid-field label span {
            color: var(--danger);
        }

        .bid-field input,
        .bid-field select {
            width: 100%;
            min-height: 42px;
            padding: 10px 12px;
            color: var(--input-text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--input-radius);
            outline: 0;
            font-size: var(--label-size, 10px);
        }

        .bid-field input:focus,
        .bid-field select:focus {
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 11%, transparent);
        }

        .bid-filter-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .bid-btn,
        .bid-action-btn {
            min-height: 39px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 13px;
            color: var(--text);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--button-radius);
            text-decoration: none;
            cursor: pointer;
            font-size: var(--button-text-size, 10px);
            font-weight: 700;
        }

        .bid-btn.primary {
            color: #fff;
            background: var(--primary);
            border-color: var(--primary);
        }

        .bid-action-btn {
            min-height: 32px;
            padding: 6px 9px;
        }

        .bid-action-btn.whatsapp {
            color: #137c3e;
            background: #e8f8ee;
            border-color: #bce8ca;
        }

        .bid-action-btn.sms {
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 7%, var(--card-bg));
            border-color: color-mix(in srgb, var(--primary) 22%, var(--border));
        }

        .bid-table-wrap {
            overflow-x: auto;
        }

        .bid-table {
            width: 100%;
            border-collapse: collapse;
        }

        .bid-table th,
        .bid-table td {
            padding: 12px 13px;
            color: var(--secondary);
            text-align: left;
            vertical-align: middle;
            white-space: nowrap;
            border-bottom: 1px solid color-mix(in srgb, var(--border) 78%, transparent);
            font-size: var(--table-text-size, 10px);
        }

        .bid-table th {
            color: var(--secondary);
            background: color-mix(in srgb, var(--page-bg) 57%, var(--card-bg));
            font-weight: 750;
        }

        .bid-scheme-cell,
        .bid-customer-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .bid-scheme-cell > span,
        .bid-customer-cell > span {
            flex: 0 0 39px;
            width: 39px;
            height: 39px;
            display: grid;
            place-items: center;
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
            border-radius: 10px;
            font-size: 14px;
            font-weight: 800;
        }

        .bid-scheme-cell > div,
        .bid-customer-cell > div {
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .bid-scheme-cell strong,
        .bid-customer-cell strong {
            color: var(--heading);
            font-size: var(--table-text-size, 10px);
        }

        .bid-scheme-cell small,
        .bid-customer-cell small {
            margin-top: 4px;
            color: var(--muted);
            font-size: max(calc(var(--table-text-size, 10px) - 1px), 9px);
        }

        .bid-badge {
            display: inline-flex;
            align-items: center;
            padding: 5px 8px;
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 8%, var(--card-bg));
            border-radius: 999px;
            font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
            font-weight: 750;
        }

        .bid-muted {
            color: var(--muted);
            font-size: var(--label-size, 10px);
        }

        .bid-empty {
            padding: 38px 20px;
            color: var(--muted);
            text-align: center;
        }

        .bid-empty i {
            display: block;
            margin-bottom: 10px;
            font-size: 29px;
        }

        .bid-empty strong {
            display: block;
            color: var(--secondary);
            font-size: var(--section-heading-size, 14px);
        }

        .bid-empty span {
            display: block;
            margin-top: 6px;
            font-size: var(--paragraph-size, 11px);
        }

        .bid-message-preview {
            width: calc(100% - 34px);
            min-height: 128px;
            margin: 17px;
            padding: 13px;
            color: var(--input-text);
            background: color-mix(in srgb, var(--page-bg) 50%, var(--input-bg));
            border: 1px solid var(--input-border);
            border-radius: var(--input-radius);
            resize: vertical;
            outline: 0;
            font-size: var(--paragraph-size, 11px);
            line-height: 1.65;
        }

        @media (max-width: 1100px) {
            .bid-stat-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .bid-filter-form {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .bid-filter-actions {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 650px) {
            .bid-stat-grid,
            .bid-filter-form {
                grid-template-columns: 1fr;
            }

            .bid-filter-actions {
                grid-column: auto;
            }

            .bid-filter-actions > * {
                flex: 1;
            }

            .recipient-header {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>

    <script>
    (function () {
        "use strict";

        var daySelect = document.getElementById("day");
        var copyButton = document.getElementById("copyCommonMessage");
        var messageBox = document.getElementById("commonBidMessage");
        var recipientSection = document.getElementById("recipientSection");

        if (daySelect) {
            daySelect.addEventListener("change", function () {
                if (daySelect.value !== "") {
                    daySelect.form.submit();
                }
            });
        }

        if (copyButton && messageBox) {
            copyButton.addEventListener("click", function () {
                var message = messageBox.value;

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(message).then(function () {
                        copyButton.innerHTML = '<i class="bi bi-check-circle-fill"></i> Copied';
                    });
                } else {
                    messageBox.focus();
                    messageBox.select();
                    document.execCommand("copy");
                    copyButton.innerHTML = '<i class="bi bi-check-circle-fill"></i> Copied';
                }

                window.setTimeout(function () {
                    copyButton.innerHTML = '<i class="bi bi-copy"></i> Copy Message';
                }, 1800);
            });
        }

        if (recipientSection) {
            window.setTimeout(function () {
                recipientSection.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            }, 180);
        }
    })();
    </script>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
