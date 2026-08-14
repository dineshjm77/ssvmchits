<?php

declare(strict_types=1);

/*
 * Update only the template IDs and variable arrays in this file when your
 * approved WhatsApp templates change.
 */

if (!function_exists('pcw_api_key')) {
    function pcw_api_key(): string
    {
        foreach (array('WHATSAPP_API_KEY', 'KWIC_WHATSAPP_API_KEY', 'whatsapp_api') as $name) {
            if (defined($name) && trim((string)constant($name)) !== '') {
                return trim((string)constant($name));
            }
        }

        if (isset($GLOBALS['whatsapp_api']) && trim((string)$GLOBALS['whatsapp_api']) !== '') {
            return trim((string)$GLOBALS['whatsapp_api']);
        }

        foreach (array('WHATSAPP_API_KEY', 'KWIC_WHATSAPP_API_KEY') as $name) {
            $environment = getenv($name);
            if ($environment !== false && trim((string)$environment) !== '') {
                return trim((string)$environment);
            }
        }

        return '';
    }
}

if (!function_exists('pcw_payment_template')) {
    function pcw_payment_template(): string
    {
        return defined('WHATSAPP_PAYMENT_TEMPLATE_ID')
            ? trim((string)WHATSAPP_PAYMENT_TEMPLATE_ID)
            : 'chit_payment_collection';
    }
}

if (!function_exists('pcw_advance_template')) {
    function pcw_advance_template(): string
    {
        return defined('WHATSAPP_ADVANCE_TEMPLATE_ID')
            ? trim((string)WHATSAPP_ADVANCE_TEMPLATE_ID)
            : 'chit_advance_collection';
    }
}

if (!function_exists('pcw_clean_mobile')) {
    function pcw_clean_mobile($value): string
    {
        $number = preg_replace('/\D+/', '', (string)$value);

        if (strlen($number) === 12 && substr($number, 0, 2) === '91') {
            $number = substr($number, 2);
        }

        if (strlen($number) > 10) {
            $number = substr($number, -10);
        }

        return strlen($number) === 10 ? $number : '';
    }
}

if (!function_exists('pcw_business_profile')) {
    function pcw_business_profile(PDO $pdo, int $businessId, int $branchId): array
    {
        $profile = array(
            'business_name' => 'SSVM CHITS AND FINANCE PVT. LTD.',
            'website' => '',
            'phone' => '',
            'phone2' => ''
        );

        try {
            if (pce_table_exists($pdo, 'businesses')) {
                $columns = pce_columns($pdo, 'businesses');
                $select = array('id');
                foreach (array(
                    'business_name', 'name', 'display_name', 'legal_name',
                    'website', 'phone', 'mobile', 'alternate_phone', 'alternate_mobile'
                ) as $column) {
                    if (isset($columns[$column])) {
                        $select[] = '`' . $column . '`';
                    }
                }

                $statement = $pdo->prepare(
                    'SELECT ' . implode(',', array_unique($select)) .
                    ' FROM businesses WHERE id = ? LIMIT 1'
                );
                $statement->execute(array($businessId));
                $row = $statement->fetch(PDO::FETCH_ASSOC) ?: array();

                foreach (array('business_name', 'display_name', 'name', 'legal_name') as $column) {
                    if (trim((string)($row[$column] ?? '')) !== '') {
                        $profile['business_name'] = trim((string)$row[$column]);
                        break;
                    }
                }
                $profile['website'] = trim((string)($row['website'] ?? ''));
                $profile['phone'] = trim((string)($row['phone'] ?? $row['mobile'] ?? ''));
                $profile['phone2'] = trim((string)(
                    $row['alternate_phone'] ?? $row['alternate_mobile'] ?? ''
                ));
            }

            if (pce_table_exists($pdo, 'branches') && $profile['phone'] === '') {
                $columns = pce_columns($pdo, 'branches');
                $phoneColumn = isset($columns['phone']) ? 'phone' : (isset($columns['mobile']) ? 'mobile' : '');
                if ($phoneColumn !== '') {
                    $statement = $pdo->prepare(
                        'SELECT `' . $phoneColumn . '` FROM branches ' .
                        'WHERE id = ? AND business_id = ? LIMIT 1'
                    );
                    $statement->execute(array($branchId, $businessId));
                    $profile['phone'] = trim((string)$statement->fetchColumn());
                }
            }

            if (pce_table_exists($pdo, 'business_profile_settings')) {
                $columns = pce_columns($pdo, 'business_profile_settings');
                $select = array();
                foreach (array(
                    'legal_name', 'business_display_name', 'website', 'primary_mobile',
                    'alternate_mobile', 'whatsapp'
                ) as $column) {
                    if (isset($columns[$column])) {
                        $select[] = '`' . $column . '`';
                    }
                }

                if ($select) {
                    $statement = $pdo->prepare(
                        'SELECT ' . implode(',', $select) .
                        ' FROM business_profile_settings WHERE business_id = ? LIMIT 1'
                    );
                    $statement->execute(array($businessId));
                    $row = $statement->fetch(PDO::FETCH_ASSOC) ?: array();

                    foreach (array('legal_name', 'business_display_name') as $column) {
                        if (trim((string)($row[$column] ?? '')) !== '') {
                            $profile['business_name'] = trim((string)$row[$column]);
                            break;
                        }
                    }
                    if (trim((string)($row['website'] ?? '')) !== '') {
                        $profile['website'] = trim((string)$row['website']);
                    }
                    if (trim((string)($row['primary_mobile'] ?? '')) !== '') {
                        $profile['phone'] = trim((string)$row['primary_mobile']);
                    } elseif (trim((string)($row['whatsapp'] ?? '')) !== '') {
                        $profile['phone'] = trim((string)$row['whatsapp']);
                    }
                    if (trim((string)($row['alternate_mobile'] ?? '')) !== '') {
                        $profile['phone2'] = trim((string)$row['alternate_mobile']);
                    }
                }
            }
        } catch (Throwable $exception) {
            // Use the best details already loaded.
        }

        return $profile;
    }
}

if (!function_exists('pcw_write_log')) {
    function pcw_write_log(PDO $pdo, array $values): void
    {
        if (!pce_table_exists($pdo, 'tbl_notification_logs')) {
            return;
        }

        $available = pce_columns($pdo, 'tbl_notification_logs');
        $columns = array();
        $placeholders = array();
        $params = array();

        foreach ($values as $column => $value) {
            if (!isset($available[$column])) {
                continue;
            }

            $columns[] = '`' . str_replace('`', '``', $column) . '`';
            $placeholders[] = '?';
            $params[] = $value;
        }

        if (!$columns) {
            return;
        }

        try {
            $statement = $pdo->prepare(
                'INSERT INTO tbl_notification_logs (' . implode(',', $columns) .
                ') VALUES (' . implode(',', $placeholders) . ')'
            );
            $statement->execute($params);
        } catch (Throwable $exception) {
            // Notification logging must not block payment saving.
        }
    }
}

if (!function_exists('pcw_send_request')) {
    function pcw_send_request(array $payload): array
    {
        $result = array(
            'sent' => false,
            'http_code' => 0,
            'response' => '',
            'error' => '',
            'payload' => json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            )
        );

        $apiKey = pcw_api_key();
        if ($apiKey === '') {
            $result['error'] = 'WhatsApp API key is not configured.';
            return $result;
        }

        if (!function_exists('curl_init')) {
            $result['error'] = 'PHP cURL extension is unavailable.';
            return $result;
        }

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://app.kwic.in/api/v1/push?api_key=' . urlencode($apiKey) . '&sms=1',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $result['payload'],
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json',
                'Content-Type: application/json'
            )
        ));

        $result['response'] = (string)curl_exec($curl);
        $curlError = (string)curl_error($curl);
        $result['http_code'] = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($curlError !== '') {
            $result['error'] = $curlError;
            return $result;
        }

        if ($result['http_code'] < 200 || $result['http_code'] >= 300) {
            $result['error'] = 'WhatsApp API HTTP ' . $result['http_code'] . '.';
            return $result;
        }

        $decoded = json_decode($result['response'], true);
        if (is_array($decoded)) {
            $status = strtolower(trim((string)($decoded['status'] ?? '')));
            if (
                (array_key_exists('success', $decoded) && $decoded['success'] === false) ||
                in_array($status, array('failed', 'failure', 'error', 'false', '0'), true) ||
                !empty($decoded['error'])
            ) {
                $result['error'] = trim((string)(
                    $decoded['error'] ??
                    $decoded['message'] ??
                    'WhatsApp API rejected the request.'
                ));
                return $result;
            }
        } elseif (
            trim($result['response']) !== '' &&
            preg_match('/\b(error|failed|failure|invalid|rejected|unauthori[sz]ed)\b/i', $result['response'])
        ) {
            $result['error'] = trim(strip_tags($result['response']));
            return $result;
        }

        $result['sent'] = true;
        return $result;
    }
}

if (!function_exists('pcw_send_collection')) {
    function pcw_send_collection(
        PDO $pdo,
        int $businessId,
        int $branchId,
        int $paymentId,
        array $term,
        array $summary,
        string $collectorName,
        bool $advanceOnly
    ): array {
        $mobile = pcw_clean_mobile($term['customer_mobile'] ?? '');
        if ($mobile === '') {
            return array(
                'sent' => false,
                'error' => 'Customer WhatsApp/mobile number is unavailable.',
                'response' => '',
                'http_code' => 0
            );
        }

        $profile = pcw_business_profile($pdo, $businessId, $branchId);
        $schemeAmount = max((float)($term['scheme_amount'] ?? 0), 0);
        $termNo = max((int)($term['term_no'] ?? 1), 1);
        $memberLimit = max((int)($term['member_limit'] ?? 1), 1);
        $date = date('d-m-Y', strtotime((string)($summary['payment_date'] ?? date('Y-m-d'))));
        $received = max((float)($summary['received_amount'] ?? 0), 0);

        if ($advanceOnly) {
            $template = pcw_advance_template();
            $variables = array(
                'date1' => $date,
                'rs1' => number_format($schemeAmount, 2, '.', ''),
                'rs2' => number_format($received, 2, '.', ''),
                'month' => $termNo . '/' . $memberLimit,
                'name' => $collectorName,
                'rs3' => number_format((float)($summary['available_advance'] ?? 0), 2, '.', ''),
                'website' => $profile['website'],
                'business_name' => $profile['business_name']
            );
        } else {
            $template = pcw_payment_template();
            $variables = array(
                'date' => $date,
                'rs1' => number_format($schemeAmount, 2, '.', ''),
                'month' => $termNo . '/' . $memberLimit,
                'rs2' => number_format((float)($summary['scheduled_amount'] ?? 0), 2, '.', ''),
                'rs3' => number_format($received, 2, '.', ''),
                'name' => $collectorName,
                'rs4' => number_format((float)($summary['balance_after'] ?? 0), 2, '.', ''),
                'website' => $profile['website'],
                'business_name' => $profile['business_name']
            );
        }

        $payload = array(
            'mobile_number' => '91' . $mobile,
            'template_id' => $template,
            'variable' => $variables
        );

        $result = pcw_send_request($payload);

        pcw_write_log($pdo, array(
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'module' => 'Payment Collection',
            'reference_id' => $paymentId,
            'customer_id' => (int)$term['customer_id'],
            'scheme_id' => (int)$term['scheme_id'],
            'scheme_detail_id' => (int)$term['term_id'],
            'notification_type' => 'WhatsApp',
            'mobile_number' => $mobile,
            'template_id' => $template,
            'message' => $advanceOnly ? 'Advance payment confirmation' : 'Payment confirmation',
            'payload' => $result['payload'] ?? '',
            'api_response' => $result['response'] ?? '',
            'status' => !empty($result['sent']) ? 'Sent' : 'Failed',
            'error_message' => $result['error'] ?? '',
            'sent_by' => pce_user_id(),
            'sent_at' => date('Y-m-d H:i:s')
        ));

        return $result;
    }
}
