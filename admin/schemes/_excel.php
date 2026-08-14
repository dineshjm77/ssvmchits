<?php

/**
 * SSVM Chit Scheme Excel export/import helper.
 *
 * Uses Microsoft Excel 2003 XML Spreadsheet format (.xls) so it works without
 * PhpSpreadsheet, ZipArchive or SimpleXML. The workbook intentionally contains
 * only scheme configuration and term schedule data. Customer bookings, members,
 * payments, business_id and branch_id are never exported/imported.
 */

if (!function_exists('scheme_excel_xml')) {
    function scheme_excel_xml($value): string
    {
        return htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('scheme_excel_data_cell')) {
    function scheme_excel_data_cell($value, string $type = 'String', string $style = 'Cell'): string
    {
        return '<Cell ss:StyleID="' . scheme_excel_xml($style) . '"><Data ss:Type="' . scheme_excel_xml($type) . '">' .
            scheme_excel_xml((string)$value) . '</Data></Cell>';
    }
}

if (!function_exists('scheme_excel_create_workbook')) {
    function scheme_excel_create_workbook(array $scheme, array $terms): string
    {
        $rows = [];
        $rows[] = '<Row ss:Height="24">' .
            scheme_excel_data_cell('SSVM CHIT SCHEME EXPORT', 'String', 'Title') .
            scheme_excel_data_cell('Scheme configuration only - no customer data', 'String', 'Title') .
            '</Row>';
        $rows[] = '<Row>' .
            scheme_excel_data_cell('Field', 'String', 'Header') .
            scheme_excel_data_cell('Value', 'String', 'Header') .
            '</Row>';

        $fields = [
            ['Export Format Version', '1', 'String'],
            ['Scheme Name', $scheme['scheme_name'] ?? '', 'String'],
            ['Scheme Code', $scheme['scheme_code'] ?? '', 'String'],
            ['Calculation Type', $scheme['scheme_mode'] ?? 'dynamic', 'String'],
            ['Scheme Amount', $scheme['scheme_amount'] ?? 0, 'Number'],
            ['Member Limit', $scheme['member_limit'] ?? 0, 'Number'],
            ['Duration Months', $scheme['duration_months'] ?? 0, 'Number'],
            ['Duration Weeks', $scheme['duration_weeks'] ?? 0, 'Number'],
            ['Start Date', $scheme['start_date'] ?? '', 'String'],
            ['End Date', $scheme['end_date'] ?? '', 'String'],
            ['Due Frequency', $scheme['due_frequency'] ?? 'Monthly', 'String'],
            ['Daily Due Amount', $scheme['daily_due_amount'] ?? 0, 'Number'],
            ['Weekly Due Amount', $scheme['weekly_due_amount'] ?? 0, 'Number'],
            ['Commission Percentage', $scheme['commission_percentage'] ?? 0, 'Number'],
            ['Commission Amount', $scheme['commission_amount'] ?? 0, 'Number'],
            ['Interest Percentage', $scheme['interest_percentage'] ?? 0, 'Number'],
            ['Per Term Amount', $scheme['per_term_amount'] ?? 0, 'Number'],
            ['After Bidding Amount', $scheme['after_bidding_amount'] ?? 0, 'Number'],
            ['Status', $scheme['status'] ?? 'Active', 'String'],
            ['Notes', $scheme['notes'] ?? '', 'String'],
        ];

        foreach ($fields as $field) {
            $rows[] = '<Row>' .
                scheme_excel_data_cell($field[0], 'String', 'Label') .
                scheme_excel_data_cell($field[1], $field[2], 'Cell') .
                '</Row>';
        }

        $termRows = [];
        $termRows[] = '<Row>' .
            scheme_excel_data_cell('Term No', 'String', 'Header') .
            scheme_excel_data_cell('Term Date', 'String', 'Header') .
            scheme_excel_data_cell('Payable Amount', 'String', 'Header') .
            scheme_excel_data_cell('Discount Amount', 'String', 'Header') .
            scheme_excel_data_cell('Payout Amount', 'String', 'Header') .
            '</Row>';

        foreach ($terms as $term) {
            $termRows[] = '<Row>' .
                scheme_excel_data_cell((int)($term['term_no'] ?? 0), 'Number', 'Cell') .
                scheme_excel_data_cell($term['term_date'] ?? '', 'String', 'Cell') .
                scheme_excel_data_cell($term['payable_amount'] ?? 0, 'Number', 'Money') .
                scheme_excel_data_cell($term['discount_amount'] ?? 0, 'Number', 'Money') .
                scheme_excel_data_cell($term['payout_amount'] ?? 0, 'Number', 'Money') .
                '</Row>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
            '<?mso-application progid="Excel.Sheet"?>' . "\n" .
            '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" ' .
            'xmlns:o="urn:schemas-microsoft-com:office:office" ' .
            'xmlns:x="urn:schemas-microsoft-com:office:excel" ' .
            'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" ' .
            'xmlns:html="http://www.w3.org/TR/REC-html40">' .
            '<DocumentProperties xmlns="urn:schemas-microsoft-com:office:office"><Author>SSVM Chits</Author><Company>SSVM Chits</Company></DocumentProperties>' .
            '<ExcelWorkbook xmlns="urn:schemas-microsoft-com:office:excel"><ProtectStructure>False</ProtectStructure><ProtectWindows>False</ProtectWindows></ExcelWorkbook>' .
            '<Styles>' .
                '<Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Bottom"/><Font ss:FontName="Arial" ss:Size="10"/></Style>' .
                '<Style ss:ID="Title"><Alignment ss:Vertical="Center"/><Font ss:FontName="Arial" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#3C8DBC" ss:Pattern="Solid"/></Style>' .
                '<Style ss:ID="Header"><Font ss:FontName="Arial" ss:Size="10" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#3C8DBC" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders></Style>' .
                '<Style ss:ID="Label"><Font ss:FontName="Arial" ss:Size="10" ss:Bold="1"/><Interior ss:Color="#F4F7FB" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders></Style>' .
                '<Style ss:ID="Cell"><Font ss:FontName="Arial" ss:Size="10"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders></Style>' .
                '<Style ss:ID="Money"><Font ss:FontName="Arial" ss:Size="10"/><NumberFormat ss:Format="#,##0.00"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders></Style>' .
            '</Styles>' .
            '<Worksheet ss:Name="Scheme"><Table>' .
                '<Column ss:Width="170"/><Column ss:Width="360"/>' .
                implode('', $rows) .
            '</Table><WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><FreezePanes/><FrozenNoSplit/><SplitHorizontal>2</SplitHorizontal><TopRowBottomPane>2</TopRowBottomPane></WorksheetOptions></Worksheet>' .
            '<Worksheet ss:Name="Terms"><Table>' .
                '<Column ss:Width="70"/><Column ss:Width="110"/><Column ss:Width="120"/><Column ss:Width="120"/><Column ss:Width="120"/>' .
                implode('', $termRows) .
            '</Table><WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><FreezePanes/><FrozenNoSplit/><SplitHorizontal>1</SplitHorizontal><TopRowBottomPane>1</TopRowBottomPane></WorksheetOptions></Worksheet>' .
            '</Workbook>';

        $temp = tempnam(sys_get_temp_dir(), 'ssvm_scheme_');
        if ($temp === false || file_put_contents($temp, $xml) === false) {
            if ($temp) {
                @unlink($temp);
            }
            throw new RuntimeException('Unable to create the Excel file.');
        }

        return $temp;
    }
}

if (!function_exists('scheme_excel_decode')) {
    function scheme_excel_decode(string $value): string
    {
        return html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}

if (!function_exists('scheme_excel_extract_worksheet')) {
    function scheme_excel_extract_worksheet(string $xml, string $sheetName): string
    {
        $name = preg_quote($sheetName, '~');
        $patterns = [
            '~<Worksheet\\b[^>]*\\bss:Name=["\']' . $name . '["\'][^>]*>(.*?)</Worksheet>~si',
            '~<Worksheet\\b[^>]*\\bName=["\']' . $name . '["\'][^>]*>(.*?)</Worksheet>~si',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $xml, $match)) {
                return $match[1];
            }
        }

        throw new RuntimeException('Required Excel sheet is missing: ' . $sheetName . '.');
    }
}

if (!function_exists('scheme_excel_extract_rows')) {
    function scheme_excel_extract_rows(string $worksheetXml): array
    {
        if (!preg_match_all('~<Row\\b[^>]*>(.*?)</Row>~si', $worksheetXml, $rowMatches)) {
            return [];
        }

        $rows = [];
        foreach ($rowMatches[1] as $rowXml) {
            $cells = [];
            $currentColumn = 0;
            if (preg_match_all('~<Cell\\b([^>]*)>(.*?)</Cell>~si', $rowXml, $cellMatches, PREG_SET_ORDER)) {
                foreach ($cellMatches as $cellMatch) {
                    $attributes = $cellMatch[1] ?? '';
                    if (preg_match('~\\bss:Index=["\'](\\d+)["\']~i', $attributes, $indexMatch)) {
                        $currentColumn = max(0, (int)$indexMatch[1] - 1);
                    }

                    $value = '';
                    if (preg_match('~<Data\\b[^>]*>(.*?)</Data>~si', $cellMatch[2] ?? '', $dataMatch)) {
                        $value = scheme_excel_decode($dataMatch[1]);
                    }

                    $cells[$currentColumn] = $value;
                    $currentColumn++;
                }
            }

            if ($cells) {
                $max = max(array_keys($cells));
                $row = [];
                for ($i = 0; $i <= $max; $i++) {
                    $row[] = $cells[$i] ?? '';
                }
                $rows[] = $row;
            }
        }

        return $rows;
    }
}

if (!function_exists('scheme_excel_date_value')) {
    function scheme_excel_date_value($value): string
    {
        $value = trim((string)$value);
        if ($value === '') {
            return '';
        }

        if (preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $value)) {
            return $value;
        }

        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d', $timestamp) : '';
    }
}

if (!function_exists('scheme_excel_parse_import')) {
    function scheme_excel_parse_import(string $filePath): array
    {
        if (!is_file($filePath)) {
            throw new RuntimeException('Selected Excel file could not be read.');
        }

        $xml = file_get_contents($filePath);
        if ($xml === false || trim($xml) === '') {
            throw new RuntimeException('The selected Excel file is empty or unreadable.');
        }

        if (stripos($xml, '<Workbook') === false || stripos($xml, 'urn:schemas-microsoft-com:office:spreadsheet') === false) {
            throw new RuntimeException('This is not a valid SSVM scheme Excel file. Download the scheme Excel from the Scheme List and import that file.');
        }

        $schemeRows = scheme_excel_extract_rows(scheme_excel_extract_worksheet($xml, 'Scheme'));
        $termRows = scheme_excel_extract_rows(scheme_excel_extract_worksheet($xml, 'Terms'));

        $map = [];
        foreach ($schemeRows as $row) {
            $key = trim((string)($row[0] ?? ''));
            if ($key === '' || strcasecmp($key, 'Field') === 0 || strcasecmp($key, 'SSVM CHIT SCHEME EXPORT') === 0) {
                continue;
            }
            $map[$key] = $row[1] ?? '';
        }

        if (($map['Export Format Version'] ?? '') !== '1') {
            throw new RuntimeException('Unsupported scheme Excel format version.');
        }

        $frequency = strcasecmp(trim((string)($map['Due Frequency'] ?? 'Monthly')), 'Weekly') === 0 ? 'Weekly' : 'Monthly';
        $mode = strcasecmp(trim((string)($map['Calculation Type'] ?? 'dynamic')), 'fixed') === 0 ? 'fixed' : 'dynamic';

        $scheme = [
            'id' => 0,
            // Intentionally blank when cloning/importing. Current branch creates a new code.
            'scheme_code' => '',
            'scheme_name' => trim((string)($map['Scheme Name'] ?? '')),
            'scheme_mode' => $mode,
            'scheme_amount' => scheme_number($map['Scheme Amount'] ?? 0),
            'member_limit' => max(1, (int)scheme_number($map['Member Limit'] ?? 1)),
            'duration_months' => $frequency === 'Monthly' ? max(1, (int)scheme_number($map['Duration Months'] ?? 1)) : 0,
            'duration_weeks' => $frequency === 'Weekly' ? max(1, (int)scheme_number($map['Duration Weeks'] ?? 1)) : 0,
            'start_date' => scheme_excel_date_value($map['Start Date'] ?? ''),
            'end_date' => scheme_excel_date_value($map['End Date'] ?? ''),
            'due_frequency' => $frequency,
            'daily_due_amount' => max(0, scheme_number($map['Daily Due Amount'] ?? 0)),
            'weekly_due_amount' => max(0, scheme_number($map['Weekly Due Amount'] ?? 0)),
            'commission_percentage' => max(0, scheme_number($map['Commission Percentage'] ?? 0)),
            'commission_amount' => max(0, scheme_number($map['Commission Amount'] ?? 0)),
            'interest_percentage' => max(0, scheme_number($map['Interest Percentage'] ?? 0)),
            'per_term_amount' => max(0, scheme_number($map['Per Term Amount'] ?? 0)),
            'after_bidding_amount' => max(0, scheme_number($map['After Bidding Amount'] ?? 0)),
            'status' => scheme_status($map['Status'] ?? 'Active'),
            'notes' => trim((string)($map['Notes'] ?? '')),
        ];

        if ($scheme['scheme_name'] === '') {
            throw new RuntimeException('Scheme Name is missing in the Excel file.');
        }
        if ($scheme['scheme_amount'] <= 0) {
            throw new RuntimeException('Scheme Amount must be greater than zero in the Excel file.');
        }
        if ($scheme['start_date'] === '') {
            throw new RuntimeException('Start Date is missing or invalid in the Excel file.');
        }

        // Recalculate server-derived values instead of trusting edited Excel values.
        $scheme['commission_amount'] = ($scheme['scheme_amount'] * $scheme['commission_percentage']) / 100;
        $scheme['per_term_amount'] = $scheme['member_limit'] > 0 ? $scheme['scheme_amount'] / $scheme['member_limit'] : 0;
        $count = scheme_term_count($scheme);
        $scheme['end_date'] = scheme_schedule_date($scheme['start_date'], max(0, $count - 1), $scheme['due_frequency']);

        $terms = [];
        foreach ($termRows as $rowIndex => $row) {
            if ($rowIndex === 0 && strcasecmp(trim((string)($row[0] ?? '')), 'Term No') === 0) {
                continue;
            }

            $termNo = (int)scheme_number($row[0] ?? 0);
            if ($termNo <= 0) {
                continue;
            }

            $termDate = scheme_excel_date_value($row[1] ?? '');
            if ($termDate === '') {
                $termDate = scheme_schedule_date($scheme['start_date'], $termNo - 1, $scheme['due_frequency']);
            }

            $payable = max(0, scheme_number($row[2] ?? 0));
            $discount = max(0, scheme_number($row[3] ?? 0));
            $payout = max(0, scheme_number($row[4] ?? 0));

            if ($scheme['scheme_mode'] === 'dynamic') {
                $payable = round((float)$scheme['per_term_amount'], 2);
                $discount = 0;
                $payout = 0;
            }

            $terms[] = [
                'term_no' => $termNo,
                'term_date' => $termDate,
                'payable_amount' => $payable,
                'discount_amount' => $discount,
                'payout_amount' => $payout,
            ];
        }

        usort($terms, static fn(array $a, array $b): int => $a['term_no'] <=> $b['term_no']);

        if (count($terms) !== $count) {
            $byNo = [];
            foreach ($terms as $term) {
                $byNo[(int)$term['term_no']] = $term;
            }
            $complete = [];
            for ($i = 1; $i <= $count; $i++) {
                $term = $byNo[$i] ?? null;
                $complete[] = [
                    'term_no' => $i,
                    'term_date' => $term['term_date'] ?? scheme_schedule_date($scheme['start_date'], $i - 1, $scheme['due_frequency']),
                    'payable_amount' => $scheme['scheme_mode'] === 'dynamic'
                        ? round((float)$scheme['per_term_amount'], 2)
                        : (float)($term['payable_amount'] ?? 0),
                    'discount_amount' => $scheme['scheme_mode'] === 'fixed' ? (float)($term['discount_amount'] ?? 0) : 0,
                    'payout_amount' => $scheme['scheme_mode'] === 'fixed' ? (float)($term['payout_amount'] ?? 0) : 0,
                ];
            }
            $terms = $complete;
        }

        return ['scheme' => $scheme, 'terms' => $terms];
    }
}
