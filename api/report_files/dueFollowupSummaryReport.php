<?php

include('../../ajaxconfig.php');

$to_date = date('Y-m-d', strtotime($_POST['to_date']));
$toDate_month_start = date('Y-m-01', strtotime($to_date));
$user_id = isset($_POST['user_id']) ? $_POST['user_id'] : '';

$selectedType = $_POST['selectedType'] ?? '';
$selectedVal = $_POST['selectedVal'] ?? '';

if ($selectedType == '2') {
    $line_ids_str = is_array($selectedVal)
        ? implode(',', array_map('intval', $selectedVal))
        : $selectedVal;
}

function monthDiff($start, $end)
{
    return ((date('Y', strtotime($end)) - date('Y', strtotime($start))) * 12)
        + (date('n', strtotime($end)) - date('n', strtotime($start)) + 1);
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

// ===== Extra ID Collections =====
$odReqIds = [];
$odQuery = $pdo->query("SELECT DISTINCT cs.cus_profile_id
    FROM customer_status cs
    JOIN collection col ON cs.cus_profile_id = col.cus_profile_id
    WHERE cs.coll_status='OD'
    AND col.coll_sub_status IN ('Current','Due Nil','Pending','OD')
    AND DATE_FORMAT(col.coll_date, '%Y-%m-01') >= DATE_FORMAT('$to_date', '%Y-%m-01')");
while ($row = $odQuery->fetch(PDO::FETCH_ASSOC)) {
    $odReqIds[] = $row['cus_profile_id'];
}
$odReqIdStr = !empty($odReqIds) ? implode(',', $odReqIds) : 0;

$DueNilReqIds = [];
$DueNilQuery = $pdo->query("SELECT DISTINCT cs.cus_profile_id
    FROM customer_status cs
    JOIN collection col ON cs.cus_profile_id = col.cus_profile_id
    WHERE cs.coll_status='Due Nil'
    AND col.coll_sub_status IN ('Current','Due Nil','Pending','OD')
    AND DATE_FORMAT(col.coll_date, '%Y-%m-01') >= DATE_FORMAT('$to_date', '%Y-%m-01')");
while ($row = $DueNilQuery->fetch(PDO::FETCH_ASSOC)) {
    $DueNilReqIds[] = $row['cus_profile_id'];
}
$DueNilReqIdStr = !empty($DueNilReqIds) ? implode(',', $DueNilReqIds) : 0;

// ===== Loan Category Map =====
$loan_category_map = [];
$loanCatQry = $pdo->query("SELECT id, loan_category FROM loan_category");
while ($row = $loanCatQry->fetch()) {
    $loan_category_map[$row['id']] = $row['loan_category'];
}

// ===== User List / Zone Selection =====
$zone_name = '';
if ($selectedType == '1') {

    $userQry = $pdo->query("SELECT name AS fullname, line AS lineIds FROM users
        WHERE FIND_IN_SET('25', TRIM(BOTH '()' FROM screens))
        AND id = '$user_id'
    ");
} elseif ($selectedType == '2') {

    $userQry = $pdo->query("SELECT linename AS fullname, id AS lineIds
        FROM line_name_creation
        WHERE id IN ($line_ids_str)
    ");
} else {

    echo json_encode([
        "draw" => 0,
        "recordsTotal" => 0,
        "recordsFiltered" => 0,
        "data" => []
    ]);
    exit;
}

$loan_category = [];
$loanCategoryQry = $pdo->query("SELECT id FROM loan_category");
while ($row = $loanCategoryQry->fetch(PDO::FETCH_ASSOC)) {
    $loan_category[] = (int)$row['id'];
}

$sno = 1;
$data = [];
$grand_totals = [
    'total_count' => 0,
    't_current_count' => 0,
    'payable_zero' => 0,
    'paid' => 0,
    'partially_paid' => 0,
    'unpaid' => 0,
    'balance_count' => 0,
    'total_paid' => 0
];

while ($userRow = $userQry->fetch()) {
    $fullname = $userRow['fullname'];

    if ($selectedType == '1') { //User
        $line_ids = array_filter(
            array_map('intval', explode(',', $userRow['lineIds']))
        );

        $due_followup_lines = implode(',', $line_ids);
    } else {
        $due_followup_lines = $userRow['lineIds'];
    }

    $condition = "lnc.id IN ($due_followup_lines)";

    $loan_category_data = [];

    foreach ($loan_category as $cat_id) {
        $cat_name = $loan_category_map[$cat_id] ?? "Unknown($cat_id)";
        if (!isset($loan_category_data[$cat_id])) {
            $loan_category_data[$cat_id] = [
                'sno' => 0,
                'fullname' => $fullname,
                'loan_category' => $cat_name,
                'total_count' => 0,
                't_current_count' => 0,
                'payable_zero' => 0,
                'paid' => 0,
                'partially_paid' => 0,
                'unpaid' => 0,
                'balance_count' => 0,
                'total_paid' => 0,
                'paid_percentage' => 0,
                'unpaid_percentage' => 0
            ];
        }

        // ===== Fetch Customers =====
        $custQry = $pdo->query("SELECT cp.id AS cus_profile_id, cs.coll_status, cs.bal_amnt, lelc.due_amnt, lelc.total_amnt, 
                lelc.due_startdate, lelc.scheme_due_method, lelc.due_method, lelc.maturity_date
                FROM customer_profile cp
                JOIN loan_issue li ON cp.id = li.cus_profile_id AND li.balance_amount = 0
                JOIN loan_entry_loan_calculation lelc ON li.cus_profile_id = lelc.cus_profile_id
                LEFT JOIN customer_status cs ON li.cus_profile_id = cs.cus_profile_id
                JOIN area_creation_area_name acan ON cp.area = acan.area_id
                JOIN area_creation ac ON ac.id = acan.area_creation_id
                JOIN line_name_creation lnc ON lnc.id = ac.line_id
                WHERE 
                lelc.loan_category = $cat_id
                AND $condition
                AND (cs.bal_amnt > 0 
                    OR (cs.coll_status='Closed' AND cs.in_closed_date IS NOT NULL
                        AND (YEAR(cs.in_closed_date) > YEAR('$to_date')
                        OR (YEAR(cs.in_closed_date) = YEAR('$to_date') 
                        AND MONTH(cs.in_closed_date) >= MONTH('$to_date'))))
                    OR li.cus_profile_id IN ($odReqIdStr)
                    OR li.cus_profile_id IN ($DueNilReqIdStr)
                )
                AND DATE(li.issue_date) < '$toDate_month_start' ");

        $customers = $custQry->fetchAll(PDO::FETCH_ASSOC);
        if (!$customers) {
            continue;
        }

        // ===== Fix: total_count counts all fetched customers before filtering =====
        $loan_category_data[$cat_id]['total_count'] += count($customers);

        $cus_profile_ids = array_column($customers, 'cus_profile_id');

        // ===== Exclude Collection Due Nil =====
        $coll_DueNilReqIds = [];
        $coll_DueNilQuery = $pdo->query("SELECT DISTINCT cs.cus_profile_id
                FROM customer_status cs
                JOIN (SELECT c.cus_profile_id, MIN(c.coll_date) AS first_coll_date
                    FROM collection c
                    WHERE MONTH(c.coll_date) = MONTH('$to_date') AND YEAR(c.coll_date) = YEAR('$to_date')
                    GROUP BY c.cus_profile_id) fc ON cs.cus_profile_id = fc.cus_profile_id
                JOIN collection col ON col.cus_profile_id = fc.cus_profile_id AND col.coll_date = fc.first_coll_date
                WHERE cs.coll_status='Closed' AND col.coll_sub_status='Due Nil'");
        while ($row = $coll_DueNilQuery->fetch(PDO::FETCH_ASSOC)) {
            $coll_DueNilReqIds[] = $row['cus_profile_id'];
        }

        $filtered_ids = array_diff($cus_profile_ids, $coll_DueNilReqIds);
        if (!$filtered_ids) {
            continue;
        }
        $id_list = implode(',', $filtered_ids);

        // ===== Collection Data =====
        $collectionData = [];

        $colQry = $pdo->query("SELECT c.cus_profile_id, c.coll_date, c.trans_date, c.payable_amt, c.due_amt_track, c.total_paid_track, CASE WHEN c.trans_date IS NOT NULL AND YEAR(c.trans_date) <> 0 THEN c.trans_date ELSE c.coll_date END AS effective_coll_date
        FROM collection c
        WHERE c.cus_profile_id IN ($id_list)
        AND DATE( CASE WHEN c.trans_date IS NOT NULL AND YEAR(c.trans_date) <> 0 THEN c.trans_date ELSE c.coll_date END) <= '$to_date'
        ORDER BY c.cus_profile_id, effective_coll_date ASC");
        while ($col = $colQry->fetch(PDO::FETCH_ASSOC)) {
            $collectionData[$col['cus_profile_id']][] = $col;
        }

        // ===== Paid Summary =====
        $paidSummary = [];
        $paidQry = $pdo->query("SELECT c.cus_profile_id, SUM(c.due_amt_track) AS total_paid, MIN(c.due_amt) AS monthly_due, MIN(a.due_startdate) AS due_start_from, MAX(CASE WHEN c.trans_date IS NOT NULL AND YEAR(c.trans_date) <> 0 THEN c.trans_date ELSE c.coll_date END) AS last_paid_date, COUNT(DISTINCT EXTRACT( YEAR_MONTH FROM CASE WHEN c.trans_date IS NOT NULL AND YEAR(c.trans_date) <> 0 THEN c.trans_date ELSE c.coll_date END)) AS paid_month_count, COALESCE(SUM(CASE WHEN DATE(CASE WHEN c.trans_date IS NOT NULL AND YEAR(c.trans_date) <> 0 THEN c.trans_date ELSE c.coll_date END) < DATE_FORMAT('$to_date', '%Y-%m-01') THEN c.due_amt_track ELSE 0 END),0) AS till_last_month_paid
        FROM collection c
        JOIN loan_entry_loan_calculation a ON c.cus_profile_id = a.cus_profile_id
        WHERE DATE( CASE WHEN c.trans_date IS NOT NULL AND YEAR(c.trans_date) <> 0 THEN c.trans_date ELSE c.coll_date END) <= '$to_date'
        AND c.cus_profile_id IN ($id_list)
        GROUP BY c.cus_profile_id");

        while ($row = $paidQry->fetch(PDO::FETCH_ASSOC)) {
            $start = new DateTime($row['due_start_from']);
            $end = new DateTime($to_date);
            $months = ($end->format('Y') - $start->format('Y')) * 12  + ($end->format('m') - $start->format('m')) + 1;

            $paidSummary[$row['cus_profile_id']] = [
                'total_paid' => (float) $row['total_paid'],
                'expected_due' => (float) ($months * $row['monthly_due']),
                'previous_due' => (float) (($months - 1) * $row['monthly_due']),
                'last_paid_date' => $row['last_paid_date'],
                'till_last_month_paid' => (float) $row['till_last_month_paid'],
                'paid_month_count' => (int) $row['paid_month_count'],
                'monthly_due' => (float) $row['monthly_due'],
                'due_start_from' => $row['due_start_from'],
                'future_due' => (float) (($months + 1) * $row['monthly_due'])
            ];
        }

        // ===== Classification =====
        foreach ($customers as $row) {
            $rid = $row['cus_profile_id'];
            if (!in_array($rid, $filtered_ids)) {
                continue;
            }
            $collList = $collectionData[$rid] ?? [];

            $end = strtotime(min($row['maturity_date'], $to_date));
            $start = strtotime($row['due_startdate']);
            $months = (date('Y', $end) - date('Y', $start)) * 12 + (date('m', $end) - date('m', $start)) + 1;

            // Calculate due periods as of the first day of the month
            $months = calculateDuePeriods(
                $row['due_startdate'],
                $toDate_month_start,
                $row['due_method'],
                $row['scheme_due_method']
            );

            $pending_month = max(0, $months - 1);
            $start_month = strtotime(date('Y-m-01', strtotime($to_date)));
            $collectedTillMonthStart = 0;

            // ===== Collection calculation =====
            foreach ($collList as $coll) {
                // Use trans_date when valid,
                // otherwise use coll_date
                $effectiveDate = $coll['effective_coll_date'];
                if (!empty($effectiveDate) && strtotime($effectiveDate) < $start_month) {
                    $collectedTillMonthStart +=
                        (int) $coll['due_amt_track'];
                }
            }

            $payable_amount = ($months * $row['due_amnt']) - $collectedTillMonthStart;
            $pending_amount_atMonthStart = ($pending_month * $row['due_amnt']) - $collectedTillMonthStart;

            // ===== Determine current and balance customer =====
            $isCurrentCustomer = false;
            $isBalanceCustomer = false;

            $iscurrentMonthStart = $payable_amount  <= $row['due_amnt'] && $pending_amount_atMonthStart <= 0 &&
            (
                (
                    ($row['scheme_due_method'] === '1' || $row['due_method'] === 'Monthly')
                    && date('Y-m', strtotime($row['maturity_date'])) >= date('Y-m', strtotime($toDate_month_start))
                )
                ||
                (
                    ($row['scheme_due_method'] != '1' || $row['due_method'] != 'Monthly')
                    && strtotime($row['maturity_date']) > strtotime($toDate_month_start)
                )
            );

            if ($iscurrentMonthStart) {
                $loan_category_data[$cat_id]['t_current_count']++;
                // echo $row['loan_id'] . "<br>";
                $isCurrentCustomer = true;
                // ===== Balance customer check =====
                if ($payable_amount > 0) {
                    $loan_category_data[$cat_id]['balance_count']++;
                    $isBalanceCustomer = true;
                }
            }

            // ===== Payable Zero (current customer) =====
            if ($isCurrentCustomer && $payable_amount <= 0) {
                $loan_category_data[$cat_id]['payable_zero']++;
            }
            // ===== Paid / Partially Paid / Unpaid =====
            // ===== Balance customer only =====
            if ($isBalanceCustomer) {

                if (isset($paidSummary[$rid])) {
                    $p = $paidSummary[$rid];
                    $expected_months = monthDiff($p['due_start_from'], $to_date);
                    switch (true) {
                        // ===== Fully Paid =====
                        case ($p['total_paid'] >= $p['expected_due'] && !empty($p['last_paid_date']) && date('Y-m', strtotime($p['last_paid_date'])) == date('Y-m', $start_month)):
                            $loan_category_data[$cat_id]['paid']++;
                            break;
                            // ===== Partially Paid =====
                        case ($p['total_paid'] > 0 && $p['total_paid'] < $p['expected_due'] && !empty($p['last_paid_date']) && date('Y-m', strtotime($p['last_paid_date'])) == date('Y-m', $start_month)):
                            $loan_category_data[$cat_id]['partially_paid']++;
                            break;
                            // ===== Unpaid =====
                        case ($p['total_paid'] == 0):
                            $loan_category_data[$cat_id]['unpaid']++;
                            break;
                        default:
                            $loan_category_data[$cat_id]['unpaid']++;
                            break;
                    }
                } else {
                    $loan_category_data[$cat_id]['unpaid']++;
                }
            }
        }
        // end customer loop
        // ===== Calculate total paid & percentages =====
        $total_paid = $loan_category_data[$cat_id]['paid'] + $loan_category_data[$cat_id]['partially_paid'];
        $balance = $loan_category_data[$cat_id]['balance_count'];
        $loan_category_data[$cat_id]['total_paid'] = $total_paid;
        $loan_category_data[$cat_id]['paid_percentage'] = ($balance > 0) ? round(($total_paid / $balance) * 100, 1) : 0;
        $loan_category_data[$cat_id]['unpaid_percentage'] = ($balance > 0) ? round(($loan_category_data[$cat_id]['unpaid'] / $balance) * 100, 1) : 0;
    } // end loan category loop

    foreach ($loan_category_data as $cat_data) {
        if ($cat_data['t_current_count'] > 0) {
            $cat_data['sno'] = $sno++;
            $data[] = $cat_data;
            foreach ($grand_totals as $key => $val) {
                $grand_totals[$key] += $cat_data[$key];
            }
        }
    }
} // While END


$total_paid = $grand_totals['paid'] + $grand_totals['partially_paid'];
$balance = $grand_totals['balance_count'];

$data[] = [
    'sno' => '',
    'fullname' => 'Total',
    'loan_category' => '',
    't_current_count' => $grand_totals['t_current_count'],
    'payable_zero' => $grand_totals['payable_zero'],
    'paid' => $grand_totals['paid'],
    'partially_paid' => $grand_totals['partially_paid'],
    'unpaid' => $grand_totals['unpaid'],
    'balance_count' => $balance,
    'total_paid' => $total_paid,
    'paid_percentage' => ($balance > 0) ? number_format(round(($total_paid / $balance) * 100, 1), 1) : '0.0',
    'unpaid_percentage' => ($balance > 0) ? number_format(round(($grand_totals['unpaid'] / $balance) * 100, 2), 1) : '0.0'
];

// ===== Pagination =====
$draw = isset($_POST['draw']) ? intval($_POST['draw']) : 0;
$start = isset($_POST['start']) ? intval($_POST['start']) : 0;
$length = isset($_POST['length']) ? intval($_POST['length']) : -1;

$recordsTotal = count($data);
$recordsFiltered = $recordsTotal;

if ($length != -1) {
    $data = array_slice($data, $start, $length);
}

// ===== Output JSON =====
echo json_encode([
    "draw" => $draw,
    "recordsTotal" => $recordsTotal,
    "recordsFiltered" => $recordsFiltered,
    "data" => $data
]);
