<?php
date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/includes/business-auth.php';

$permissionFile = __DIR__ . '/includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

business_login_check(true);

function cr_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function cr_business_id(): int
{
    return function_exists('business_current_id')
        ? (int)business_current_id()
        : (int)($_SESSION['business_id'] ?? 0);
}

function cr_branch_id(): int
{
    return function_exists('business_current_branch_id')
        ? (int)business_current_branch_id()
        : (int)($_SESSION['branch_id'] ?? 0);
}

function cr_json(array $data, int $status = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function cr_active(string $column): string
{
    return "LOWER(TRIM(CAST({$column} AS CHAR))) IN ('1','active','yes','enabled')";
}

$businessId = cr_business_id();
$branchId = cr_branch_id();

if ($businessId <= 0 || $branchId <= 0) {
    http_response_code(400);
    exit('Select a valid business branch first.');
}

/* --------------------------------------------------------------------------
   SAME-PAGE AJAX
-------------------------------------------------------------------------- */
$ajax = trim((string)($_GET['ajax'] ?? ''));

if ($ajax !== '') {
    ini_set('display_errors', '0');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    try {
        if ($ajax === 'customers') {
            $search = trim((string)($_GET['q'] ?? ''));

            $where = [
                'b.business_id = ?',
                'b.branch_id = ?',
                "LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'",
                'b.deleted_at IS NULL',
                'c.deleted_at IS NULL',
                's.deleted_at IS NULL',
                cr_active('c.status'),
                cr_active('s.status')
            ];

            $params = [$businessId, $branchId];

            if ($search !== '') {
                $where[] = "(
                    c.name LIKE ?
                    OR c.customer_code LIKE ?
                    OR c.phone LIKE ?
                    OR c.phone2 LIKE ?
                    OR c.mobile LIKE ?
                    OR c.city LIKE ?
                )";

                $like = '%' . $search . '%';

                for ($i = 0; $i < 6; $i++) {
                    $params[] = $like;
                }
            }

            $stmt = $pdo->prepare("
                SELECT DISTINCT
                    c.id,
                    c.customer_code,
                    c.name,
                    COALESCE(NULLIF(c.phone,''), NULLIF(c.mobile,''), '') AS phone,
                    COALESCE(c.phone2, '') AS phone2,
                    COALESCE(c.city, '') AS city,
                    COALESCE(c.state, '') AS state,
                    GREATEST(
                        COALESCE((
                            SELECT SUM(
                                CASE
                                    WHEN COALESCE(t2.payable_amount,0) > 0
                                        THEN t2.payable_amount
                                    WHEN COALESCE(s2.per_term_amount,0) > 0
                                        THEN s2.per_term_amount
                                    WHEN COALESCE(s2.member_limit,0) > 0
                                        THEN s2.scheme_amount / s2.member_limit
                                    ELSE 0
                                END
                            )
                            FROM tbl_scheme_customer_bookings b2
                            INNER JOIN chit_schemes s2
                                ON s2.id = b2.scheme_id
                               AND s2.business_id = b2.business_id
                               AND s2.branch_id = b2.branch_id
                            INNER JOIN chit_scheme_terms t2
                                ON t2.scheme_id = s2.id
                               AND t2.business_id = s2.business_id
                               AND t2.branch_id = s2.branch_id
                            WHERE b2.business_id = c.business_id
                              AND b2.branch_id = c.branch_id
                              AND b2.customer_id = c.id
                              AND LOWER(TRIM(CAST(b2.booking_status AS CHAR))) = 'confirmed'
                              AND b2.deleted_at IS NULL
                        ),0)
                        -
                        COALESCE((
                            SELECT SUM(p2.amount)
                            FROM tbl_scheme_payments p2
                            WHERE p2.business_id = c.business_id
                              AND p2.branch_id = c.branch_id
                              AND p2.customer_id = c.id
                              AND COALESCE(p2.scheme_id,0) != 0
                              AND (
                                  p2.status = 'Active'
                                  OR p2.status IS NULL
                                  OR p2.status = ''
                              )
                        ),0),
                        0
                    ) AS balance_amount
                FROM tbl_scheme_customer_bookings b
                INNER JOIN customers c
                    ON c.id = b.customer_id
                   AND c.business_id = b.business_id
                   AND c.branch_id = b.branch_id
                INNER JOIN chit_schemes s
                    ON s.id = b.scheme_id
                   AND s.business_id = b.business_id
                   AND s.branch_id = b.branch_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY c.name ASC
                LIMIT 100
            ");

            $stmt->execute($params);

            cr_json([
                'status' => 200,
                'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
            ]);
        }

        if ($ajax === 'schemes') {
            $customerId = (int)($_GET['customer_id'] ?? 0);

            if ($customerId <= 0) {
                cr_json(['status' => 200, 'data' => []]);
            }

            $stmt = $pdo->prepare("
                SELECT DISTINCT
                    s.id,
                    s.scheme_code,
                    s.scheme_name,
                    s.scheme_mode,
                    s.scheme_amount,
                    s.member_limit,
                    s.due_frequency,
                    s.per_term_amount,
                    GREATEST(
                        COALESCE((
                            SELECT SUM(
                                CASE
                                    WHEN COALESCE(t2.payable_amount,0) > 0
                                        THEN t2.payable_amount
                                    WHEN COALESCE(s.per_term_amount,0) > 0
                                        THEN s.per_term_amount
                                    WHEN COALESCE(s.member_limit,0) > 0
                                        THEN s.scheme_amount / s.member_limit
                                    ELSE 0
                                END
                            )
                            FROM chit_scheme_terms t2
                            WHERE t2.business_id = s.business_id
                              AND t2.branch_id = s.branch_id
                              AND t2.scheme_id = s.id
                        ),0)
                        -
                        COALESCE((
                            SELECT SUM(p2.amount)
                            FROM tbl_scheme_payments p2
                            WHERE p2.business_id = s.business_id
                              AND p2.branch_id = s.branch_id
                              AND p2.customer_id = b.customer_id
                              AND p2.tbl_scheme_id = s.id
                              AND COALESCE(p2.scheme_id,0) != 0
                              AND (
                                  p2.status = 'Active'
                                  OR p2.status IS NULL
                                  OR p2.status = ''
                              )
                        ),0),
                        0
                    ) AS balance_amount
                FROM tbl_scheme_customer_bookings b
                INNER JOIN chit_schemes s
                    ON s.id = b.scheme_id
                   AND s.business_id = b.business_id
                   AND s.branch_id = b.branch_id
                WHERE b.business_id = ?
                  AND b.branch_id = ?
                  AND b.customer_id = ?
                  AND LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'
                  AND b.deleted_at IS NULL
                  AND s.deleted_at IS NULL
                  AND " . cr_active('s.status') . "
                ORDER BY s.scheme_name ASC
            ");

            $stmt->execute([$businessId, $branchId, $customerId]);

            cr_json([
                'status' => 200,
                'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
            ]);
        }

        if ($ajax === 'terms') {
            $customerId = (int)($_GET['customer_id'] ?? 0);
            $schemeId = (int)($_GET['scheme_id'] ?? 0);

            if ($customerId <= 0 || $schemeId <= 0) {
                cr_json(['status' => 200, 'data' => []]);
            }

            $booking = $pdo->prepare("
                SELECT id
                FROM tbl_scheme_customer_bookings
                WHERE business_id = ?
                  AND branch_id = ?
                  AND customer_id = ?
                  AND scheme_id = ?
                  AND LOWER(TRIM(CAST(booking_status AS CHAR))) = 'confirmed'
                  AND deleted_at IS NULL
                LIMIT 1
            ");

            $booking->execute([$businessId, $branchId, $customerId, $schemeId]);

            if (!$booking->fetchColumn()) {
                cr_json([
                    'status' => 404,
                    'message' => 'Confirmed scheme booking was not found.'
                ], 404);
            }

            $stmt = $pdo->prepare("
                SELECT
                    t.id AS term_id,
                    t.term_no,
                    t.term_date,
                    t.payable_amount,
                    t.discount_amount,
                    t.payout_amount,
                    CASE
                        WHEN COALESCE(t.payable_amount,0) > 0
                            THEN t.payable_amount
                        WHEN COALESCE(s.per_term_amount,0) > 0
                            THEN s.per_term_amount
                        WHEN COALESCE(s.member_limit,0) > 0
                            THEN s.scheme_amount / s.member_limit
                        ELSE 0
                    END AS scheduled_amount,
                    COALESCE((
                        SELECT SUM(p.amount)
                        FROM tbl_scheme_payments p
                        WHERE p.business_id = t.business_id
                          AND p.branch_id = t.branch_id
                          AND p.customer_id = ?
                          AND p.tbl_scheme_id = t.scheme_id
                          AND p.scheme_id = t.id
                          AND (
                              p.status = 'Active'
                              OR p.status IS NULL
                              OR p.status = ''
                          )
                    ),0) AS paid_amount
                FROM chit_scheme_terms t
                INNER JOIN chit_schemes s
                    ON s.id = t.scheme_id
                   AND s.business_id = t.business_id
                   AND s.branch_id = t.branch_id
                WHERE t.business_id = ?
                  AND t.branch_id = ?
                  AND t.scheme_id = ?
                ORDER BY t.term_no ASC, t.term_date ASC, t.id ASC
            ");

            $stmt->execute([$customerId, $businessId, $branchId, $schemeId]);

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as &$row) {
                $row['balance_amount'] = max(
                    (float)$row['scheduled_amount'] - (float)$row['paid_amount'],
                    0
                );
            }
            unset($row);

            cr_json(['status' => 200, 'data' => $rows]);
        }

        cr_json([
            'status' => 400,
            'message' => 'Invalid request.'
        ], 400);
    } catch (Throwable $exception) {
        cr_json([
            'status' => 500,
            'message' => $exception->getMessage()
        ], 500);
    }
}

$pageTitle = 'Call Details';
$pageHeading = 'Call Details';

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content call-page">
        <section class="call-heading">
            <div>
                <h1><i class="bi bi-telephone-fill"></i> Call Details</h1>
                <p>Select the customer, customer scheme and scheme schedule term.</p>
            </div>

            <div class="call-actions">
                <a href="updated_chit_taken_info.php" class="call-button success">
                    <i class="bi bi-arrow-repeat"></i>
                    Bidding
                </a>

                <a href="schemes/" id="schemeBack" class="call-button primary">
                    <i class="bi bi-list-ul"></i>
                    Back to Scheme List
                </a>
            </div>
        </section>

        <section class="call-card">
            <div class="call-card-head">
                <div>
                    <h2>Customer and Scheme Selection</h2>
                    <p>Search and selection are available inside the same input.</p>
                </div>
            </div>

            <div class="call-grid">
                <div class="call-field">
                    <label>
                        Select Customer
                        <span>(Name - Phone - Balance Amount)</span>
                    </label>

                    <div class="call-select" id="customerSelect">
                        <div class="call-input">
                            <i class="bi bi-search"></i>

                            <input
                                type="search"
                                id="customerSearch"
                                placeholder="Search customer name, code or phone"
                                autocomplete="off"
                            >

                            <button type="button" data-clear="customer">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>

                        <input type="hidden" id="customerId">

                        <div class="call-options" id="customerOptions">
                            <div class="call-option-empty">
                                Click or type to load customers.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="call-field">
                    <label>
                        Select Scheme
                        <span>(Scheme Name - Balance Amount)</span>
                    </label>

                    <div class="call-select disabled" id="schemeSelect">
                        <div class="call-input">
                            <i class="bi bi-search"></i>

                            <input
                                type="search"
                                id="schemeSearch"
                                placeholder="Select customer first"
                                autocomplete="off"
                                disabled
                            >

                            <button type="button" data-clear="scheme">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>

                        <input type="hidden" id="schemeId">

                        <div class="call-options" id="schemeOptions">
                            <div class="call-option-empty">
                                Select customer first.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="call-field">
                    <label>
                        Scheme Schedule
                        <span>(Term No - Schedule Date - Balance)</span>
                    </label>

                    <select id="termSelect" disabled>
                        <option value="">Select customer and scheme first</option>
                    </select>
                </div>
            </div>

            <div class="call-summary" id="termSummary" hidden>
                <div class="green">
                    <small>Payable Amount</small>
                    <strong id="payableAmount">₹0.00</strong>
                </div>

                <div class="orange">
                    <small>Discount Amount</small>
                    <strong id="discountAmount">₹0.00</strong>
                </div>

                <div class="blue">
                    <small>Payout Amount</small>
                    <strong id="payoutAmount">₹0.00</strong>
                </div>

                <div class="purple">
                    <small>Paid Amount</small>
                    <strong id="paidAmount">₹0.00</strong>
                </div>

                <div class="red">
                    <small>Balance Amount</small>
                    <strong id="balanceAmount">₹0.00</strong>
                </div>
            </div>
        </section>

        <section id="customerCall"></section>
    </main>

    <style>
        .call-heading {
            display:flex;
            align-items:flex-start;
            justify-content:space-between;
            gap:14px;
            margin-bottom:14px;
        }

        .call-heading h1 {
            margin:0;
            color:var(--heading);
            font-size:var(--page-heading-size,23px);
            font-weight:800;
        }

        .call-heading h1 i {
            color:var(--primary);
            margin-right:5px;
        }

        .call-heading p {
            margin:6px 0 0;
            color:var(--secondary);
            font-size:var(--paragraph-size,11px);
        }

        .call-actions {
            display:flex;
            flex-wrap:wrap;
            gap:8px;
        }

        .call-button {
            min-height:40px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:7px;
            padding:9px 13px;
            color:#fff;
            border:1px solid;
            border-radius:var(--button-radius);
            text-decoration:none;
            font-size:var(--button-text-size,10px);
            font-weight:750;
        }

        .call-button.success {
            background:var(--success);
            border-color:var(--success);
        }

        .call-button.primary {
            background:var(--primary);
            border-color:var(--primary);
        }

        .call-card {
            margin-bottom:14px;
            overflow:visible;
            background:var(--card-bg);
            border:1px solid var(--border);
            border-radius:var(--card-radius);
            box-shadow:var(--card-shadow);
        }

        .call-card-head {
            padding:14px 16px;
            border-bottom:1px solid var(--border);
        }

        .call-card-head h2 {
            margin:0;
            color:var(--heading);
            font-size:var(--section-heading-size,14px);
            font-weight:800;
        }

        .call-card-head p {
            margin:5px 0 0;
            color:var(--muted);
            font-size:var(--paragraph-size,11px);
        }

        .call-grid {
            display:grid;
            grid-template-columns:repeat(3,minmax(0,1fr));
            gap:14px;
            padding:17px;
        }

        .call-field {
            position:relative;
        }

        .call-field label {
            display:block;
            margin-bottom:7px;
            color:var(--secondary);
            font-size:var(--label-size,10px);
            font-weight:750;
        }

        .call-field label span {
            color:var(--primary);
        }

        .call-select {
            position:relative;
        }

        .call-select.disabled {
            opacity:.7;
        }

        .call-input {
            min-height:44px;
            display:flex;
            align-items:center;
            gap:9px;
            padding:0 11px;
            background:var(--input-bg);
            border:1px solid var(--input-border);
            border-radius:var(--input-radius);
        }

        .call-input:focus-within {
            border-color:var(--input-focus);
            box-shadow:0 0 0 3px color-mix(in srgb,var(--input-focus) 12%,transparent);
        }

        .call-input > i {
            color:var(--muted);
        }

        .call-input input {
            flex:1;
            min-width:0;
            height:42px;
            color:var(--input-text);
            background:transparent;
            border:0;
            outline:0;
            font-size:var(--label-size,10px);
        }

        .call-input button {
            width:28px;
            height:28px;
            display:grid;
            place-items:center;
            color:var(--muted);
            background:transparent;
            border:0;
            cursor:pointer;
        }

        .call-options {
            position:absolute;
            z-index:100;
            top:calc(100% + 6px);
            left:0;
            right:0;
            max-height:320px;
            display:none;
            overflow-y:auto;
            background:var(--card-bg);
            border:1px solid var(--border);
            border-radius:11px;
            box-shadow:0 18px 45px rgba(28,21,84,.15);
        }

        .call-select.open .call-options {
            display:block;
        }

        .call-option {
            width:100%;
            display:flex;
            align-items:center;
            gap:11px;
            padding:11px 12px;
            text-align:left;
            background:transparent;
            border:0;
            border-bottom:1px solid var(--border);
            cursor:pointer;
        }

        .call-option:hover {
            background:color-mix(in srgb,var(--primary) 6%,var(--card-bg));
        }

        .call-option > span {
            flex:0 0 38px;
            width:38px;
            height:38px;
            display:grid;
            place-items:center;
            color:var(--primary);
            background:color-mix(in srgb,var(--primary) 9%,var(--card-bg));
            border-radius:10px;
            font-weight:800;
        }

        .call-option > div {
            min-width:0;
            display:flex;
            flex-direction:column;
        }

        .call-option strong {
            color:var(--heading);
            font-size:var(--label-size,10px);
        }

        .call-option small {
            margin-top:4px;
            color:var(--muted);
            font-size:9px;
        }

        .call-option-empty {
            padding:20px 12px;
            color:var(--muted);
            text-align:center;
            font-size:var(--paragraph-size,11px);
        }

        .call-field select {
            width:100%;
            min-height:44px;
            padding:10px 11px;
            color:var(--input-text);
            background:var(--input-bg);
            border:1px solid var(--input-border);
            border-radius:var(--input-radius);
            outline:0;
            font-size:var(--label-size,10px);
        }

        .call-summary {
            display:flex;
            flex-wrap:wrap;
            gap:7px;
            padding:0 17px 17px;
        }

        .call-summary > div {
            min-width:165px;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:10px;
            padding:9px 12px;
            color:#fff;
            border-radius:7px;
        }

        .call-summary small {
            font-size:9px;
            font-weight:700;
        }

        .call-summary strong {
            font-size:12px;
            font-weight:800;
        }

        .call-summary .green { background:#0aa85d; }
        .call-summary .orange { background:#ff8800; }
        .call-summary .blue { background:#09a9dc; }
        .call-summary .purple { background:#6c42e8; }
        .call-summary .red { background:#e5484d; }

        .call-message {
            padding:30px 18px;
            color:var(--muted);
            text-align:center;
            background:var(--card-bg);
            border:1px solid var(--border);
            border-radius:var(--card-radius);
            box-shadow:var(--card-shadow);
            font-size:var(--paragraph-size,11px);
            font-weight:650;
        }

        @media (max-width:1000px) {
            .call-grid {
                grid-template-columns:1fr;
            }
        }

        @media (max-width:700px) {
            .call-heading {
                flex-direction:column;
            }
        }
    </style>

    <script>
    (function () {
        "use strict";

        var customerSelect = document.getElementById("customerSelect");
        var customerSearch = document.getElementById("customerSearch");
        var customerId = document.getElementById("customerId");
        var customerOptions = document.getElementById("customerOptions");

        var schemeSelect = document.getElementById("schemeSelect");
        var schemeSearch = document.getElementById("schemeSearch");
        var schemeId = document.getElementById("schemeId");
        var schemeOptions = document.getElementById("schemeOptions");

        var termSelect = document.getElementById("termSelect");
        var termSummary = document.getElementById("termSummary");
        var customerCall = document.getElementById("customerCall");
        var schemeBack = document.getElementById("schemeBack");

        var currentCustomer = null;
        var currentScheme = null;
        var currentTerms = [];
        var currentTerm = null;
        var timer = null;

        function html(value) {
            return String(value == null ? "" : value)
                .replace(/&/g,"&amp;")
                .replace(/</g,"&lt;")
                .replace(/>/g,"&gt;")
                .replace(/"/g,"&quot;")
                .replace(/'/g,"&#039;");
        }

        function money(value) {
            return "₹" + parseFloat(value || 0).toLocaleString("en-IN", {
                minimumFractionDigits:2,
                maximumFractionDigits:2
            });
        }

        function dateText(value) {
            var parts = String(value || "").split("-");
            return parts.length === 3
                ? parts[2] + "-" + parts[1] + "-" + parts[0]
                : value || "—";
        }

        var ajaxEndpoint = window.location.pathname;

        function request(url) {
            return fetch(url, {
                cache: "no-store",
                credentials: "same-origin",
                headers: {
                    "X-Requested-With": "XMLHttpRequest",
                    "Accept": "application/json"
                }
            }).then(function (response) {
                return response.text().then(function (responseText) {
                    var data;

                    try {
                        data = JSON.parse(responseText);
                    } catch (error) {
                        var cleanText = String(responseText || "")
                            .replace(/<script[\s\S]*?<\/script>/gi, "")
                            .replace(/<style[\s\S]*?<\/style>/gi, "")
                            .replace(/<[^>]+>/g, " ")
                            .replace(/\s+/g, " ")
                            .trim();

                        if (response.redirected) {
                            throw new Error(
                                "The AJAX request was redirected. Please log in again and refresh this page."
                            );
                        }

                        throw new Error(
                            cleanText
                                ? "Server returned HTML instead of JSON: " + cleanText.substring(0, 220)
                                : "Server returned an invalid JSON response. HTTP " + response.status + "."
                        );
                    }

                    if (
                        !response.ok ||
                        !data ||
                        parseInt(data.status || 200, 10) >= 400
                    ) {
                        throw new Error(
                            data && data.message
                                ? data.message
                                : "Request failed. HTTP " + response.status + "."
                        );
                    }

                    return data;
                });
            });
        }

        function initials(name) {
            var parts = String(name || "")
                .replace(/[^A-Za-z0-9 ]/g," ")
                .trim()
                .split(/\s+/)
                .filter(Boolean);

            return (
                (parts[0] ? parts[0].charAt(0) : "") +
                (parts[1] ? parts[1].charAt(0) : "")
            ).toUpperCase() || "CU";
        }

        function loadCustomers(query) {
            customerOptions.innerHTML =
                '<div class="call-option-empty">Loading customers...</div>';

            request(
                ajaxEndpoint + "?ajax=customers&q=" +
                encodeURIComponent(query || "")
            ).then(function (response) {
                var rows = response.data || [];

                if (!rows.length) {
                    customerOptions.innerHTML =
                        '<div class="call-option-empty">No confirmed customer found.</div>';
                    return;
                }

                customerOptions.innerHTML = rows.map(function (row) {
                    return (
                        '<button type="button" class="call-option" ' +
                        'data-customer=\'' + html(JSON.stringify(row)) + '\'>' +
                            '<span>' + html(initials(row.name)) + '</span>' +
                            '<div>' +
                                '<strong>' + html(row.name) + '</strong>' +
                                '<small>' +
                                    html(row.customer_code || "No code") +
                                    " · " + html(row.phone || row.phone2 || "No phone") +
                                    " · Balance: " + money(row.balance_amount) +
                                '</small>' +
                            '</div>' +
                        '</button>'
                    );
                }).join("");
            }).catch(function (error) {
                customerOptions.innerHTML =
                    '<div class="call-option-empty">' + html(error.message) + '</div>';
            });
        }

        function loadSchemes() {
            schemeOptions.innerHTML =
                '<div class="call-option-empty">Loading schemes...</div>';

            request(
                ajaxEndpoint + "?ajax=schemes&customer_id=" +
                encodeURIComponent(customerId.value)
            ).then(function (response) {
                var rows = response.data || [];

                if (!rows.length) {
                    schemeOptions.innerHTML =
                        '<div class="call-option-empty">No confirmed scheme found.</div>';
                    return;
                }

                schemeOptions.innerHTML = rows.map(function (row) {
                    return (
                        '<button type="button" class="call-option" ' +
                        'data-scheme=\'' + html(JSON.stringify(row)) + '\'>' +
                            '<span><i class="bi bi-layers-fill"></i></span>' +
                            '<div>' +
                                '<strong>' + html(row.scheme_name) + '</strong>' +
                                '<small>' +
                                    html(row.scheme_code || "No code") +
                                    " · " + html(row.due_frequency || "Monthly") +
                                    " · Balance: " + money(row.balance_amount) +
                                '</small>' +
                            '</div>' +
                        '</button>'
                    );
                }).join("");
            }).catch(function (error) {
                schemeOptions.innerHTML =
                    '<div class="call-option-empty">' + html(error.message) + '</div>';
            });
        }

        function clearTerms() {
            currentTerms = [];
            currentTerm = null;
            termSelect.disabled = true;
            termSelect.innerHTML =
                '<option value="">Select customer and scheme first</option>';
            termSummary.hidden = true;
            customerCall.innerHTML = "";
        }

        function loadTerms() {
            clearTerms();

            termSelect.innerHTML =
                '<option value="">Loading schedule...</option>';

            request(
                ajaxEndpoint + "?ajax=terms" +
                "&customer_id=" + encodeURIComponent(customerId.value) +
                "&scheme_id=" + encodeURIComponent(schemeId.value)
            ).then(function (response) {
                currentTerms = response.data || [];

                if (!currentTerms.length) {
                    termSelect.innerHTML =
                        '<option value="">No scheme schedule found</option>';
                    return;
                }

                termSelect.disabled = false;
                termSelect.innerHTML =
                    '<option value="">Select Scheme Schedule</option>' +
                    currentTerms.map(function (term) {
                        return (
                            '<option value="' + parseInt(term.term_id,10) + '">' +
                                "Term " + parseInt(term.term_no,10) +
                                " - " + dateText(term.term_date) +
                                " - Balance " + money(term.balance_amount) +
                            '</option>'
                        );
                    }).join("");

                var next = currentTerms.find(function (term) {
                    return parseFloat(term.balance_amount || 0) > 0.009;
                }) || currentTerms[0];

                termSelect.value = String(next.term_id);
                selectTerm(next.term_id);
            }).catch(function (error) {
                termSelect.innerHTML =
                    '<option value="">' + html(error.message) + '</option>';
            });
        }

        function selectTerm(termIdValue) {
            currentTerm = currentTerms.find(function (term) {
                return parseInt(term.term_id,10) === parseInt(termIdValue,10);
            }) || null;

            if (!currentTerm) {
                termSummary.hidden = true;
                customerCall.innerHTML = "";
                return;
            }

            document.getElementById("payableAmount").textContent =
                money(currentTerm.scheduled_amount);

            document.getElementById("discountAmount").textContent =
                money(currentTerm.discount_amount);

            document.getElementById("payoutAmount").textContent =
                money(currentTerm.payout_amount);

            document.getElementById("paidAmount").textContent =
                money(currentTerm.paid_amount);

            document.getElementById("balanceAmount").textContent =
                money(currentTerm.balance_amount);

            termSummary.hidden = false;
            loadCallForm();
        }

        function loadCallForm() {
            if (!currentCustomer || !currentScheme || !currentTerm) {
                return;
            }

            customerCall.innerHTML =
                '<div class="call-message">Loading customer call form...</div>';

            var params = new URLSearchParams({
                customer_id: currentCustomer.id,
                scheme_id: currentScheme.id,
                term_id: currentTerm.term_id,
                scheme_details_id: currentTerm.term_id,
                term_no: currentTerm.term_no,
                term_date: currentTerm.term_date,
                payable_amount: currentTerm.scheduled_amount,
                discount_amount: currentTerm.discount_amount,
                payout_amount: currentTerm.payout_amount,
                paid_amount: currentTerm.paid_amount,
                balance_amount: currentTerm.balance_amount
            });

            fetch("ui-pages/customer-call.php?" + params.toString(), {
                cache:"no-store"
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error("Unable to load ui-pages/customer-call.php.");
                }
                return response.text();
            }).then(function (responseHtml) {
                customerCall.innerHTML = responseHtml;

                var amount = customerCall.querySelector(
                    "#amount1, #amount, [name='amount']"
                );

                if (amount) {
                    amount.value = parseFloat(
                        currentTerm.balance_amount || 0
                    ).toFixed(2);
                }

                var termInput = customerCall.querySelector(
                    "#customer_scheme_id, [name='scheme_details_id'], [name='term_id']"
                );

                if (termInput) {
                    termInput.value = currentTerm.term_id;
                }
            }).catch(function (error) {
                customerCall.innerHTML =
                    '<div class="call-message">' + html(error.message) + '</div>';
            });
        }

        function resetScheme() {
            currentScheme = null;
            schemeId.value = "";
            schemeSearch.value = "";
            schemeBack.href = "schemes/";
            clearTerms();
        }

        customerSearch.addEventListener("focus", function () {
            customerSelect.classList.add("open");
            loadCustomers(customerSearch.value);
        });

        customerSearch.addEventListener("input", function () {
            customerId.value = "";
            currentCustomer = null;
            resetScheme();

            clearTimeout(timer);
            timer = setTimeout(function () {
                customerSelect.classList.add("open");
                loadCustomers(customerSearch.value);
            },220);
        });

        schemeSearch.addEventListener("focus", function () {
            if (!schemeSearch.disabled) {
                schemeSelect.classList.add("open");
                loadSchemes();
            }
        });

        schemeSearch.addEventListener("input", function () {
            var query = schemeSearch.value.toLowerCase().trim();

            schemeOptions.querySelectorAll(".call-option").forEach(function (option) {
                option.hidden =
                    query &&
                    option.textContent.toLowerCase().indexOf(query) === -1;
            });
        });

        customerOptions.addEventListener("click", function (event) {
            var option = event.target.closest("[data-customer]");

            if (!option) {
                return;
            }

            currentCustomer = JSON.parse(option.getAttribute("data-customer"));
            customerId.value = currentCustomer.id;

            customerSearch.value =
                currentCustomer.name +
                " · " +
                (currentCustomer.phone || currentCustomer.phone2 || "No phone") +
                " · Balance " +
                money(currentCustomer.balance_amount);

            customerSelect.classList.remove("open");

            resetScheme();
            schemeSearch.disabled = false;
            schemeSelect.classList.remove("disabled");
            schemeSearch.placeholder = "Search customer scheme";

            loadSchemes();
            schemeSelect.classList.add("open");
        });

        schemeOptions.addEventListener("click", function (event) {
            var option = event.target.closest("[data-scheme]");

            if (!option) {
                return;
            }

            currentScheme = JSON.parse(option.getAttribute("data-scheme"));
            schemeId.value = currentScheme.id;

            schemeSearch.value =
                currentScheme.scheme_name +
                " · Balance " +
                money(currentScheme.balance_amount);

            schemeSelect.classList.remove("open");

            schemeBack.href =
                "view_scheme_details.php?key=" +
                encodeURIComponent(currentScheme.id);

            loadTerms();
        });

        termSelect.addEventListener("change", function () {
            selectTerm(termSelect.value);
        });

        document.addEventListener("click", function (event) {
            if (
                !customerSelect.contains(event.target) &&
                !schemeSelect.contains(event.target)
            ) {
                customerSelect.classList.remove("open");
                schemeSelect.classList.remove("open");
            }

            var clear = event.target.closest("[data-clear]");

            if (!clear) {
                return;
            }

            if (clear.getAttribute("data-clear") === "customer") {
                currentCustomer = null;
                customerId.value = "";
                customerSearch.value = "";
                schemeSearch.disabled = true;
                schemeSelect.classList.add("disabled");
                resetScheme();
            } else {
                resetScheme();
            }
        });

        loadCustomers("");
    })();
    </script>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
