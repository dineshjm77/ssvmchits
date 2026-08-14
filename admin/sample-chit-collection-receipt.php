<?php

declare(strict_types=1);

require_once __DIR__ . '/investors/_receipt-engine.php';

im_require_any($pdo, ['settings.manage', 'payments.view', 'collections.view']);
[$businessId, $branchId] = im_scope();
irc_ensure_schema($pdo);

$settings = irc_get_settings($pdo, $businessId, $branchId, 'chit_collection_receipt');
$settings['_asset_prefix'] = '';
$settings['_party_label'] = 'Customer';
$settings['_party_code_label'] = 'Customer Code / Phone';
$settings['_party_address_label'] = 'Customer Address';
$profile = irc_business_profile($pdo, $businessId, $branchId, $settings);

irc_print_document(
    $settings,
    $profile,
    'CHIT-SAMPLE-00001',
    date('d-m-Y'),
    [
        'name' => 'Ravi Kumar',
        'code' => 'CUS-000125 / 9876543210',
        'phone' => '9876501234',
        'address' => 'Salem, Tamil Nadu - 636001',
    ],
    [
        'Scheme Name' => 'Monthly Chit ₹3,00,000',
        'Scheme Code' => 'SCH-00300',
        'Current Month / Term' => '5',
        'Schedule Date' => date('d-m-Y'),
        'Collection Date' => date('d-m-Y'),
        'Collection Time' => date('d-m-Y h:i A'),
    ],
    [
        'Scheme Amount' => '₹3,00,000.00',
        'Current Payable' => '₹15,000.00',
        'Previous Paid Amount' => '₹60,000.00',
        'Current Collection Amount' => '₹15,000.00',
        'Total Paid Amount' => '₹75,000.00',
        'Remaining Scheme Balance' => '₹2,25,000.00',
        'Paid Months / Terms' => '5 of 20',
        'Remaining Months / Terms' => '15',
        'Payment Method' => 'Cash',
        'Reference / Notes' => 'Counter collection',
        'Created By' => 'Admin User',
        'Collected By' => 'Collection Staff',
    ],
    15000.00,
    'Sample Receipt',
    'settings/print-settings.php'
);
