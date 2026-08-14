<?php
if (!function_exists('business_sidebar_menu')) {
    function business_sidebar_menu(): array
    {
        return [
            [
                'caption' => 'MAIN MENU',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'bi-grid-fill',
                        'href' => 'dashboard.php',
                        'permission' => 'dashboard.view',
                        'match' => ['dashboard.php', 'index.php'],
                    ],
                    [
                        'label' => 'Booking Customer',
                        'icon' => 'bi-bookmark-check-fill',
                        'href' => 'booking_customer.php',
                        'permission' => 'booking_customers.view',
                        'match' => ['booking_customer.php'],
                    ],
                    [
                        'label' => 'Customers',
                        'icon' => 'bi-person-vcard-fill',
                        'href' => 'customers/',
                        'permission' => 'customers.view',
                        'match' => ['/admin/customers/', '/customers/index.php', '/customers/add.php', '/customers/edit.php', '/customers/view.php', '/customers/status.php'],
                    ],
                    [
                        'label' => 'CIBIL Score',
                        'icon' => 'bi-graph-up-arrow',
                        'href' => 'cibil_score.php',
                        'permission' => 'cibil.view',
                        'match' => ['cibil_score.php'],
                    ],
                    [
                        'label' => 'Chit Schemes',
                        'icon' => 'bi-grid-3x3-gap-fill',
                        'href' => 'schemes/',
                        'permission' => 'schemes.view',
                        'match' => ['/admin/schemes/', '/schemes/index.php', '/schemes/add.php', '/schemes/edit.php', '/schemes/view.php', '/schemes/status.php'],
                    ],
                    [
                        'label' => 'Collections',
                        'icon' => 'bi-cash-coin',
                        'children' => [
                            [
                                'label' => 'Collect Payment',
                                'href' => 'a-payment-collect.php',
                                'permission' => 'payments.view',
                                'match' => [
                                    'a-payment-collect.php',
                                    '/ui-pages/customer-pay.php',
                                    'chit-collection-receipt.php'
                                ],
                            ],
                            [
                                'label' => 'Pending Collection',
                                'href' => 'pending-collection-list.php',
                                'permission' => 'pending_collections.view',
                                'match' => ['pending-collection-list.php'],
                            ],
                            [
                                'label' => 'Collection History',
                                'href' => 'collection-history.php',
                                'permission' => 'collections.view',
                                'match' => [
                                    'collection-history.php',
                                    '/collections/'
                                ],
                            ],
                        ],
                    ],
                    [
                        'label' => 'Bidding',
                        'icon' => 'bi-arrow-repeat',
                        'href' => 'updated_chit_taken_info.php',
                        'permission' => 'bidding.view',
                        'match' => ['updated_chit_taken_info.php'],
                    ],
                    [
                        'label' => 'Payment Options',
                        'icon' => 'bi-credit-card-2-front-fill',
                        'href' => 'payment-methods/',
                        'permission' => 'payment_options.view',
                        'match' => [
                            '/admin/payment-methods/',
                            '/payment-methods/index.php',
                            '/payment-methods/add.php',
                            '/payment-methods/edit.php',
                            '/payment-methods/status.php'
                        ],
                    ],
                    [
                        'label' => 'Bidding Info SMS',
                        'icon' => 'bi-envelope-paper-fill',
                        'href' => 'bid_info_sms.php',
                        'permission' => 'bidding_sms.view',
                        'match' => ['bid_info_sms.php'],
                    ],
                    [
                        'label' => 'Call Report',
                        'icon' => 'bi-telephone-fill',
                        'href' => 'call_report.php',
                        'permission' => 'call_reports.view',
                        'match' => ['call_report.php'],
                    ],
                    [
                        'label' => 'Telecaller Report',
                        'icon' => 'bi-headset',
                        'href' => 'telecaller_report.php',
                        'permission' => 'telecaller_reports.view',
                        'match' => ['telecaller_report.php'],
                    ],
                    [
                        'label' => 'Collection Staff Report',
                        'icon' => 'bi-geo-alt-fill',
                        'href' => 'collection_staff_report.php',
                        'permission' => 'collection_staff_reports.view',
                        'match' => ['collection_staff_report.php'],
                    ],

                    [
                        'label' => 'Investor Management',
                        'icon' => 'bi-bank2',
                        'children' => [
                            [
                                'label' => 'Investment Dashboard',
                                'href' => 'investors/index.php',
                                'permission' => 'investments.view',
                                'match' => ['/investors/index.php', '/investors/investment-view.php'],
                            ],
                            [
                                'label' => 'Investors',
                                'href' => 'investors/investors.php',
                                'permission' => 'investors.view',
                                'match' => ['/investors/investors.php'],
                            ],
                            [
                                'label' => 'Investment Plans',
                                'href' => 'investors/plans.php',
                                'permission' => 'investment_plans.view',
                                'match' => ['/investors/plans.php'],
                            ],
                            [
                                'label' => 'Create Investment',
                                'href' => 'investors/investment-add.php',
                                'permission' => 'investments.create',
                                'match' => ['/investors/investment-add.php'],
                            ],
                            [
                                'label' => 'Investment Receipt Settings',
                                'href' => 'investors/investment-receipt-settings.php',
                                'permission' => 'investments.view',
                                'match' => [
                                    '/investors/investment-receipt-settings.php',
                                    '/investors/investment-receipt-preview.php',
                                    '/investors/investment-receipt.php'
                                ],
                            ],
                        ],
                    ],
                    [
                        'label' => 'Reports',
                        'icon' => 'bi-bar-chart-line-fill',
                        'children' => [
                            [
                                'label' => 'Customer Wise Report',
                                'href' => 'customers_scheme_list.php',
                                'permission' => 'reports.customers',
                                'match' => ['customers_scheme_list.php'],
                            ],
                            [
                                'label' => 'Scheme Wise Report',
                                'href' => 'view_schemes.php',
                                'permission' => 'reports.schemes',
                                'match' => ['view_schemes.php'],
                            ],
                            [
                                'label' => 'Scheme & Chit Report',
                                'href' => 'schemes_report.php',
                                'permission' => 'reports.scheme_chit',
                                'match' => ['schemes_report.php'],
                            ],
                            [
                                'label' => 'Pending Report',
                                'href' => 'chit_wise_report.php',
                                'permission' => 'reports.pending',
                                'match' => ['chit_wise_report.php'],
                            ],
                            [
                                'label' => 'Full Report',
                                'href' => 'full-report.php',
                                'permission' => 'reports.full',
                                'match' => ['full-report.php'],
                            ],
                            [
                                'label' => 'Daily Payment List',
                                'href' => 'daily_report.php',
                                'permission' => 'reports.daily_payment',
                                'match' => ['daily_report.php'],
                            ],
                            [
                                'label' => 'Call Report',
                                'href' => 'call_list.php',
                                'permission' => 'reports.calls',
                                'match' => ['call_list.php'],
                            ],
                            [
                                'label' => 'Settlement Report',
                                'href' => 'settlementlist.php',
                                'permission' => 'reports.settlement',
                                'match' => ['settlementlist.php'],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'caption' => 'ADMINISTRATION',
                'items' => [
                    [
                        'label' => 'Business Settings',
                        'icon' => 'bi-gear-fill',
                        'children' => [
                            [
                                'label' => 'Business Profile',
                                'href' => 'settings/business-profile.php',
                                'permission' => 'business_profile.manage',
                                'match' => ['/settings/business-profile.php'],
                            ],
                            [
                                'label' => 'Branches',
                                'href' => 'settings/branches.php',
                                'permission' => 'branches.view',
                                'match' => ['/settings/branches.php'],
                            ],
                            [
                                'label' => 'Users',
                                'href' => 'settings/users.php',
                                'permission' => 'users.view',
                                'match' => ['/settings/users.php'],
                            ],
                            [
                                'label' => 'Roles',
                                'href' => 'settings/roles.php',
                                'permission' => 'roles.view',
                                'match' => ['/settings/roles.php', '/settings/role-permissions.php'],
                            ],
                            [
                                'label' => 'Permission Catalogue',
                                'href' => 'settings/permissions.php',
                                'permission' => 'permissions.view',
                                'match' => ['/settings/permissions.php'],
                            ],
                            [
                                'label' => 'Theme',
                                'href' => 'settings/theme.php',
                                'permission' => 'theme.manage',
                                'match' => ['/settings/theme.php'],
                            ],
                            [
                                'label' => 'Print & Receipt Settings',
                                'href' => 'settings/print-settings.php',
                                'permission' => 'settings.manage',
                                'match' => [
                                    '/settings/print-settings.php',
                                    '/settings/print-preview.php',
                                    '/chit-collection-receipt.php',
                                    '/investors/investment-deposit-slip.php',
                                    '/investors/investment-collection-receipt.php',
                                    '/investors/investment-return-slip.php'
                                ],
                            ],
                            [
                                'label' => 'Settings Home',
                                'href' => 'settings/',
                                'permission' => 'settings.manage',
                                'match' => ['/settings/index.php'],
                            ],
                        ],
                    ],
                    [
                        'label' => 'Users',
                        'icon' => 'bi-people-fill',
                        'children' => [
                            [
                                'label' => 'Create User',
                                'href' => 'settings/users.php#userForm',
                                'permission' => 'users.create',
                                'match' => [],
                            ],
                            [
                                'label' => 'User List',
                                'href' => 'settings/users.php',
                                'permission' => 'users.view',
                                'match' => ['/settings/users.php'],
                            ],
                        ],
                    ],
                    [
                        'label' => 'Role Management',
                        'icon' => 'bi-shield-lock-fill',
                        'children' => [
                            [
                                'label' => 'Add Role',
                                'href' => 'settings/roles.php#roleForm',
                                'permission' => 'roles.create',
                                'match' => [],
                            ],
                            [
                                'label' => 'Role List',
                                'href' => 'settings/roles.php',
                                'permission' => 'roles.view',
                                'match' => ['/settings/roles.php', '/settings/role-permissions.php'],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'caption' => 'SYSTEM',
                'items' => [
                    [
                        'label' => 'Database Backup',
                        'icon' => 'bi-database-fill-down',
                        'href' => 'db_backup.php',
                        'permission' => 'backup.manage',
                        'match' => ['db_backup.php'],
                    ],
                    [
                        'label' => 'New Scheme Message',
                        'icon' => 'bi-megaphone-fill',
                        'href' => 'new_scheme_msg.php',
                        'permission' => 'scheme_messages.view',
                        'match' => ['new_scheme_msg.php'],
                    ],
                    [
                        'label' => 'Auditor Log',
                        'icon' => 'bi-shield-check',
                        'href' => 'auditor_log.php',
                        'permission' => 'auditor_log.view',
                        'match' => ['auditor_log.php'],
                    ],
                    [
                        'label' => 'Switch Branch',
                        'icon' => 'bi-arrow-left-right',
                        'href' => 'select-branch.php',
                        'all_branch_only' => true,
                        'match' => ['select-branch.php'],
                    ],
                    [
                        'label' => 'Logout',
                        'icon' => 'bi-power',
                        'href' => 'logout.php',
                        'always' => true,
                        'logout' => true,
                        'match' => [],
                    ],
                ],
            ],
        ];
    }
}

if (!function_exists('business_menu_match')) {
    function business_menu_match(array $item, string $currentPath): bool
    {
        foreach (($item['match'] ?? []) as $needle) {
            if ($needle !== '' && strpos($currentPath, strtolower($needle)) !== false) {
                return true;
            }
        }

        foreach (($item['children'] ?? []) as $child) {
            if (business_menu_match($child, $currentPath)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('business_menu_item_visible')) {
    function business_menu_item_visible(PDO $pdo, array $item): bool
    {
        if (!empty($item['always'])) {
            return true;
        }

        if (!empty($item['all_branch_only']) && !business_user_has_all_branch_access()) {
            return false;
        }

        if (!empty($item['children'])) {
            foreach ($item['children'] as $child) {
                if (business_menu_item_visible($pdo, $child)) {
                    return true;
                }
            }
            return false;
        }

        $permission = (string)($item['permission'] ?? '');
        return $permission === '' || business_can($pdo, $permission);
    }
}
