<?php

include '../../../ajaxconfig.php';

$to_date = date('Y-m-d', strtotime($_POST['to_date']));
$from_date = date('Y-m-d', strtotime($_POST['from_date']));
$fromDate_month_start = date('Y-m-01', strtotime($from_date));
$user_id = $_POST['user_id'] ?? '';
$data = [];

// **1. User query - Cached result**
$userStmt = $pdo->prepare("SELECT id, name, line 
    FROM users WHERE line IS NOT NULL 
    AND line != '' AND id = ?");
$userStmt->execute([$user_id]);
$userRow = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$userRow) {
    echo json_encode(['data' => []]);
    exit;
}

$fullname = $userRow['name'];
$line_ids = array_filter(array_map('intval', explode(',', $userRow['line'])));
if (empty($line_ids)) {
    echo json_encode(['data' => []]);
    exit;
}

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

// **This will store the single unified row calculation**
$unified_metrics = [
    'total_count' => 0, 'payable_zero' => 0, 'balance_count' => 0,
    'to_follow_paid' => 0, 'to_follow_unpaid' => 0, 'followed_paid' => 0, 'followed_unpaid' => 0,
    'mobile_commitment_paid' => 0, 'mobile_commitment_unpaid' => 0, 'mobile_unavailable_paid' => 0, 'mobile_unavailable_unpaid' => 0,
    'mobile_paid' => 0, 'mobile_total' => 0, 'direct_commitment_paid' => 0, 'direct_commitment_unpaid' => 0,
    'direct_unavailable_paid' => 0, 'direct_unavailable_unpaid' => 0, 'direct_paid' => 0, 'direct_total' => 0,
    'to_follow_unpaid_cus_profile_ids' => [], 'followed_unpaid_cus_profile_ids' => []
];

// **2. COMBINED OD + DueNil query - Single execution**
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
    $row['coll_status'] == 'OD' ? $odCusProfileIds[] = $row['cus_profile_id'] : $dueNilCusProfileIds[] = $row['cus_profile_id'];
}
$odCusProfileIdStr = $odCusProfileIds ? implode(',', array_map('intval', $odCusProfileIds)) : '0';
$dueNilCusProfileIdStr = $dueNilCusProfileIds ? implode(',', array_map('intval', $dueNilCusProfileIds)) : '0';

// **OPTIMIZATION 1: Move Static DueNil Filtering Query OUTSIDE of the line loop**
$dueNilFilterStmt = $pdo->prepare("SELECT DISTINCT cs5.cus_profile_id FROM customer_status cs5
    JOIN (
        SELECT c.cus_profile_id, MIN(c.coll_date) AS first_coll_date FROM collection c
        WHERE MONTH(c.coll_date) = MONTH(?) AND YEAR(c.coll_date) = YEAR(?) GROUP BY c.cus_profile_id
    ) first_col ON cs5.cus_profile_id = first_col.cus_profile_id
    JOIN collection col ON col.cus_profile_id = first_col.cus_profile_id AND col.coll_date = first_col.first_coll_date AND col.coll_sub_status = 'Due Nil'
    WHERE cs5.coll_status = 'Closed'
    UNION
    SELECT DISTINCT c.cus_profile_id FROM collection c 
    JOIN customer_status cs ON cs.cus_profile_id = c.cus_profile_id
    WHERE c.coll_sub_status = 'Due Nil' AND DATE(c.coll_date) > ? AND cs.coll_status = 'Closed'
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
// Convert to flip mapping once for O(1) lookups later
$colls_DueNilMap = array_flip($colls_DueNilCusProfileIds);

// **OPTIMIZATION 2: Prepare statements ONCE outside the loop to reduce processing overhead**
$custStmt = $pdo->prepare("SELECT cp.id as cus_profile_id, lelc.loan_id, cs.coll_status, cs.bal_amnt, lelc.due_amnt, lelc.total_amnt,
    lelc.due_startdate, lelc.scheme_due_method, lelc.due_method, lelc.maturity_date
    FROM customer_profile cp
    JOIN loan_issue li ON li.cus_profile_id = cp.id
    JOIN loan_entry_loan_calculation lelc ON lelc.cus_profile_id = cp.id
    LEFT JOIN customer_status cs ON cp.id = cs.cus_profile_id
    JOIN area_creation_area_name acan ON cp.area = acan.area_id
    JOIN area_creation ac ON ac.id = acan.area_creation_id 
    JOIN line_name_creation lnc ON lnc.id = ac.line_id
    WHERE lnc.id = ?
    AND (
        cs.bal_amnt > 0 
        OR (cs.coll_status = 'Closed' AND cs.in_closed_date IS NOT NULL
            AND (YEAR(cs.in_closed_date) > YEAR(?) OR (YEAR(cs.in_closed_date) = YEAR(?) 
                AND MONTH(cs.in_closed_date) >= MONTH(?))))
        OR li.cus_profile_id IN ($odCusProfileIdStr)
        OR li.cus_profile_id IN ($dueNilCusProfileIdStr)
    )
    AND DATE(li.issue_date) < ?
    GROUP BY lelc.loan_id
");

// Pre-create time-stamp calculations to save CPU cycles inside iterations
$start_month = strtotime($fromDate_month_start);
$from_date_ym = date('Y-m', strtotime($from_date));
$from_date_start_ym = date('Y-m', $start_month);

// Loop through each line ID in the background
foreach ($line_ids as $current_line_id) {

    $custStmt->execute([$current_line_id, $from_date, $from_date, $from_date, $fromDate_month_start]);
    $customers = $custStmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($customers)) {
        continue;
    }

    // Process valid IDs through the global filtering map
    $filtered_ids = [];
    foreach ($customers as $cust) {
        if (!isset($colls_DueNilMap[$cust['cus_profile_id']])) {
            $filtered_ids[] = $cust['cus_profile_id'];
        }
    }

    if (empty($filtered_ids)) {
        continue;
    }

    $filtered_ids_map = array_flip($filtered_ids);
    $id_list = implode(',', array_map('intval', $filtered_ids));

    // **5. Collection data retrieval**
    $collectionData = [];

    $colStmt = $pdo->prepare("SELECT c.cus_profile_id, c.coll_date, c.trans_date, c.due_amt_track,
        CASE WHEN c.trans_date IS NOT NULL AND c.trans_date <> '0000-00-00' THEN c.trans_date ELSE c.coll_date END AS effective_coll_date
    FROM collection c
    WHERE c.cus_profile_id IN ($id_list)
    AND DATE( CASE WHEN c.trans_date IS NOT NULL AND c.trans_date <> '0000-00-00'THEN c.trans_date ELSE c.coll_date END) <= ?
    ORDER BY c.cus_profile_id, effective_coll_date");

    $colStmt->execute([$from_date]);
    while ($col = $colStmt->fetch(PDO::FETCH_ASSOC)) {
        $collectionData[$col['cus_profile_id']][] = $col;
    }
    // Main loops matching and logical metrics
    $t_current_count = $balance_count = $payable_zero = 0;
    $balance_cus_profile_ids = [];
    $to_follow_unpaid_cus_profile_ids = [];
    $followed_unpaid_cus_profile_ids = [];

    foreach ($customers as $cust) {
        if (!isset($filtered_ids_map[$cust['cus_profile_id']])) {
            continue;
        }

        $collList = $collectionData[$cust['cus_profile_id']] ?? [];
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

        $maturity_ym = date('Y-m', strtotime($cust['maturity_date']));
        $isCurrentMonthStart = $payable_amount <= $cust['due_amnt'] && $pending_amount_atMonthStart <= 0 && (
            (($cust['scheme_due_method'] === '1' || $cust['due_method'] === 'Monthly') && $maturity_ym >= $from_date_start_ym)
            || (($cust['scheme_due_method'] != '1' || $cust['due_method'] != 'Monthly') && strtotime($cust['maturity_date']) > $start_month)
        );

        if ($isCurrentMonthStart) {
            $t_current_count++;
            if ($payable_amount > 0) {
                $balance_count++;
                $balance_cus_profile_ids[] = $cust['cus_profile_id'];
            }
            if ($payable_amount <= 0) {
                $payable_zero++;
            }
        }
    }

    if (!empty($balance_cus_profile_ids)) {
        $balance_cus_profile_str = implode(',', array_map('intval', $balance_cus_profile_ids));
        // **6. Commitment + Payment calculation**
        $to_follow_count = $to_follow_paid = $to_follow_unpaid = $followed_count = $followed_paid = 0;
        $payment_cache = [];
        $commitmentData = [];

        $mobile_commitment_paid = $mobile_commitment_unpaid = $mobile_unavailable_paid = $mobile_unavailable_unpaid = 0;
        $direct_commitment_paid = $direct_commitment_unpaid = $direct_unavailable_paid = $direct_unavailable_unpaid = 0;
        $mobile_total = $direct_total = $mobile_paid_count = $direct_paid_count = 0;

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
            $commitmentData[$row['cus_profile_id']] = ['follow_type' => $row['follow_type'], 'follow_status' => (int)$row['follow_status']];
        }

        $paymentStmt = $pdo->prepare("SELECT DISTINCT c.cus_profile_id FROM collection c WHERE c.cus_profile_id IN ($balance_cus_profile_str) AND DATE( CASE WHEN c.trans_date IS NOT NULL  AND c.trans_date <> '0000-00-00' THEN c.trans_date ELSE c.coll_date END) BETWEEN ? AND ? AND c.due_amt_track > 0");
        $paymentStmt->execute([$from_date,$to_date]);

        while ($row = $paymentStmt->fetch(PDO::FETCH_ASSOC)) {
            $payment_cache[$row['cus_profile_id']] = true;
        }

        foreach ($balance_cus_profile_ids as $cus_profile_id) {
            $has_payment = isset($payment_cache[$cus_profile_id]);
            $has_commitment = isset($commitmentData[$cus_profile_id]);

            if ($has_commitment) {
                $followed_count++;
                $has_payment ? $followed_paid++ : $followed_unpaid_cus_profile_ids[] = (string)$cus_profile_id;
            } else {
                $to_follow_count++;
                $has_payment ? $to_follow_paid++ : $to_follow_unpaid_cus_profile_ids[] = (string)$cus_profile_id;
            }
        }

        $to_follow_unpaid = $to_follow_count - $to_follow_paid;
        $followed_unpaid = $followed_count - $followed_paid;

        foreach ($commitmentData as $cus_profile_id => $cData) {
            $follow_type = $cData['follow_type'];
            $follow_status = $cData['follow_status'];
            $has_payment = isset($payment_cache[$cus_profile_id]);

            if ($follow_type == 2) { // Mobile
                $mobile_total++;
                if ($follow_status == 8) {
                    $has_payment ? $mobile_paid_count++ : $mobile_commitment_unpaid++;
                } elseif ($follow_status == 1) {
                    $has_payment ? $mobile_commitment_paid++ : $mobile_commitment_unpaid++;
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

        // Merge calculations straight into parent accumulator container
        $unified_metrics['total_count'] += $t_current_count;
        $unified_metrics['payable_zero'] += $payable_zero;
        $unified_metrics['balance_count'] += $balance_count;
        $unified_metrics['to_follow_paid'] += $to_follow_paid;
        $unified_metrics['to_follow_unpaid'] += $to_follow_unpaid;
        $unified_metrics['followed_paid'] += $followed_paid;
        $unified_metrics['followed_unpaid'] += $followed_unpaid;
        $unified_metrics['mobile_commitment_paid'] += $mobile_commitment_paid;
        $unified_metrics['mobile_commitment_unpaid'] += $mobile_commitment_unpaid;
        $unified_metrics['mobile_unavailable_paid'] += $mobile_unavailable_paid;
        $unified_metrics['mobile_unavailable_unpaid'] += $mobile_unavailable_unpaid;
        $unified_metrics['mobile_paid'] += $mobile_paid_count;
        $unified_metrics['mobile_total'] += $mobile_total;
        $unified_metrics['direct_commitment_paid'] += $direct_commitment_paid;
        $unified_metrics['direct_commitment_unpaid'] += $direct_commitment_unpaid;
        $unified_metrics['direct_unavailable_paid'] += $direct_unavailable_paid;
        $unified_metrics['direct_unavailable_unpaid'] += $direct_unavailable_unpaid;
        $unified_metrics['direct_paid'] += $direct_paid_count;
        $unified_metrics['direct_total'] += $direct_total;
        $unified_metrics['to_follow_unpaid_cus_profile_ids'] = array_values(array_unique(array_merge($unified_metrics['to_follow_unpaid_cus_profile_ids'], $to_follow_unpaid_cus_profile_ids)));
        $unified_metrics['followed_unpaid_cus_profile_ids'] = array_values(array_unique(array_merge($unified_metrics['followed_unpaid_cus_profile_ids'], $followed_unpaid_cus_profile_ids)));
    } else {
        // If there are no balanced requirement IDs, just pass up basic current tallies
        $unified_metrics['total_count'] += $t_current_count;
        $unified_metrics['payable_zero'] += $payable_zero;
    }
}

// **7. Format output into exactly a SINGLE unified user row record + GRAND TOTAL row**
$single_record = array_merge([
    'sno' => 1,
    'fullname' => $fullname ?? ''
], $unified_metrics);

$data[] = $single_record;

$data[] = array_merge([
    'sno' => 'Total',
    'fullname' => 'GRAND TOTAL'
], $unified_metrics);

echo json_encode(['data' => $data]);
