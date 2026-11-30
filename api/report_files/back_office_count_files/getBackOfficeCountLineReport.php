<?php

include '../../../ajaxconfig.php';

$to_date = date('Y-m-d', strtotime($_POST['to_date']));
$from_date = date('Y-m-d', strtotime($_POST['from_date']));
$fromDate_month_start = date('Y-m-01', strtotime($from_date));
$selectedVal = $_POST['selectedVal'] ?? '';

$data = [];
$sno = 1;
$selectedLines = is_array($selectedVal) ? array_map('intval', $selectedVal) : array_filter([(int)$selectedVal]);

if (empty($selectedLines)) {
    echo json_encode(['data' => []]);
    exit;
}

$linePlaceholders = implode(',', array_fill(0, count($selectedLines), '?'));

// Calculate due periods
function calculateDuePeriods($dueStartDate, $endDate, $dueMethod, $schemeDueMethod)
{
    if (empty($dueStartDate) || empty($endDate)) {
        return 0;
    }

    $start = new DateTime($dueStartDate);
    $end   = new DateTime($endDate);

    // MONTHLY calculation
    if ($dueMethod === 'Monthly' || $schemeDueMethod === '1') {
        return (($end->format('Y') - $start->format('Y')) * 12)
            + ($end->format('m') - $start->format('m')) + 1;
    }

    // WEEKLY calculation
    if ($schemeDueMethod !== '3') {
        // If end date is before due start date, no due periods
        if ($end < $start) {
            return 0;
        }

        $diffDays = $start->diff($end)->days;

        return (int) floor($diffDays / 7) + 1;
    }

    // DAILY calculation
    return $start->diff($end)->days + 1;
}

// 1. Fetch all Zone Names at once
$lineNames = [];
$lineStmt = $pdo->prepare("SELECT id, linename FROM line_name_creation WHERE id IN ($linePlaceholders)");

$lineStmt->execute($selectedLines);
while ($row = $lineStmt->fetch(PDO::FETCH_ASSOC)) {
    $lineNames[$row['id']] = $row['linename'];
}

// 2. COMBINED OD + DueNil query - Single execution
$specialCusProfileStmt = $pdo->prepare("SELECT DISTINCT cs.cus_profile_id, cs.coll_status
    FROM customer_status cs 
    JOIN collection col ON cs.cus_profile_id = col.cus_profile_id 
    WHERE cs.coll_status IN ('OD', 'Due Nil') 
    AND col.coll_sub_status IN ('Current','Pending','OD') 
    AND DATE_FORMAT(col.coll_date, '%Y-%m-01') >= DATE_FORMAT(?, '%Y-%m-01')
");
$specialCusProfileStmt->execute([$from_date]);
$specialRows = $specialCusProfileStmt->fetchAll(PDO::FETCH_ASSOC);

$odCusProfileIds = $dueNilCusProfileIds = [];
foreach ($specialRows as $row) {
    if ($row['coll_status'] == 'OD') {
        $odCusProfileIds[] = $row['cus_profile_id'];
    } else {
        $dueNilCusProfileIds[] = $row['cus_profile_id'];
    }
}
$odCusProfileIdStr = $odCusProfileIds ? implode(',', array_map('intval', $odCusProfileIds)) : '0';
$dueNilCusProfileIdStr = $dueNilCusProfileIds ? implode(',', array_map('intval', $dueNilCusProfileIds)) : '0';

// 3. Core customer query - Bulk fetched for all zones
$custStmt = $pdo->prepare("SELECT cp.id as cus_profile_id, lelc.loan_id, cs.coll_status, cs.bal_amnt, lelc.due_amnt, lelc.total_amnt,
    lelc.due_startdate, lelc.scheme_due_method, lelc.due_method, lelc.maturity_date, lnc.id as line_id
    FROM customer_profile cp
    JOIN loan_issue li ON li.cus_profile_id = cp.id
    JOIN loan_entry_loan_calculation lelc ON lelc.cus_profile_id = cp.id
    LEFT JOIN customer_status cs ON li.cus_profile_id = cs.cus_profile_id
    JOIN area_creation_area_name acan ON cp.area = acan.area_id
    JOIN area_creation ac ON ac.id = acan.area_creation_id 
    JOIN line_name_creation lnc ON lnc.id = ac.line_id
    WHERE lnc.id IN ($linePlaceholders)
    AND (
        cs.bal_amnt > 0
        OR (
            cs.coll_status = 'Closed'
            AND cs.in_closed_date IS NOT NULL
            AND (
                YEAR(cs.in_closed_date) > YEAR(?)
                OR (YEAR(cs.in_closed_date) = YEAR(?) AND MONTH(cs.in_closed_date) >= MONTH(?))
            )
        )
        OR li.cus_profile_id IN ($odCusProfileIdStr)
        OR li.cus_profile_id IN ($dueNilCusProfileIdStr)
    )
    AND DATE(li.issue_date) < ?
    GROUP BY lelc.loan_id
");

$finalCustParams = array_merge($selectedLines, [$from_date, $from_date, $from_date, $from_date]);
$custStmt->execute($finalCustParams);
$allCustomers = $custStmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($allCustomers)) {
    echo json_encode(['data' => []]);
    exit;
}

$all_cus_pofile_ids = array_column($allCustomers, 'cus_profile_id');
$all_cus_profile_ids_str = implode(',', array_map('intval', $all_cus_pofile_ids));

// 4. DueNil filtering - Unified query
$dueNilFilterStmt = $pdo->prepare("SELECT DISTINCT cs5.cus_profile_id FROM customer_status cs5
    JOIN (
        SELECT c.cus_profile_id, MIN(c.coll_date) AS first_coll_date FROM collection c
        WHERE MONTH(c.coll_date) = MONTH(?) AND YEAR(c.coll_date) = YEAR(?) GROUP BY c.cus_profile_id
    ) first_col ON cs5.cus_profile_id = first_col.cus_profile_id
    JOIN collection col ON col.cus_profile_id = first_col.cus_profile_id AND col.coll_date = first_col.first_coll_date AND col.coll_sub_status = 'Due Nil'
    WHERE cs5.coll_status = 'Closed' AND cs5.cus_profile_id IN ($all_cus_profile_ids_str)
    UNION
    SELECT DISTINCT c.cus_profile_id FROM collection c 
    JOIN customer_status cs ON cs.cus_profile_id = c.cus_profile_id
    WHERE c.coll_sub_status = 'Due Nil' AND DATE(c.coll_date) > ? AND cs.coll_status = 'Closed' AND c.cus_profile_id IN ($all_cus_profile_ids_str)
    AND NOT EXISTS (SELECT 1 FROM collection x WHERE x.cus_profile_id = c.cus_profile_id AND YEAR(x.coll_date) = YEAR(c.coll_date) AND MONTH(x.coll_date) = MONTH(c.coll_date) AND x.coll_date < c.coll_date)
    AND (
        NOT EXISTS (SELECT 1 FROM collection s WHERE s.cus_profile_id = c.cus_profile_id AND YEAR(s.coll_date) = YEAR(?) AND MONTH(s.coll_date) = MONTH(?))
        OR (
            NOT EXISTS (SELECT 1 FROM collection s2 WHERE s2.cus_profile_id = c.cus_profile_id AND YEAR(s2.coll_date) = YEAR(?) AND MONTH(s2.coll_date) = MONTH(?))
            AND NOT EXISTS (SELECT 1 FROM collection p WHERE p.cus_profile_id = c.cus_profile_id AND YEAR(p.coll_date) = YEAR(DATE_SUB(?, INTERVAL 1 MONTH)) AND MONTH(p.coll_date) = MONTH(DATE_SUB(?, INTERVAL 1 MONTH)))
        )
    )
");

$dueNilFilterStmt->execute([$from_date, $from_date, $from_date, $from_date, $from_date, $from_date, $from_date, $from_date, $from_date]);
$colls_DueNilCusProfileIds = $dueNilFilterStmt->fetchAll(PDO::FETCH_COLUMN);
$filtered_ids = array_diff($all_cus_pofile_ids, $colls_DueNilCusProfileIds);
$filtered_ids_map = array_flip($filtered_ids); // Fast O(1) lookup map instead of in_array()

// 5. Bulk Collection data retrieval
$collectionData = [];
if (!empty($filtered_ids)) {
    $filtered_ids_str = implode(',', array_map('intval', $filtered_ids));
    $colStmt = $pdo->prepare("SELECT c.cus_profile_id, c.coll_date, c.trans_date, c.due_amt_track,
        CASE WHEN c.trans_date IS NOT NULL AND c.trans_date <> '0000-00-00' THEN c.trans_date ELSE c.coll_date END AS effective_coll_date
    FROM collection c
    WHERE c.cus_profile_id IN ($filtered_ids_str)
    AND DATE( CASE WHEN c.trans_date IS NOT NULL AND c.trans_date <> '0000-00-00'THEN c.trans_date ELSE c.coll_date END) <= ?
    ORDER BY c.cus_profile_id, effective_coll_date");
    $colStmt->execute([$from_date]);

    while ($col = $colStmt->fetch(PDO::FETCH_ASSOC)) {
        $collectionData[$col['cus_profile_id']][] = $col;
    }
}

// Group customers by Zone first to completely avoid repeated array scanning loops
$customersByZone = [];
foreach ($allCustomers as $cust) {
    if (isset($filtered_ids_map[$cust['cus_profile_id']])) {
        $customersByZone[$cust['line_id']][] = $cust;
    }
}

// **6. Processing Core Counting Logic grouped by Zone**
$start_month = strtotime($fromDate_month_start);

foreach ($selectedLines as $line_id) {
    $fullname = $lineNames[$line_id] ?? '';

    $t_current_count = $balance_count = $payable_zero = 0;
    $balance_cus_profile_ids = [];
    $to_follow_unpaid_cus_profile_ids = [];
    $followed_unpaid_cus_profile_ids = [];

    $zoneCustomers = $customersByZone[$line_id] ?? [];

    foreach ($zoneCustomers as $cust) {
        $cus_profile_id = $cust['cus_profile_id'];
        $collList = $collectionData[$cus_profile_id] ?? [];
        $end = min($cust['maturity_date'], $from_date);
        $start = $cust['due_startdate'];

        // Calculate due periods as of the first day of the month
        $months = calculateDuePeriods(
            $cust['due_startdate'],
            $fromDate_month_start,
            $cust['due_method'],
            $cust['scheme_due_method']
        );

        $pending_month = max(0, $months - 1);
        $collectedTillMonthStart = 0;

        foreach ($collList as $coll) {
            if (strtotime($coll['effective_coll_date']) < $start_month) {
                $collectedTillMonthStart += (int)$coll['due_amt_track'];
            }
        }

        $payable_amount = ($months * $cust['due_amnt']) - $collectedTillMonthStart;
        $pending_amount_atMonthStart = ($pending_month * $cust['due_amnt']) - $collectedTillMonthStart;

        $maturity_month_str = date('Y-m', strtotime($cust['maturity_date']));
        $from_month_str = date('Y-m', strtotime($fromDate_month_start));

        $isCurrentMonthStart = $payable_amount <= $cust['due_amnt'] &&
            $pending_amount_atMonthStart <= 0 &&
            (
                (($cust['scheme_due_method'] === '1' || $cust['due_method'] === 'Monthly')
                    && $maturity_month_str >= $from_month_str)
                ||
                (($cust['scheme_due_method'] != '1' || $cust['due_method'] != 'Monthly')
                    && strtotime($cust['maturity_date']) > $start_month)
            );

        if ($isCurrentMonthStart) {
            $t_current_count++;

            if ($payable_amount > 0) {
                $balance_count++;
                $balance_cus_profile_ids[] = $cus_profile_id;
            }

            if ($payable_amount <= 0) {
                $payable_zero++;
            }
        }
    }

    $balance_cus_profile_str = $balance_cus_profile_ids ? implode(',', array_map('intval', $balance_cus_profile_ids)) : '0';

    // Commitment + Payment metrics initialization
    $to_follow_paid = $to_follow_unpaid = $followed_paid = $followed_unpaid = 0;
    $mobile_commitment_paid = $mobile_commitment_unpaid = $mobile_unavailable_paid = $mobile_unavailable_unpaid = 0;
    $direct_commitment_paid = $direct_commitment_unpaid = $direct_unavailable_paid = $direct_unavailable_unpaid = 0;
    $mobile_total = $direct_total = $mobile_paid_count = $direct_paid_count = 0;

    $mobile_commitment_paid_ids = $mobile_commitment_unpaid_ids = [];

    if ($balance_cus_profile_str !== '0') {
        $commitmentData = [];
        $payment_cache = [];

        $commitmentStmt = $pdo->prepare("SELECT com.cus_profile_id, com.follow_type, com.follow_status,
            ROW_NUMBER() OVER (PARTITION BY com.cus_profile_id ORDER BY FIELD(com.follow_status, 8,1,2,3,4,5,6,7)) as rn
            FROM commitment com
            WHERE com.cus_profile_id IN ($balance_cus_profile_str)
            AND com.created_date BETWEEN ? AND ?
        ");
        $commitmentStmt->execute(["$from_date 00:00:00", "$to_date 23:59:59"]);

        while ($row = $commitmentStmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['rn'] > 1) {
                continue;
            }
            $cus_profile_id = $row['cus_profile_id'];
            $follow_type = $row['follow_type'];
            $follow_status = (int)$row['follow_status'];

            if (!isset($commitmentData[$cus_profile_id])) {
                $commitmentData[$cus_profile_id] = ['follow_type' => $follow_type, 'follow_status' => $follow_status];
            } else {
                $old = (int)$commitmentData[$cus_profile_id]['follow_status'];
                if (
                    $follow_status == 8 || ($follow_status == 1 && in_array($old, [2, 3, 4, 5, 6, 7])) ||
                    (in_array($follow_status, [2, 3, 4, 5, 6, 7]) && $old == 1)
                ) {
                    $commitmentData[$cus_profile_id] = ['follow_type' => $follow_type, 'follow_status' => $follow_status];
                }
            }
        }

        $paymentStmt = $pdo->prepare("SELECT DISTINCT c.cus_profile_id FROM collection c WHERE c.cus_profile_id IN ($balance_cus_profile_str) AND DATE( CASE WHEN c.trans_date IS NOT NULL  AND c.trans_date <> '0000-00-00' THEN c.trans_date ELSE c.coll_date END) BETWEEN ? AND ? AND c.due_amt_track > 0");
        $paymentStmt->execute([$from_date, $to_date]);
        while ($row = $paymentStmt->fetch(PDO::FETCH_ASSOC)) {
            $payment_cache[$row['cus_profile_id']] = true;
        }

        // Single pass counting metrics logic execution
        foreach ($balance_cus_profile_ids as $cus_profile_id) {
            $has_payment = isset($payment_cache[$cus_profile_id]);
            $has_commitment = isset($commitmentData[$cus_profile_id]);

            if ($has_commitment) {
                $has_payment ? $followed_paid++ : $followed_unpaid_cus_profile_ids[] = $cus_profile_id;
            } else {
                $has_payment ? $to_follow_paid++ : $to_follow_unpaid_cus_profile_ids[] = $cus_profile_id;
            }
        }

        $followed_unpaid = count($followed_unpaid_cus_profile_ids);
        $to_follow_unpaid = count($to_follow_unpaid_cus_profile_ids);

        foreach ($commitmentData as $cus_profile_id => $cData) {
            $follow_type = $cData['follow_type'];
            $follow_status = $cData['follow_status'];
            $has_payment = isset($payment_cache[$cus_profile_id]);

            if ($follow_type == 2) { // Mobile
                $mobile_total++;
                if ($follow_status == 8) {
                    $has_payment ? $mobile_paid_count++ : $mobile_commitment_unpaid++;
                } elseif ($follow_status == 1) {
                    if ($has_payment) {
                        $mobile_commitment_paid++;
                        $mobile_commitment_paid_ids[] = $cus_profile_id;
                    } else {
                        $mobile_commitment_unpaid++;

                    }
                } elseif (in_array($follow_status, [2, 3, 4, 5, 6, 7])) {
                    $has_payment ? $mobile_unavailable_paid++ : $mobile_unavailable_unpaid++;
                }
            } elseif ($follow_type == 1) { // Direct
                $direct_total++;
                if ($follow_status == 8) {
                    $has_payment ? $direct_paid_count++ : $direct_commitment_unpaid++;
                } elseif ($follow_status == 1) {
                    $has_payment ? $direct_commitment_paid++ : $direct_commitment_unpaid++;

                } elseif (in_array($follow_status, [2, 3, 4, 5, 6, 7])) {
                    $has_payment ? $direct_unavailable_paid++ : $direct_unavailable_unpaid++;
                }
            }
        }
    }

    $data[] = [
        'sno' => $sno++,
        'fullname' => $fullname,
        'total_count' => $t_current_count,
        'payable_zero' => $payable_zero,
        'balance_count' => $balance_count,
        'to_follow_paid' => $to_follow_paid,
        'to_follow_unpaid' => $to_follow_unpaid,
        'to_follow_unpaid_cus_profile_ids' => $to_follow_unpaid_cus_profile_ids,
        'followed_unpaid_cus_profile_ids' => $followed_unpaid_cus_profile_ids,
        'followed_paid' => $followed_paid,
        'followed_unpaid' => $followed_unpaid,
        'mobile_commitment_paid' => $mobile_commitment_paid,
        'mobile_commitment_unpaid' => $mobile_commitment_unpaid,
        'mobile_unavailable_paid' => $mobile_unavailable_paid,
        'mobile_unavailable_unpaid' => $mobile_unavailable_unpaid,
        'mobile_paid' => $mobile_paid_count,
        'mobile_total' => $mobile_total,
        'direct_commitment_paid' => $direct_commitment_paid,
        'direct_commitment_unpaid' => $direct_commitment_unpaid,
        'direct_unavailable_paid' => $direct_unavailable_paid,
        'direct_unavailable_unpaid' => $direct_unavailable_unpaid,
        'direct_paid' => $direct_paid_count,
        'direct_total' => $direct_total
    ];
}

// 7. Calculate Grand Totals safely
$grand_total = [
    'sno' => 'Total',
    'fullname' => '',
    'total_count' => 0,
    'payable_zero' => 0,
    'balance_count' => 0,
    'to_follow_paid' => 0,
    'to_follow_unpaid' => 0,
    'followed_paid' => 0,
    'followed_unpaid' => 0,
    'mobile_commitment_paid' => 0,
    'mobile_commitment_unpaid' => 0,
    'mobile_unavailable_paid' => 0,
    'mobile_unavailable_unpaid' => 0,
    'mobile_paid' => 0,
    'mobile_total' => 0,
    'direct_commitment_paid' => 0,
    'direct_commitment_unpaid' => 0,
    'direct_unavailable_paid' => 0,
    'direct_unavailable_unpaid' => 0,
    'direct_paid' => 0,
    'direct_total' => 0
];

foreach ($data as $row) {
    foreach ($grand_total as $key => $val) {
        if ($key !== 'sno' && $key !== 'fullname') {
            $grand_total[$key] += is_numeric($row[$key] ?? null) ? $row[$key] : 0;
        }
    }
}

$data[] = $grand_total;
echo json_encode(['data' => $data]);
