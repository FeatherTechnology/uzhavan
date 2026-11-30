<?php

session_start();

include '../../ajaxconfig.php';
require_once '../../include/views/money_format_india.php';

if (isset($_SESSION["userid"])) {
    $userid = $_SESSION["userid"];
}

$where = "1";

if (isset($_POST['from_date']) && $_POST['from_date'] != '') {
    // Convert the input dates to month and year format
    $from_month = date('m', strtotime($_POST['from_date']));  // Extract month from from_date
    $from_year = date('Y', strtotime($_POST['from_date']));   // Extract year from from_date

    // Prepare WHERE condition to compare month and year
    $where  = "((YEAR(coll.coll_date) ='" . $from_year . "' AND MONTH(coll.coll_date) = '" . $from_month . "')) ";
}

$column = array(
    'cp.id',
    'lnc.linename',
    'bc.branch_name',
    'lelc.loan_id',
    'li.issue_date',
    'cp.aadhar_num',
    'coll.cus_id',
    'coll.cus_name',
    'coll.coll_mode',
    'anc.areaname',
    'lc.loan_category',
    'agc.agent_name',
    'r.role',
    'creator.user_name',
    'coll.coll_date',
    'SUM(coll.due_amt_track)',
    'cp.id',
    'cp.id',
    'SUM(coll.penalty_track)',
    'SUM(coll.coll_charge_track)',
    'SUM(coll.total_paid_track)'
);

$query = "SELECT 
            lnc.linename AS line,
            bc.branch_name,
            lelc.loan_id,
            li.issue_date AS loan_date,
            cp.aadhar_num,
            coll.cus_id,
            coll.cus_name,
            coll.coll_mode,
            anc.areaname,
            lc.loan_category,
            agc.agent_name,
            lelc.principal_amnt,
            lelc.interest_amnt,
            lelc.total_amnt,
            r.role AS created_role, 
            creator.user_name AS created_by,
            coll.coll_date,
            SUM(coll.due_amt_track) AS due_amt_track,
            SUM(coll.penalty_track) AS penalty_track,
            SUM(coll.coll_charge_track) AS coll_charge_track,
            SUM(coll.total_paid_track) AS total_paid_track

        FROM collection coll
        JOIN customer_profile cp ON coll.cus_profile_id = cp.id
        JOIN loan_issue li ON coll.cus_profile_id = li.cus_profile_id
        JOIN line_name_creation lnc ON cp.line = lnc.id
        JOIN area_name_creation anc ON cp.area = anc.id
        JOIN area_creation ac ON cp.line = ac.line_id
        JOIN branch_creation bc ON ac.branch_id = bc.id
        JOIN loan_entry_loan_calculation lelc ON coll.cus_profile_id = lelc.cus_profile_id
        JOIN customer_status cs ON coll.cus_profile_id = cs.cus_profile_id
        JOIN loan_category_creation lcc ON lelc.loan_category = lcc.id
        JOIN loan_category lc ON lcc.loan_category = lc.id
        LEFT JOIN agent_creation agc ON lelc.agent_id = agc.id
        LEFT JOIN users creator ON coll.insert_login_id = creator.id
        LEFT JOIN role r ON creator.role = r.id

        WHERE cs.status >= 7 AND cs.status NOT IN (13,14)
        AND $where ";

if (isset($_POST['search'])) {
    if ($_POST['search'] != "") {
        $query .= " and (lelc.loan_id LIKE '%" . $_POST['search'] . "%'
                    OR lnc.linename LIKE '%" . $_POST['search'] . "%'
                    OR bc.branch_name LIKE '%" . $_POST['search'] . "%'
                    OR li.issue_date LIKE '%" . $_POST['search'] . "%'
                    OR cp.aadhar_num LIKE '%" . $_POST['search'] . "%'
                    OR coll.cus_id LIKE '%" . $_POST['search'] . "%'
                    OR coll.cus_name LIKE '%" . $_POST['search'] . "%'
                    OR anc.areaname LIKE '%" . $_POST['search'] . "%'
                    OR lc.loan_category LIKE '%" . $_POST['search'] . "%'
                    OR coll.coll_date LIKE '%" . $_POST['search'] . "%') ";
    }
}

$query .= " GROUP BY coll.cus_profile_id ";

if (isset($_POST['order'])) {
    $query .= " ORDER BY " . $column[$_POST['order']['0']['column']] . ' ' . $_POST['order']['0']['dir'];
} else {
    $query .= ' ';
}

$query1 = "";
if ($_POST['length'] != -1) {
    $query1 = " LIMIT " . $_POST['start'] . ", " . $_POST['length'];
}

$statement = $pdo->prepare($query);

$statement->execute();

$number_filter_row = $statement->rowCount();

$statement = $pdo->prepare($query . $query1);

$statement->execute();

$result = $statement->fetchAll();

$data = array();
$sno = 1;
foreach ($result as $row) {
    $sub_array   = array();
    $principal_calc = $row['principal_amnt'] / $row['total_amnt'] ;
    $intrest_calc = $row['interest_amnt'] / $row['total_amnt'] ;

    $sub_array[] = $sno;
    $sub_array[] = $row['line'];
    $sub_array[] = $row['branch_name'];
    $sub_array[] = $row['loan_id'];
    $sub_array[] = date('d-m-Y', strtotime($row['loan_date']));
    $sub_array[] = $row['aadhar_num'];
    $sub_array[] = $row['cus_id'];
    $sub_array[] = $row['cus_name'];
    $sub_array[] = $row['areaname'];
    $sub_array[] = $row['loan_category'];
    $sub_array[] = $row['agent_name'];
    $sub_array[] = isset($row['created_role']) ? $row['created_role'] : '';
    $sub_array[] = isset($row['created_by']) ? $row['created_by'] : '';
    $sub_array[] = date('d-m-Y', strtotime($row['coll_date']));
    $sub_array[] = moneyFormatIndia(intVal($row['due_amt_track']));

    $principle = $row['due_amt_track'] * $principal_calc;
    $intrest = $row['due_amt_track'] * $intrest_calc;
    $sub_array[] = round($principle, 1);
    $sub_array[] = round($intrest, 1);

    $sub_array[] = moneyFormatIndia(intval($row['penalty_track']));
    $sub_array[] = moneyFormatIndia(intval($row['coll_charge_track']));
    $sub_array[] = moneyFormatIndia(intval($row['total_paid_track']));
    $data[]      = $sub_array;
    $sno = $sno + 1;
}

$output = array(
    'draw' => intval($_POST['draw']),
    'recordsFiltered' => $number_filter_row,
    'data' => $data
);

echo json_encode($output);

$pdo = null;
