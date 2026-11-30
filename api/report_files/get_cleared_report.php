<?php
include '../../ajaxconfig.php';
require_once '../../include/views/money_format_india.php';

$from_date = date('Y-m-d', strtotime($_POST['from_date']));
$to_date = date('Y-m-d', strtotime($_POST['to_date'] . ' +1 day'));
$stmt_type = $_POST['stmt_type'] ?? '1';
$bank_name = $_POST['bank_name'] ?? '';

$column = array(
    'bs.id',
    'bc.bank_name',
    'bs.trans_date',
    'bs.narration',
    'bs.trans_id',
    'bs.credit',
    'bs.debit',
    'bs.balance',
    'bs.clr_status',
    'a.cleared_date',
    'a.cleared_user',
    'a.cleared_screens',
    'lc.loan_category'
);

$condition = ($stmt_type == '1') ? " AND a.cleared_date >= :from_date AND a.cleared_date < :to_date AND bs.clr_status = '1' " : " AND bs.trans_date >= :from_date AND bs.trans_date < :to_date ";

if ($bank_name != '' && $bank_name != 'all') {
    $condition .= " AND bc.id = '$bank_name' ";
}

$based_query = "FROM 
    bank_clearance bs

    LEFT JOIN bank_creation bc ON bs.bank_id = bc.id

    LEFT JOIN (
        SELECT 
            cbsh.bank_stmt_id,

            GROUP_CONCAT(
                DISTINCT DATE(cbsh.created_date)
                ORDER BY DATE(cbsh.created_date)
                SEPARATOR ', '
            ) AS cleared_date,

            GROUP_CONCAT(
                DISTINCT u.name
                ORDER BY u.name
                SEPARATOR ', '
            ) AS cleared_user,

            GROUP_CONCAT(
                DISTINCT cbsh.screens
                ORDER BY cbsh.screens
                SEPARATOR ', '
            ) AS cleared_screens

        FROM cleared_bank_stmt_history cbsh
        JOIN users u ON cbsh.insert_login_id = u.id
        GROUP BY cbsh.bank_stmt_id

    ) a ON bs.id = a.bank_stmt_id

    LEFT JOIN (
        SELECT 
            x.trans_id,

            GROUP_CONCAT(
                DISTINCT x.cat
                ORDER BY x.cat
                SEPARATOR ', '
            ) AS loan_category

        FROM (

            /* COLLECTION */
            SELECT c.trans_id, lc.loan_category AS cat
            FROM collection c
            JOIN loan_category_creation lcc ON c.loan_category = lcc.id
            JOIN loan_category lc ON lcc.loan_category = lc.id

            UNION ALL

            /* OTHER TRANSACTIONS - CREDIT AND DEBIT */
            SELECT
                ot.trans_id,

                CASE
                    WHEN ot.trans_cat = '4'
                        THEN bc_ot.bank_name

                    ELSE otn.name
                END AS cat

            FROM other_transaction ot
            LEFT JOIN other_trans_name otn ON ot.name = otn.id
            LEFT JOIN bank_creation bc_ot ON ot.bank_id = bc_ot.id

            WHERE
                ot.coll_mode = '2'
                AND ot.type IN ('1', '2')
                AND (
                    ot.trans_cat IN ('2', '3', '5')

                    OR (
                        ot.trans_cat = '4'
                        AND (
                            ot.type = '2'
                            OR (
                                ot.type = '1'
                                AND ot.trans_cat = '4'
                            )
                        )
                    )

                    OR (
                        ot.trans_cat = '8'
                        AND ot.type = '1'
                    )
                )

            UNION ALL

            /* LOAN ISSUE */
            SELECT li.transaction_id AS trans_id, lc.loan_category AS cat
            FROM loan_issue li
            JOIN loan_entry_loan_calculation lelc ON li.cus_profile_id = lelc.cus_profile_id
            JOIN loan_category_creation lcc ON lelc.loan_category = lcc.id
            JOIN loan_category lc ON lcc.loan_category = lc.id

            UNION ALL

            /* EXPENSES */
            SELECT
                exp.trans_id,
                CASE
                    WHEN exp.expenses_category = '1' THEN 'Pooja'
                    WHEN exp.expenses_category = '2' THEN 'Vehicle'
                    WHEN exp.expenses_category = '3' THEN 'Fuel'
                    WHEN exp.expenses_category = '4' THEN 'Stationary'
                    WHEN exp.expenses_category = '5' THEN 'Press'
                    WHEN exp.expenses_category = '6' THEN 'Food'
                    WHEN exp.expenses_category = '7' THEN 'Rent'
                    WHEN exp.expenses_category = '8' THEN 'EB'
                    WHEN exp.expenses_category = '9' THEN 'Mobile bill'
                    WHEN exp.expenses_category = '10' THEN 'Office Maintenance'
                    WHEN exp.expenses_category = '11' THEN 'Salary'
                    WHEN exp.expenses_category = '12' THEN 'Tax & Auditor'
                    WHEN exp.expenses_category = '13' THEN 'Add Waiver'
                    WHEN exp.expenses_category = '14' THEN 'Agent Incentive'
                    WHEN exp.expenses_category = '15' THEN 'Common'
                    WHEN exp.expenses_category = '16' THEN 'Other'
                    ELSE 'Unknown'
                END AS cat
            FROM expenses exp

        ) x

        GROUP BY x.trans_id

    ) lc ON bs.trans_id = lc.trans_id

WHERE 1=1 $condition ";


$search = '';
$params = [];
// Add date params first
$params = [
    ':from_date' => $from_date,
    ':to_date' => $to_date
];

if (!empty($_POST['search'])) {
    $search = "%" . $_POST['search'] . "%";

    $based_query .= " AND (
        bc.bank_name LIKE :search OR
        bs.trans_date LIKE :search OR
        bs.narration LIKE :search OR
        bs.trans_id LIKE :search OR
        bs.credit LIKE :search OR
        bs.debit LIKE :search OR
        a.cleared_user LIKE :search OR
        lc.loan_category LIKE :search OR
        a.cleared_screens LIKE :search
    )";

    // push same search multiple times
    $params[':search'] = $search;
}

$orderby_query = "";

// 1. Special case: ALL banks
if (isset($_POST['bank_name']) && $_POST['bank_name'] == 'all') {
    $orderby_query = " ORDER BY bc.bank_name ASC, bs.trans_date ASC ";
}

// 2. DataTables sorting
else if (isset($_POST['order'])) {
    $col_index = $_POST['order'][0]['column'];
    $dir = $_POST['order'][0]['dir'];

    // whitelist direction
    $dir = ($dir === 'asc') ? 'ASC' : 'DESC';

    if (isset($column[$col_index])) {
        $orderby_query = " ORDER BY " . $column[$col_index] . " " . $dir;
    }
}

// 3. Default sorting
else {
    $orderby_query = " ORDER BY bs.trans_date ASC ";
}

$limit_query = "";
if ($_POST['length'] != -1) {
    $limit_query = " LIMIT " . $_POST['start'] . ", " . $_POST['length'];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) $based_query");
$countStmt->execute($params);
$recordsFiltered = (int) $countStmt->fetchColumn();

$data_query = "SELECT 
    bc.bank_name,
    bs.trans_date,
    bs.narration,
    bs.trans_id,
    bs.credit,
    bs.debit,
    bs.balance,
    bs.clr_status, 
    a.cleared_date, 
    a.cleared_user, 
    a.cleared_screens,
    lc.loan_category
    $based_query
    $orderby_query
    $limit_query";
$statement = $pdo->prepare($data_query);
$statement->execute($params);
$result = $statement->fetchAll();

$data = array();
$sno = 1;
foreach ($result as $row) {
    $clearedDate = '';

    if (!empty($row['cleared_date'])) {
        $dates = explode(',', $row['cleared_date']);

        $formattedDates = array_map(function ($date) {
            return date('d-m-Y', strtotime($date));
        }, $dates);

        $clearedDate = implode(', ', $formattedDates);
    }

    $status = ($row['clr_status'] == '1')
        ? 'Cleared'
        : (($clearedDate == '') ? 'UnCleared' : 'Partial Cleared');

    $sub_array   = array();
    $sub_array[] = $sno++;
    $sub_array[] = $row['bank_name'];
    $sub_array[] = date('d-m-Y H:i', strtotime($row['trans_date']));
    $sub_array[] = $row['narration'] ?? '';
    $sub_array[] = $row['trans_id'] ?? '';
    $sub_array[] = moneyFormatIndia($row['credit'] ?? '');
    $sub_array[] = moneyFormatIndia($row['debit'] ?? '');
    $sub_array[] = moneyFormatIndia($row['balance'] ?? '');
    $sub_array[] = $status;
    $sub_array[] = $clearedDate;
    $sub_array[] = $row['cleared_user'] ?? '';
    $sub_array[] = $row['cleared_screens'] ?? '';
    $sub_array[] = $row['loan_category'] ?? '';

    $data[]      = $sub_array;
}

$output = array(
    'draw' => intval($_POST['draw']),
    'recordsFiltered' => $recordsFiltered,
    'data' => $data
);

echo json_encode($output);

// Close the database connection
$pdo = null;
