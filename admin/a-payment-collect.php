<?php

declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');
ob_start();

require_once __DIR__ . '/includes/business-auth.php';
$permissionFile = __DIR__ . '/includes/business-permission.php';
if (is_file($permissionFile)) { require_once $permissionFile; }
require_once __DIR__ . '/includes/payment-collection-engine.php';

/* Ensure the current bidding tables/permissions exist before payment eligibility is checked. */
$biddingBootstrap = __DIR__ . '/bidding/_bootstrap.php';
if (is_file($biddingBootstrap)) {
    require_once $biddingBootstrap;
}

business_login_check(true);
pce_require($pdo, 'payments.view');

$businessId = pce_business_id();
$branchId = pce_branch_id();
if ($businessId <= 0 || $branchId <= 0) {
    http_response_code(400);
    exit('Select a valid business branch before collecting payment.');
}

$missing = pce_validate_schema($pdo);
if ($missing) {
    http_response_code(500);
    exit('Payment module cannot access these SSVM tables: ' . pce_h(implode(', ', $missing)) . '. Connected database: ' . pce_h(pce_current_database($pdo)) . '.');
}

$ajax = trim((string)($_GET['ajax'] ?? $_POST['ajax'] ?? ''));
if ($ajax !== '') {
    try {
        $customerId = max(0, (int)($_REQUEST['customer_id'] ?? 0));
        $schemeId = max(0, (int)($_REQUEST['scheme_id'] ?? 0));

        if ($ajax === 'term_rows') {
            if ($customerId <= 0 || $schemeId <= 0) {
                pce_json(array('status'=>200,'rows'=>array(),'score'=>array()));
            }
            $rows = pce_customer_term_rows($pdo,$businessId,$branchId,$customerId,$schemeId);
            pce_json(array('status'=>200,'rows'=>$rows,'score'=>pce_internal_score($rows)));
        }

        if ($ajax === 'history') {
            if ($customerId <= 0 || $schemeId <= 0) {
                pce_json(array('status'=>200,'rows'=>array()));
            }
            pce_json(array('status'=>200,'rows'=>pce_payment_history($pdo,$businessId,$branchId,$customerId,$schemeId)));
        }

        if ($ajax === 'pending') {
            if ($customerId <= 0) {
                pce_json(array('status'=>200,'rows'=>array()));
            }
            $rows = array();
            foreach (pce_customer_schemes($pdo,$businessId,$branchId,$customerId) as $summary) {
                if (!$summary['scheme']) { continue; }
                $rows[] = array(
                    'scheme_id'=>(int)$summary['scheme']['id'],
                    'scheme_name'=>$summary['scheme']['scheme_name'],
                    'scheme_code'=>$summary['scheme']['scheme_code'],
                    'scheme_amount'=>(float)$summary['scheme']['scheme_amount'],
                    'payable_amount'=>(float)$summary['payable_amount'],
                    'paid_amount'=>(float)$summary['paid_amount'],
                    'balance_amount'=>(float)$summary['balance_amount'],
                    'available_advance'=>(float)$summary['available_advance'],
                    'net_balance'=>(float)$summary['net_balance'],
                    'completed_terms'=>(int)$summary['completed_terms'],
                    'winner_term_no'=>(int)$summary['winner_term_no']
                );
            }
            pce_json(array('status'=>200,'rows'=>$rows));
        }

        throw new RuntimeException('Invalid AJAX request.');
    } catch (Throwable $exception) {
        pce_json(array('status'=>422,'message'=>$exception->getMessage()),422);
    }
}

$todayCollection = 0.0;
$monthCollection = 0.0;
$activeCustomers = 0;
$completedBiddings = 0;
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN is_advance=0 THEN amount ELSE 0 END),0) FROM tbl_scheme_payments WHERE business_id=? AND branch_id=? AND date=? AND " . pce_payment_active_sql('tbl_scheme_payments'));
    $stmt->execute(array($businessId,$branchId,date('Y-m-d')));
    $todayCollection = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN is_advance=0 THEN amount ELSE 0 END),0) FROM tbl_scheme_payments WHERE business_id=? AND branch_id=? AND date BETWEEN ? AND ? AND " . pce_payment_active_sql('tbl_scheme_payments'));
    $stmt->execute(array($businessId,$branchId,date('Y-m-01'),date('Y-m-t')));
    $monthCollection = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT b.customer_id) FROM tbl_scheme_customer_bookings b INNER JOIN customers c ON c.id=b.customer_id AND c.business_id=b.business_id AND c.branch_id=b.branch_id WHERE b.business_id=? AND b.branch_id=? AND LOWER(TRIM(CAST(b.booking_status AS CHAR)))='confirmed' AND b.deleted_at IS NULL AND c.deleted_at IS NULL");
    $stmt->execute(array($businessId,$branchId));
    $activeCustomers = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM scheme_biddings WHERE business_id=? AND branch_id=? AND deleted_at IS NULL');
    $stmt->execute(array($businessId,$branchId));
    $completedBiddings = (int)$stmt->fetchColumn();
} catch (Throwable $ignore) {
}

$pageTitle = 'Collect Payment';
$pageHeading = 'Collect Payment';
include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>
<div class="business-main-shell">
<?php include __DIR__ . '/includes/business-topbar.php'; ?>
<main class="business-page-content payment-page">
    <section class="pc-page-heading">
        <div>
            <span class="pc-kicker">COLLECTION MANAGEMENT</span>
            <h1>Collect Scheme Payment Details</h1>
            <p>After one customer completes bidding for a scheme term, that completed term becomes collectible for every confirmed customer in the same scheme.</p>
        </div>
        <div class="pc-heading-actions">
            <a href="updated_chit_taken_info.php" class="pc-btn success"><i class="bi bi-arrow-repeat"></i> Bidding</a>
            <a href="pending-collection-list.php" class="pc-btn warning"><i class="bi bi-clock-history"></i> Pending Collections</a>
            <a href="collection-history.php" class="pc-btn"><i class="bi bi-receipt"></i> Collection History</a>
        </div>
    </section>

    <section class="pc-stat-grid">
        <article class="pc-stat blue"><div class="pc-stat-icon"><i class="bi bi-people"></i></div><div><span>Confirmed Customers</span><strong><?= number_format($activeCustomers) ?></strong><small>Selected branch</small></div></article>
        <article class="pc-stat green"><div class="pc-stat-icon"><i class="bi bi-wallet2"></i></div><div><span>Today's Collection</span><strong>₹<?= pce_money($todayCollection) ?></strong><small><?= date('d M Y') ?></small></div></article>
        <article class="pc-stat cyan"><div class="pc-stat-icon"><i class="bi bi-calendar3"></i></div><div><span>This Month</span><strong>₹<?= pce_money($monthCollection) ?></strong><small><?= date('F Y') ?></small></div></article>
        <article class="pc-stat orange"><div class="pc-stat-icon"><i class="bi bi-hammer"></i></div><div><span>Completed Biddings</span><strong><?= number_format($completedBiddings) ?></strong><small>Scheme terms open for collection</small></div></article>
    </section>

    <section class="pc-card pc-selector-card">
        <div class="pc-card-header">
            <div><h2><i class="bi bi-geo-alt-fill"></i> Collect Scheme Payment Details</h2><p>Customer is one searchable input. Name, phone, code and current collectible balance are shown in the result list.</p></div>
            <button type="button" class="pc-btn light" id="pcReset"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
        </div>
        <div class="pc-card-body">
            <div class="pc-selector-grid top-row">
                <div class="pc-field">
                    <label>Select Customer <b>(Name - Phone - Balance Amount)</b> <span>*</span></label>
                    <div class="pc-live-combo" id="pcCustomerCombo">
                        <div class="pc-live-control">
                            <i class="bi bi-search"></i>
                            <input type="search" id="customer_search" placeholder="Click or type customer name, phone or code" autocomplete="off">
                            <button type="button" id="pcCustomerToggle" aria-label="Show customers"><i class="bi bi-chevron-down"></i></button>
                        </div>
                        <input type="hidden" id="customer_id" value="">
                        <div class="pc-live-results" id="pcCustomerResults"><div class="pc-live-empty">Click the box to load customers.</div></div>
                    </div>
                    <small>All confirmed customers of a scheme are available once that scheme has at least one completed bidding term.</small>
                </div>

                <div class="pc-field">
                    <label>Select Scheme <b>(Scheme Name - Balance Amount)</b> <span>*</span></label>
                    <select id="scheme_id"><option value="">Select Customer First</option></select>
                    <small>Balance is calculated only from completed bidding terms for this customer.</small>
                </div>
            </div>

            <div class="pc-selector-grid term-row">
                <div class="pc-field">
                    <label>Bidding Scheme <b>(Bidding No - Bidding Date - Balance)</b> <span>*</span></label>
                    <select id="bidding_scheme"><option value="">Select Scheme First</option></select>
                    <small>Only terms whose bidding / settlement has been completed can be collected.</small>
                </div>
                <div class="pc-selected-customer" id="pcSelectedCustomerBox">
                    <span>Selected Customer</span>
                    <strong id="pcSelectedCustomerName">—</strong>
                    <small id="pcSelectedCustomerMeta">Choose a customer to continue.</small>
                </div>
            </div>

            <div class="pc-reference-strip" id="pcReferenceStrip">
                <div class="orange"><span>Current Month</span><strong id="pcCurrentMonth">—</strong></div>
                <div class="green"><span>Total Scheme Amount</span><strong id="pcSchemeAmount">₹0.00</strong></div>
                <div class="blue"><span>Discount Amount</span><strong id="pcDiscount">₹0.00</strong></div>
                <div class="orange2"><span>Sub Dividend</span><strong id="pcDividend">₹0.00</strong></div>
                <div class="cyan"><span>Settlement Amount</span><strong id="pcSettlement">₹0.00</strong></div>
                <div class="green2"><span>Chit Amount</span><strong id="pcChitAmount">₹0.00</strong></div>
            </div>
        </div>
    </section>

    <section class="pc-card payment-work-card">
        <div class="pc-card-header"><div><h2><i class="bi bi-cash-coin"></i> Customer Payment</h2><p>Partial payment, advance adjustment, payment method, proof, WhatsApp and selected-term history.</p></div></div>
        <div class="pc-card-body" id="customer_pay"><div class="pc-empty"><i class="bi bi-hand-index-thumb"></i><strong>Select customer, scheme and bidding term.</strong><span>Payment details will appear here.</span></div></div>
    </section>

    <div class="pc-report-grid">
        <section class="pc-card">
            <div class="pc-card-header"><div><h2><i class="bi bi-calendar-check"></i> Scheme Bidding / Month List</h2><p>Completed bidding terms and this customer's actual collectible balance.</p></div></div>
            <div class="pc-table-wrap"><table class="pc-table"><thead><tr><th>Term</th><th>Bidding Date</th><th>Bid By</th><th>Payable</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead><tbody id="pcTermRows"><tr><td colspan="7" class="pc-table-empty">Select customer and scheme.</td></tr></tbody></table></div>
        </section>

        <section class="pc-card">
            <div class="pc-card-header"><div><h2><i class="bi bi-graph-up-arrow"></i> Payment Performance</h2><p>Internal progress for completed bidding terms.</p></div></div>
            <div class="pc-score-wrap"><div class="pc-score-circle"><strong id="pcScore">0</strong><span>/ 100</span></div><div class="pc-score-copy"><h3 id="pcScoreLevel">No Data</h3><p id="pcScoreText">Select a customer and scheme to calculate progress.</p><div class="pc-score-bar"><i id="pcScoreBar"></i></div></div></div>
        </section>
    </div>

    <div class="pc-report-grid equal">
        <section class="pc-card">
            <div class="pc-card-header"><div><h2><i class="bi bi-exclamation-circle"></i> Scheme Wise Pending</h2><p>Completed-term payable, paid, advance and pending amount.</p></div></div>
            <div class="pc-table-wrap"><table class="pc-table"><thead><tr><th>Scheme</th><th>Completed</th><th>Payable</th><th>Paid</th><th>Advance</th><th>Net Pending</th></tr></thead><tbody id="pcPendingRows"><tr><td colspan="6" class="pc-table-empty">Select customer.</td></tr></tbody></table></div>
        </section>

        <section class="pc-card">
            <div class="pc-card-header"><div><h2><i class="bi bi-clock-history"></i> Scheme Payment History</h2><p>Latest collection and advance transactions.</p></div></div>
            <div class="pc-table-wrap"><table class="pc-table"><thead><tr><th>Date</th><th>Receipt</th><th>Term</th><th>Type</th><th>Amount</th><th>Method</th></tr></thead><tbody id="pcHistoryRows"><tr><td colspan="6" class="pc-table-empty">Select customer and scheme.</td></tr></tbody></table></div>
        </section>
    </div>
</main>
<?php include __DIR__ . '/includes/business-footer.php'; ?>
</div>

<style>
.payment-page{font-family:Arial,Helvetica,sans-serif;background:#f4f7fb!important;color:#1f2937}.pc-page-heading{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:12px}.pc-kicker{font-size:10px;color:#3c8dbc;font-weight:700;letter-spacing:.06em}.pc-page-heading h1{font-size:21px;margin:3px 0;color:#13233b}.pc-page-heading p{margin:0;font-size:11px;color:#64748b;max-width:820px}.pc-heading-actions{display:flex;gap:7px;flex-wrap:wrap;justify-content:flex-end}.pc-btn{height:35px;padding:0 12px;border:1px solid #3c8dbc;border-radius:3px;background:#3c8dbc;color:#fff!important;display:inline-flex;align-items:center;gap:6px;text-decoration:none;font:700 11px Arial;cursor:pointer;white-space:nowrap}.pc-btn.success{background:#00a65a;border-color:#00a65a}.pc-btn.warning{background:#f39c12;border-color:#f39c12}.pc-btn.light{background:#fff;color:#344054!important;border-color:#cbd5e1}.pc-stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:12px}.pc-stat{display:flex;align-items:center;gap:11px;background:#fff;border:1px solid #cbd5e1;border-left:4px solid #3c8dbc;padding:10px 12px;min-height:72px}.pc-stat.green{border-left-color:#00a65a}.pc-stat.cyan{border-left-color:#00a6c7}.pc-stat.orange{border-left-color:#f39c12}.pc-stat-icon{width:36px;height:36px;display:flex;align-items:center;justify-content:center;background:#eaf5fb;color:#3c8dbc;font-size:17px}.pc-stat.green .pc-stat-icon{background:#e8fff5;color:#00a65a}.pc-stat.cyan .pc-stat-icon{background:#e9fbff;color:#00a6c7}.pc-stat.orange .pc-stat-icon{background:#fff5e5;color:#f39c12}.pc-stat span{display:block;font-size:9px;font-weight:700;color:#55708b;text-transform:uppercase}.pc-stat strong{display:block;font-size:18px;margin-top:2px}.pc-stat small{display:block;color:#77899b;font-size:9px;margin-top:2px}.pc-card{background:#fff;border:1px solid #cbd5e1;margin-bottom:12px}.pc-card-header{min-height:48px;padding:9px 12px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #cbd5e1}.pc-card-header h2{font-size:14px;margin:0;color:#13233b}.pc-card-header h2 i{color:#0098c7;margin-right:5px}.pc-card-header p{font-size:10px;color:#64748b;margin:2px 0 0}.pc-card-body{padding:12px}.pc-selector-grid{display:grid;gap:14px}.pc-selector-grid.top-row{grid-template-columns:1fr 1fr}.pc-selector-grid.term-row{grid-template-columns:1fr 1fr;margin-top:11px}.pc-field label{display:block;font-size:11px;font-weight:700;color:#3e6485;margin-bottom:5px}.pc-field label b{color:#103e9b}.pc-field label span{color:#dd4b39}.pc-field select{width:100%;height:38px;border:1px solid #c5d2df;border-radius:0;background:#fff;padding:0 9px;font:12px Arial;color:#1f2937}.pc-field select:focus{outline:0;border-color:#3c8dbc;box-shadow:0 0 0 1px #3c8dbc}.pc-field small{display:block;margin-top:4px;color:#7b8794;font-size:9px}.pc-live-combo{position:relative}.pc-live-control{position:relative;display:flex;height:38px;border:1px solid #c5d2df;background:#fff}.pc-live-control:focus-within{border-color:#3c8dbc;box-shadow:0 0 0 1px #3c8dbc}.pc-live-control>i{width:34px;display:grid;place-items:center;color:#64809b}.pc-live-control input{flex:1;border:0;outline:0;padding:0 5px;font:12px Arial;color:#1f2937;min-width:0}.pc-live-control button{width:36px;border:0;border-left:1px solid #e1e7ee;background:#fff;color:#64809b;cursor:pointer}.pc-live-results{display:none;position:absolute;z-index:500;top:42px;left:0;right:0;max-height:310px;overflow:auto;background:#fff;border:1px solid #3c8dbc;box-shadow:0 10px 24px rgba(15,35,60,.16)}.pc-live-combo.open .pc-live-results{display:block}.pc-live-option{width:100%;border:0;border-bottom:1px solid #edf1f5;background:#fff;text-align:left;padding:9px 10px;display:flex;justify-content:space-between;gap:12px;cursor:pointer;font-family:Arial}.pc-live-option:hover,.pc-live-option.active{background:#eaf4ff}.pc-live-option strong{display:block;font-size:12px;color:#1f2937}.pc-live-option small{display:block;font-size:10px;color:#6b7f92;margin-top:2px}.pc-live-option .amount{white-space:nowrap;text-align:right}.pc-live-option .amount b{display:block;color:#dd4b39;font-size:12px}.pc-live-option .amount em{font-style:normal;color:#00a65a;font-size:9px}.pc-live-empty{padding:15px;text-align:center;color:#74869a;font-size:11px}.pc-selected-customer{border:1px solid #cbd5e1;background:#f8fafc;padding:8px 11px;min-height:38px}.pc-selected-customer span{display:block;color:#64748b;font-size:9px;text-transform:uppercase;font-weight:700}.pc-selected-customer strong{display:block;font-size:13px;margin-top:2px}.pc-selected-customer small{display:block;color:#6b7f92;font-size:9px;margin-top:2px}.pc-reference-strip{display:grid;grid-template-columns:repeat(6,1fr);gap:4px;margin-top:12px}.pc-reference-strip>div{padding:8px 10px;color:#fff;min-height:49px}.pc-reference-strip span{display:block;font-size:9px;font-weight:700;opacity:.95}.pc-reference-strip strong{display:block;font-size:13px;margin-top:4px}.pc-reference-strip .orange{background:#f39c12}.pc-reference-strip .green{background:#00a65a}.pc-reference-strip .blue{background:#3c8dbc}.pc-reference-strip .orange2{background:#f58b00}.pc-reference-strip .cyan{background:#00a6c7}.pc-reference-strip .green2{background:#00a65a}.payment-work-card>.pc-card-body{padding:10px}.pc-empty{text-align:center;padding:28px;color:#64748b}.pc-empty i{display:block;font-size:24px;color:#3c8dbc}.pc-empty strong{display:block;color:#344054;margin-top:6px}.pc-empty span{display:block;font-size:10px;margin-top:4px}.pc-report-grid{display:grid;grid-template-columns:2fr 1fr;gap:12px}.pc-report-grid.equal{grid-template-columns:1fr 1fr}.pc-table-wrap{overflow:auto}.pc-table{width:100%;border-collapse:collapse;font-size:10.5px}.pc-table th{background:#f4f7fb;color:#52667b;text-align:left;padding:8px;border-bottom:1px solid #cbd5e1;white-space:nowrap}.pc-table td{padding:8px;border-bottom:1px solid #e5eaf0;vertical-align:middle}.pc-table tr:hover td{background:#fafcfe}.pc-table-empty{text-align:center!important;color:#8997a6;padding:22px!important}.pc-badge{display:inline-block;padding:3px 6px;font-size:9px;font-weight:700;background:#fff3e4;color:#a55d00}.pc-badge.paid{background:#e8fff5;color:#008a4e}.pc-badge.winner{background:#eaf4ff;color:#176da1}.pc-score-wrap{display:flex;align-items:center;gap:18px;padding:22px}.pc-score-circle{width:82px;height:82px;border:8px solid #e7f1f8;border-top-color:#3c8dbc;border-radius:50%;display:grid;place-items:center;position:relative}.pc-score-circle strong{font-size:21px}.pc-score-circle span{position:absolute;bottom:10px;font-size:8px;color:#65798d}.pc-score-copy{flex:1}.pc-score-copy h3{font-size:14px;margin:0 0 5px}.pc-score-copy p{font-size:10px;color:#64748b;margin:0}.pc-score-bar{height:6px;background:#e8edf2;margin-top:10px;overflow:hidden}.pc-score-bar i{display:block;height:100%;width:0;background:#00a65a}.pc-alert{padding:10px;border:1px solid #efb1aa;background:#fff5f4;color:#b42318;font-size:11px;font-weight:700}
@media(max-width:1150px){.pc-reference-strip{grid-template-columns:repeat(3,1fr)}.pc-stat-grid{grid-template-columns:repeat(2,1fr)}.pc-report-grid,.pc-report-grid.equal{grid-template-columns:1fr}}
@media(max-width:760px){.pc-page-heading{display:block}.pc-heading-actions{justify-content:flex-start;margin-top:10px}.pc-stat-grid,.pc-selector-grid.top-row,.pc-selector-grid.term-row,.pc-reference-strip{grid-template-columns:1fr}.pc-stat-grid{gap:8px}.pc-card-body{padding:10px}.pc-live-results{position:fixed;left:12px;right:12px;top:150px;max-height:55vh}.pc-reference-strip{gap:3px}}
</style>

<script>
(function(){
'use strict';
var customerId=document.getElementById('customer_id');
var customerSearch=document.getElementById('customer_search');
var customerCombo=document.getElementById('pcCustomerCombo');
var customerResults=document.getElementById('pcCustomerResults');
var customerToggle=document.getElementById('pcCustomerToggle');
var scheme=document.getElementById('scheme_id');
var term=document.getElementById('bidding_scheme');
var payBox=document.getElementById('customer_pay');
var initialCustomer=new URLSearchParams(location.search).get('customer_id')||'';
var initialScheme=new URLSearchParams(location.search).get('scheme_id')||'';
var initialTerm=new URLSearchParams(location.search).get('term_id')||'';
var currentCustomer=null;
var customerTimer=null;

function money(v){return '₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
function esc(v){var d=document.createElement('div');d.textContent=String(v==null?'':v);return d.innerHTML;}
function setFragment(target,html){target.innerHTML=html;Array.prototype.forEach.call(target.querySelectorAll('script'),function(oldScript){var s=document.createElement('script');s.text=oldScript.text;document.body.appendChild(s);document.body.removeChild(s);});}
function selectedOption(select){return select&&select.selectedIndex>=0?select.options[select.selectedIndex]:null;}
function clearPayment(){setFragment(payBox,'<div class="pc-empty"><i class="bi bi-hand-index-thumb"></i><strong>Select customer, scheme and bidding term.</strong><span>Payment details will appear here.</span></div>');}
function resetReferenceStrip(){document.getElementById('pcCurrentMonth').textContent='—';document.getElementById('pcSchemeAmount').textContent=money(0);document.getElementById('pcDiscount').textContent=money(0);document.getElementById('pcDividend').textContent=money(0);document.getElementById('pcSettlement').textContent=money(0);document.getElementById('pcChitAmount').textContent=money(0);}
function updateReferenceStrip(){var so=selectedOption(scheme),to=selectedOption(term);document.getElementById('pcSchemeAmount').textContent=money(so?so.dataset.schemeAmount:0);if(!to||!to.value){document.getElementById('pcCurrentMonth').textContent='—';document.getElementById('pcDiscount').textContent=money(0);document.getElementById('pcDividend').textContent=money(0);document.getElementById('pcSettlement').textContent=money(0);document.getElementById('pcChitAmount').textContent=money(0);return;}document.getElementById('pcCurrentMonth').textContent=(to.getAttribute('fixed_month_order')||to.getAttribute('month')||'—');document.getElementById('pcDiscount').textContent=money(to.getAttribute('taken_amount'));document.getElementById('pcDividend').textContent=money(to.getAttribute('subscriber_divedend'));document.getElementById('pcSettlement').textContent=money(to.getAttribute('settle_amount'));document.getElementById('pcChitAmount').textContent=money(to.getAttribute('subscriber_share'));}
function showSelectedCustomer(){var name=document.getElementById('pcSelectedCustomerName'),meta=document.getElementById('pcSelectedCustomerMeta');if(!currentCustomer){name.textContent='—';meta.textContent='Choose a customer to continue.';return;}name.textContent=currentCustomer.name;meta.textContent=(currentCustomer.customer_code||'No code')+' · '+(currentCustomer.phone||'No phone')+' · Balance '+money(currentCustomer.balance_amount)+(Number(currentCustomer.advance_amount||0)>0?' · Advance '+money(currentCustomer.advance_amount):'');}
function customerLabel(c){return c.name+' - '+(c.phone||c.phone2||'No phone')+' - '+money(c.balance_amount);}
function renderCustomerResults(rows){if(!rows.length){customerResults.innerHTML='<div class="pc-live-empty">No confirmed customer found for a scheme with completed bidding.</div>';return;}customerResults.innerHTML=rows.map(function(c){return '<button type="button" class="pc-live-option" data-customer="'+encodeURIComponent(JSON.stringify(c))+'"><span><strong>'+esc(c.name)+'</strong><small>'+esc(c.customer_code||'No code')+' · '+esc(c.phone||c.phone2||'No phone')+(c.city?' · '+esc(c.city):'')+'</small></span><span class="amount"><b>'+money(c.balance_amount)+'</b><em>'+Number(c.completed_terms||0)+' completed term(s)</em></span></button>';}).join('');}
function fetchCustomers(q,selectedId,openList){customerResults.innerHTML='<div class="pc-live-empty">Loading customers...</div>';return fetch('apis/get-customer-dropdown-for-payment.php?format=json&q='+encodeURIComponent(q||'')+'&customer_id='+encodeURIComponent(selectedId||''),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){if(Number(j.status)!==200){throw new Error(j.message||'Unable to load customers.');}var rows=j.data||[];renderCustomerResults(rows);if(selectedId){var found=rows.find(function(c){return String(c.id)===String(selectedId);});if(found){chooseCustomer(found,false);}}if(openList){customerCombo.classList.add('open');}return rows;}).catch(function(e){customerResults.innerHTML='<div class="pc-live-empty">'+esc(e.message)+'</div>';});}
function chooseCustomer(c,openScheme){currentCustomer=c;customerId.value=String(c.id);customerSearch.value=customerLabel(c);customerCombo.classList.remove('open');showSelectedCustomer();scheme.innerHTML='<option value="">Loading schemes...</option>';term.innerHTML='<option value="">Select Scheme First</option>';resetReferenceStrip();clearPayment();clearReports();if(openScheme!==false){initialScheme='';initialTerm='';}loadSchemes(openScheme===false?initialScheme:'',openScheme===false?initialTerm:'');loadPending();}
function clearCustomerSelection(){currentCustomer=null;customerId.value='';showSelectedCustomer();scheme.innerHTML='<option value="">Select Customer First</option>';term.innerHTML='<option value="">Select Scheme First</option>';resetReferenceStrip();clearPayment();clearReports();loadPending();}
function loadSchemes(selectedScheme,selectedTerm){if(!customerId.value){return;}scheme.innerHTML='<option value="">Loading schemes...</option>';term.innerHTML='<option value="">Select Scheme First</option>';fetch('apis/get_scheme_payment.php?customer_id='+encodeURIComponent(customerId.value)+'&select_scheme_id='+encodeURIComponent(selectedScheme||''),{credentials:'same-origin'}).then(function(r){return r.text();}).then(function(html){scheme.innerHTML=html;if(selectedScheme){scheme.value=String(selectedScheme);}if(!scheme.value&&scheme.options.length>1){scheme.selectedIndex=1;}updateReferenceStrip();if(scheme.value){loadTerms(selectedTerm||'');}else{clearPayment();}loadPending();}).catch(function(e){scheme.innerHTML='<option value="">Unable to load schemes</option>';clearPayment();});}
function loadTerms(selectedTerm){if(!customerId.value||!scheme.value){return;}term.innerHTML='<option value="">Loading bidding terms...</option>';fetch('apis/get_bidding_chit.php?customer_id='+encodeURIComponent(customerId.value)+'&scheme_id='+encodeURIComponent(scheme.value)+'&chit_id='+encodeURIComponent(selectedTerm||''),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){if(j.error){throw new Error(j.message||'Unable to load bidding terms.');}term.innerHTML=j.data;if(selectedTerm){term.value=String(selectedTerm);}if(!term.value&&j.selected_term_id){term.value=String(j.selected_term_id);}updateReferenceStrip();loadPayment();loadReports();}).catch(function(e){term.innerHTML='<option value="">No bidding term available</option>';setFragment(payBox,'<div class="pc-empty"><i class="bi bi-info-circle"></i><strong>'+esc(e.message)+'</strong></div>');clearReports();updateReferenceStrip();});}
function loadPayment(){if(!customerId.value||!scheme.value||!term.value){clearPayment();return;}setFragment(payBox,'<div class="pc-empty"><i class="bi bi-hourglass-split"></i><strong>Loading payment details...</strong></div>');var url='ui-pages/customer-pay.php?customer_id='+encodeURIComponent(customerId.value)+'&scheme_id='+encodeURIComponent(scheme.value)+'&term_id='+encodeURIComponent(term.value)+'&_='+Date.now();fetch(url,{credentials:'same-origin'}).then(function(r){return r.text();}).then(function(html){setFragment(payBox,html);});}
function clearReports(){document.getElementById('pcTermRows').innerHTML='<tr><td colspan="7" class="pc-table-empty">No data.</td></tr>';document.getElementById('pcHistoryRows').innerHTML='<tr><td colspan="6" class="pc-table-empty">No data.</td></tr>';document.getElementById('pcScore').textContent='0';document.getElementById('pcScoreLevel').textContent='No Data';document.getElementById('pcScoreText').textContent='Select a customer and scheme to calculate progress.';document.getElementById('pcScoreBar').style.width='0%';}
function loadReports(){if(!customerId.value||!scheme.value){clearReports();return;}fetch('a-payment-collect.php?ajax=term_rows&customer_id='+encodeURIComponent(customerId.value)+'&scheme_id='+encodeURIComponent(scheme.value),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){var html='';(j.rows||[]).forEach(function(row){var paid=Number(row.balance_amount||0)<=0.009;html+='<tr><td><strong>'+(row.term_no||'')+'</strong><br><small>'+esc(row.term_date||'')+'</small></td><td>'+esc(row.bidding_date||'')+'</td><td>'+esc(row.winner_name||'—')+(Number(row.is_customer_winner||0)===1?' <span class="pc-badge winner">Your Bid</span>':'')+'</td><td>'+money(row.customer_payable_amount)+'</td><td>'+money(row.paid_amount)+'</td><td><strong>'+money(row.balance_amount)+'</strong></td><td><span class="pc-badge '+(paid?'paid':'')+'">'+(paid?'Paid':'Pending')+'</span></td></tr>';});document.getElementById('pcTermRows').innerHTML=html||'<tr><td colspan="7" class="pc-table-empty">No completed bidding terms.</td></tr>';var score=j.score||{};document.getElementById('pcScore').textContent=score.score||0;document.getElementById('pcScoreLevel').textContent=score.level||'No Data';document.getElementById('pcScoreText').textContent='Paid ratio '+Number(score.paid_ratio||0).toFixed(1)+'% · '+Number(score.completed_terms||0)+' of '+Number(score.total_terms||0)+' completed terms fully paid.';document.getElementById('pcScoreBar').style.width=Math.max(0,Math.min(100,Number(score.score||0)))+'%';});fetch('a-payment-collect.php?ajax=history&customer_id='+encodeURIComponent(customerId.value)+'&scheme_id='+encodeURIComponent(scheme.value),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){var html='';(j.rows||[]).forEach(function(row){var dt=row.collection_time||row.created_at||row.date||'';html+='<tr><td>'+esc(dt)+'</td><td>'+esc(row.receipt_no||'—')+'</td><td>'+esc(row.resolved_term_no||'Advance')+'</td><td>'+esc(row.pay_type||'Collection')+'</td><td>'+money(row.amount)+'</td><td>'+esc(row.pay_method||'—')+'</td></tr>';});document.getElementById('pcHistoryRows').innerHTML=html||'<tr><td colspan="6" class="pc-table-empty">No payment history.</td></tr>';});}
function loadPending(){if(!customerId.value){document.getElementById('pcPendingRows').innerHTML='<tr><td colspan="6" class="pc-table-empty">Select customer.</td></tr>';return;}fetch('a-payment-collect.php?ajax=pending&customer_id='+encodeURIComponent(customerId.value),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){var html='';(j.rows||[]).forEach(function(row){html+='<tr><td><strong>'+esc(row.scheme_name)+'</strong><br><small>'+esc(row.scheme_code||'')+'</small></td><td>'+Number(row.completed_terms||0)+'</td><td>'+money(row.payable_amount)+'</td><td>'+money(row.paid_amount)+'</td><td>'+money(row.available_advance)+'</td><td><strong>'+money(row.net_balance)+'</strong></td></tr>';});document.getElementById('pcPendingRows').innerHTML=html||'<tr><td colspan="6" class="pc-table-empty">No collectible schemes.</td></tr>';});}

customerSearch.addEventListener('focus',function(){var q=currentCustomer?'':customerSearch.value;fetchCustomers(q,'',true);});
customerSearch.addEventListener('input',function(){clearTimeout(customerTimer);clearCustomerSelection();var q=customerSearch.value;customerTimer=setTimeout(function(){fetchCustomers(q,'',true);},180);});
customerToggle.addEventListener('click',function(){if(customerCombo.classList.contains('open')){customerCombo.classList.remove('open');return;}fetchCustomers(currentCustomer?'':customerSearch.value,'',true);customerSearch.focus();});
customerResults.addEventListener('click',function(ev){var button=ev.target.closest('.pc-live-option');if(!button){return;}try{chooseCustomer(JSON.parse(decodeURIComponent(button.getAttribute('data-customer'))),true);}catch(e){}});
document.addEventListener('click',function(ev){if(!customerCombo.contains(ev.target)){customerCombo.classList.remove('open');}});
scheme.addEventListener('change',function(){initialTerm='';updateReferenceStrip();if(scheme.value){loadTerms('');}else{term.innerHTML='<option value="">Select Scheme First</option>';clearPayment();clearReports();}});
term.addEventListener('change',function(){updateReferenceStrip();if(term.value){loadPayment();}else{clearPayment();}loadReports();});
document.getElementById('pcReset').addEventListener('click',function(){history.replaceState(null,'',location.pathname);initialCustomer='';initialScheme='';initialTerm='';customerSearch.value='';customerCombo.classList.remove('open');clearCustomerSelection();fetchCustomers('','',false);});
window.addEventListener('ssvmPaymentSaved',function(){var c=customerId.value,s=scheme.value,t=term.value;fetchCustomers('',c,false).then(function(){setTimeout(function(){if(c){loadSchemes(s,t);}},100);});});

resetReferenceStrip();clearReports();loadPending();
if(initialCustomer){fetchCustomers('',initialCustomer,false);}else{fetchCustomers('','',false);}
})();
</script>
