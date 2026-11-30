<?php
include '../../ajaxconfig.php';
@session_start();
$user_id = $_SESSION['user_id'];

$to_date = $_POST['to_date'];

$to_date_dt = new DateTime($to_date);
$to_date_time = strtotime($to_date);
$to_date_ym = $to_date_dt->format('Y-m');

$column = [
    'li.id',
    'lnc.linename',
    'lelc.loan_id',
    'li.issue_date',
    'lelc.maturity_date',
    'cp.cus_id',
    'cp.aadhar_num',
    'cp.cus_name',
    'anc.areaname',
    'bc.branch_name',
    'cp.mobile1',
    'lc.loan_category',
    'li.id',
    'li.id',
    'li.id',
    'li.id',
    'li.id',
    'li.id',
    'li.id',
    'li.id',
    'li.id',
    'li.id',
    'li.id',
];

$query = "SELECT li.id, lnc.linename, lelc.loan_id, li.issue_date, lelc.maturity_date, cp.cus_id, cp.aadhar_num, cp.cus_name, anc.areaname, bc.branch_name, cp.mobile1, lc.loan_category, ac.agent_name, lelc.loan_amnt, lelc.due_amnt, lelc.due_period, lelc.total_amnt, lelc.principal_amnt, lelc.interest_amnt,lelc.due_type, cs.status, c.due_amt_track, c.princ_amt_track, c.int_amt_track, c.pre_close_waiver , lelc.due_startdate, lelc.scheme_due_method,lelc.due_method
FROM loan_issue li  
JOIN customer_profile cp ON li.cus_profile_id = cp.id
JOIN loan_entry_loan_calculation lelc ON li.cus_profile_id = lelc.cus_profile_id
JOIN line_name_creation lnc ON cp.line = lnc.id
JOIN area_name_creation anc ON cp.area = anc.id
JOIN branch_creation bc ON lnc.branch_id = bc.id
JOIN loan_category_creation lcc ON lelc.loan_category = lcc.id
JOIN loan_category lc ON lcc.loan_category = lc.id
LEFT JOIN agent_creation ac ON lelc.agent_id = ac.id
LEFT JOIN(
    SELECT cus_profile_id,
        SUM(due_amt_track) AS due_amt_track,
        SUM(princ_amt_track) AS princ_amt_track,
        SUM(int_amt_track) AS int_amt_track,
        SUM(pre_close_waiver) AS pre_close_waiver
    FROM
        collection
    WHERE
        DATE(coll_date) <= DATE('$to_date')
    GROUP BY
        cus_profile_id
) c
ON
    li.cus_profile_id = c.cus_profile_id
JOIN customer_status cs ON
    li.cus_profile_id = cs.cus_profile_id
WHERE
    cs.status >= 7 AND cs.status NOT IN(13,14) AND DATE(li.issue_date) <= DATE('$to_date') AND(
        cs.closed_date IS NULL OR DATE(cs.closed_date) >= DATE('$to_date')
    )";

if (isset($_POST['search']) && $_POST['search'] != "") {
    $search = $_POST['search'];
    $query .= " AND (
        lnc.linename LIKE '%$search%' OR
        lelc.loan_id LIKE '%$search%' OR
        li.issue_date LIKE '%$search%' OR
        lelc.maturity_date LIKE '%$search%' OR
        cp.cus_id LIKE '%$search%' OR
        cp.aadhar_num LIKE '%$search%' OR
        cp.cus_name LIKE '%$search%' OR
        anc.areaname LIKE '%$search%' OR
        bc.branch_name LIKE '%$search%' OR
        cp.mobile1 LIKE '%$search%' OR
        lc.loan_category LIKE '%$search%'
    )";
}
$query .= "group by li.cus_profile_id";
$orderColumn = $_POST['order'][0]['column'] ?? null;
$orderDir = $_POST['order'][0]['dir'] ?? 'ASC';
if ($orderColumn !== null) {
    $query .= " ORDER BY " . $column[$orderColumn] . " " . $orderDir;
}
$statement = $pdo->prepare($query);
$statement->execute();
$number_filter_row = $statement->rowCount();

$start = $_POST['start'] ?? 0;
$length = $_POST['length'] ?? -1;
if ($length != -1) {
    $query .= " LIMIT $start, $length";
}

$statement = $pdo->prepare($query);
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);

$data = [];
$sno = 1;

foreach ($result as $row) {
    $sub_array = [];
    $balance_amt = ($row['due_type'] != 'Interest') ?
        intVal($row['total_amnt']) - intVal($row['due_amt_track']) - intVal($row['pre_close_waiver']) :
        intVal($row['principal_amnt']) - intVal($row['princ_amt_track']);

    // Don't show customer if balance amount is 0 or less
    if ($balance_amt <= 0) {
        continue;
    }

    $princ_amt = intVal($row['principal_amnt']) / $row['due_period'];
    $int_amt = intVal($row['interest_amnt']) / $row['due_period'];
    $response = calculatePrincipalAndInterest($princ_amt, $int_amt, $balance_amt);

    if (intVal($response['principal_paid']) > intVal($row['loan_amnt'])) {
        $diff = intVal($response['principal_paid']) - intVal($row['loan_amnt']);
        $response['interest_paid'] += $diff;
        $response['principal_paid'] = intVal($row['loan_amnt']);
    }

    $bal_due = round($balance_amt / $row['due_amnt'], 1);


    $start_date = new DateTime($row['due_startdate']);
    $maturity_dt = new DateTime($row['maturity_date']);

    $due_method = $row['due_method'];
    $scheme_due_method = $row['scheme_due_method'];

    $months = 0;
    $pending_month = 0;
    $od_months = 0;

    // Check whether maturity date has passed
    if ($maturity_dt < $to_date_dt) {

        $end_date = $maturity_dt;

        // Calculate OD days
        $od_diff_days = $maturity_dt->diff($to_date_dt)->days;

        // ---------------- MONTHLY LOGIC ----------------
        if ($due_method == 'Monthly' || $scheme_due_method == '1') {

            $months = (($end_date->format('Y') - $start_date->format('Y')) * 12)
                + ($end_date->format('m') - $start_date->format('m')) + 1;

            // Exclude maturity month when to_date is in the same month
            if ($to_date_dt->format('Y-m') == $maturity_dt->format('Y-m')) {
                $months -= 1;
            }

            $pending_month = max(0, $months);

            // Monthly OD
            $days_in_maturity_month = (int)$maturity_dt->format('t');

            $od_months = round(
                $od_diff_days / $days_in_maturity_month,
                2
            );
        }

        // ---------------- WEEKLY LOGIC ----------------
        else if (
            $due_method != 'Monthly' &&
            $scheme_due_method != '1' &&
            $scheme_due_method != '3'
        ) {

            $diff_days = ($start_date <= $end_date)
                ? $start_date->diff($end_date)->days
                : 0;

            $months = ceil($diff_days / 7) + 1;

            $pending_month = $months;

            // Weekly OD
            $od_months = round($od_diff_days / 7, 2);
        }

        // ---------------- DAILY LOGIC ----------------
        else {

            $diff_days = ($start_date <= $end_date)
                ? $start_date->diff($end_date)->days
                : 0;

            $months = $diff_days + 1;

            $pending_month = $months;

            // Daily OD
            $od_months = $od_diff_days;
        }
    } else {

        $end_date = $to_date_dt;

        // ---------------- MONTHLY LOGIC ----------------
        if ($due_method == 'Monthly' || $scheme_due_method == '1') {

            $months = (($end_date->format('Y') - $start_date->format('Y')) * 12)
                + ($end_date->format('m') - $start_date->format('m')) + 1;

            $pending_month = max(0, $months - 1);
        }

        // ---------------- WEEKLY LOGIC ----------------
        else if (
            $due_method != 'Monthly' &&
            $scheme_due_method != '1' &&
            $scheme_due_method != '3'
        ) {

            if ($end_date < $start_date) {
                $diff_days = 0;
                $count = 0;
            } else {
                $diff_days = $start_date->diff($end_date)->days;
                $count = floor($diff_days / 7) + 1;
            }

            $months = $count;

            $pending_month = max(0, $count - 1);
        }

        // ---------------- DAILY LOGIC ----------------
        else {

            $diff_days = ($start_date <= $end_date)
                ? $start_date->diff($end_date)->days
                : 0;

            $months = $diff_days + 1;

            $pending_month = max(0, $months - 1);
        }
    }

    // ---------------- AMOUNT CALCULATION ----------------

    $due_amt = (float)$row['due_amnt'];
    $due_amt_track = (float)$row['due_amt_track'];

    $payable_amount = max(
        0,
        ($months * $due_amt) - $due_amt_track
    );

    $pending_amount = max(
        0,
        ($pending_month * $due_amt) - $due_amt_track
    );

    $paid_due = $due_amt > 0
        ? ($due_amt_track / $due_amt)
        : 0;

    $balance_due = (float)$row['due_period'] - $paid_due;

    // ---------------- STATUS DETERMINATION ----------------

    $is_monthly = (
        $due_method == 'Monthly' ||
        $scheme_due_method == '1'
    );

    $maturity_ym = $maturity_dt->format('Y-m');
    $maturity_time = $maturity_dt->getTimestamp();

    if (
        $payable_amount == 0 &&
        $pending_amount == 0 &&
        $balance_amt == 0
    ) {

        $status = 'Due Nil';
    } else if (
        $payable_amount <= $due_amt &&
        $pending_amount == 0 &&
        (
            ($is_monthly && $maturity_ym >= $to_date_ym) ||
            (!$is_monthly && $maturity_time >= $to_date_time)
        ) &&
        $balance_amt != 0
    ) {

        $status = 'Current';
    } else if (
        $pending_amount > 0 &&
        (
            ($is_monthly && $maturity_ym >= $to_date_ym) ||
            (!$is_monthly && $maturity_time >= $to_date_time)
        )
    ) {

        $status = 'Pending';
    } else if (
        $balance_amt > 0 &&
        (
            ($is_monthly && $maturity_ym < $to_date_ym) ||
            (!$is_monthly && $maturity_time < $to_date_time)
        )
    ) {

        $status = 'OD';
    } else {

        $status = 'No Result';
    }

    $sub_array[] = $sno;
    $sub_array[] = $row['linename'];
    $sub_array[] = $row['loan_id'];
    $sub_array[] = date('d-m-Y', strtotime($row['issue_date']));
    $sub_array[] = date('d-m-Y', strtotime($row['maturity_date']));
    $sub_array[] = $row['cus_id'];
    $sub_array[] = $row['aadhar_num'];
    $sub_array[] = $row['cus_name'];
    $sub_array[] = $row['areaname'];
    $sub_array[] = $row['branch_name'];
    $sub_array[] = $row['mobile1'];
    $sub_array[] = $row['loan_category'];
    $sub_array[] = $row['agent_name'];
    $sub_array[] = moneyFormatIndia($row['loan_amnt']);
    $sub_array[] = moneyFormatIndia($row['due_amnt']);
    $sub_array[] = $row['due_period'];
    $sub_array[] = moneyFormatIndia($row['total_amnt']);
    $sub_array[] = moneyFormatIndia($balance_amt);
    $sub_array[] = moneyFormatIndia($response['principal_paid']);
    $sub_array[] = moneyFormatIndia($response['interest_paid']);
    $sub_array[] = $bal_due;
    $sub_array[] = 'Present';
    $sub_array[] = $status;
    $data[] = $sub_array;
    $sno++;
}

$output = [
    'draw' => intval($_POST['draw']),
    'recordsFiltered' => $number_filter_row,
    'data' => $data,
];

echo json_encode($output);

function moneyFormatIndia($num)
{
    $explrestunits = "";
    if (strlen($num) > 3) {
        $lastthree = substr($num, strlen($num) - 3);
        $restunits = substr($num, 0, strlen($num) - 3);
        $restunits = (strlen($restunits) % 2 == 1) ? "0" . $restunits : $restunits;
        $expunit = str_split($restunits, 2);
        for ($i = 0; $i < sizeof($expunit); $i++) {
            if ($i == 0) {
                $explrestunits .= (int)$expunit[$i] . ",";
            } else {
                $explrestunits .= $expunit[$i] . ",";
            }
        }
        $thecash = $explrestunits . $lastthree;
    } else {
        $thecash = $num;
    }
    return $thecash;
}

function calculatePrincipalAndInterest($principal, $interest, $paidAmount)
{
    $principal_paid = 0;
    $interest_paid = 0;

    while ($paidAmount > 0) {
        if ($paidAmount >= $principal) {
            $principal_paid += $principal;
            $paidAmount -= $principal;
        } else {
            $principal_paid += $paidAmount;
            break;
        }

        if ($paidAmount >= $interest) {
            $interest_paid += $interest;
            $paidAmount -= $interest;
        } else {
            $interest_paid += $paidAmount;
            break;
        }
    }

    return [
        'principal_paid' => (int)$principal_paid,
        'interest_paid' => (int)$interest_paid,
    ];
}
