<?php

declare(strict_types=1);

require_once __DIR__ . '/../investors/_receipt-engine.php';

im_require_any($pdo, ['settings.manage', 'investments.settings', 'investments.view']);
[$businessId, $branchId] = im_scope();
irc_ensure_schema($pdo);

$type = (string)($_GET['type'] ?? 'chit_collection_receipt');
$allowedTypes = ['chit_collection_receipt', 'deposit_slip', 'collection_receipt', 'return_slip'];

if (!in_array($type, $allowedTypes, true)) {
    $type = 'chit_collection_receipt';
}

$settings = irc_get_settings($pdo, $businessId, $branchId, $type);
$profile = irc_business_profile($pdo, $businessId, $branchId, $settings);
$settings['_asset_prefix'] = '../';

$number = (string)$settings['number_prefix'] . str_pad(
    (string)$settings['next_number'],
    max(1, (int)$settings['number_padding']),
    '0',
    STR_PAD_LEFT
);

$party = [
    'name' => 'Sample Investor',
    'code' => 'INV-000001',
    'phone' => '9876543210',
    'address' => "12, Sample Street\nSalem, Tamil Nadu - 636001",
];

$amount = 100000.00;
$status = 'Preview';
$summary = [
    'Investment No' => 'INVEST-202607-0001',
    'Plan' => '1 Lakh - 1 Year Plan',
    'Investment Date' => '28-07-2026',
    'Maturity Date' => '28-07-2027',
];
$details = [
    'Principal Amount' => '₹1,00,000.00',
    'Monthly Return' => '₹2,000.00 (2%)',
    'Yearly Profit Share' => '₹12,000.00 (12%)',
    'Payment Method' => 'Bank Transfer',
    'Reference Number' => 'UTR123456789',
];

if ($type === 'collection_receipt') {
    $summary = [
        'Investment No' => 'INVEST-202607-0001',
        'Collection Type' => 'Part Deposit',
        'Collection Date' => '28-07-2026',
        'Outstanding Deposit' => '₹50,000.00',
    ];
    $amount = 50000.00;
}

if ($type === 'return_slip') {
    $summary = [
        'Investment No' => 'INVEST-202607-0001',
        'Return Type' => 'Full Closure',
        'Return Date' => '28-01-2027',
        'Completed Months' => '6 Months',
    ];
    $details = [
        'Principal Returned' => '₹1,00,000.00',
        'Eligible Return' => '₹18,000.00',
        'Already Paid Return' => '₹12,000.00',
        'Penalty / Deduction' => '₹0.00',
        'Payment Method' => 'Bank Transfer',
        'Reference Number' => 'RETUTR123456',
    ];
    $amount = 106000.00;
}

if ($type === 'chit_collection_receipt') {
    $settings['_party_label'] = 'Customer';
    $settings['_party_code_label'] = 'Customer Code / Phone';
    $settings['_party_address_label'] = 'Customer Address';
    $party = [
        'name' => 'Sample Customer',
        'code' => 'CUS-000125',
        'phone' => '9876543210',
        'address' => "Salem, Tamil Nadu - 636001",
    ];
    $summary = [
        'Scheme' => '10 Lakh Monthly Chit',
        'Term No' => '5',
        'Schedule Date' => '28-07-2026',
        'Payment Type' => 'Term Collection',
    ];
    $details = [
        'Payable Amount' => '₹25,000.00',
        'Discount Amount' => '₹2,000.00',
        'Payout Amount' => '₹8,00,000.00',
        'Payment Method' => 'Cash',
        'Collected By' => 'Business User',
    ];
    $amount = 25000.00;
}

irc_print_document(
    $settings,
    $profile,
    $number,
    date('d-m-Y'),
    $party,
    $summary,
    $details,
    $amount,
    $status,
    'print-settings.php?type=' . urlencode($type)
);
