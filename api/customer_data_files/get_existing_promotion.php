<?php
require '../../ajaxconfig.php';
@session_start();
$user_id = $_SESSION['user_id'];

$sub_status = [
    1 => 'Consider',
    2 => 'Reject'
];
$consider_status = [
    1 => 'Bronze',
    2 => 'Silver',
    3 => 'Gold',
    4 => 'Platinum',
    5 => 'Diamond',
];
$follow_up_sts = '';
$follow_up_date = '';
$sno = 1;
// Step 1: Get user's allowed lines
$Qry = $pdo->query("SELECT line,promotion_activity_action_access FROM users WHERE id = '" . $user_id . "'");
$run = $Qry->fetch();
$user_line = explode(',', $run['line']); // Example: [1,2,6]
$action_access = $run['promotion_activity_action_access'];

// Step 2: Get areas linked to these lines
$line_ids = implode(',', array_map('intval', $user_line));  // sanitize
$Qry = $pdo->query("
    SELECT DISTINCT acan.area_id 
    FROM area_creation_area_name acan
    INNER JOIN area_creation ac ON ac.id = acan.area_creation_id
    WHERE ac.status = 1 AND ac.line_id IN ($line_ids)
");

$user_area = [];
while ($row = $Qry->fetch()) {
    $user_area[] = $row['area_id'];
}

// Step 3: Add condition for filtering customers by area
$whereCondition = "";
if (!empty($user_area)) {
    $area_ids = implode(',', array_map('intval', $user_area));
    $whereCondition .= " AND cp.area IN ($area_ids)";
}
$column = array(
    'cp.id',
    'cp.cus_id',
    'cp.aadhar_num',
    'cp.cus_name',
    'cp.mobile1',
    'anc.areaname',
    'lnc.linename',
    'bc.branch_name',
    'cs.sub_status',
    'cs.closed_consider_sts',
    'cs.closed_date',
    'cp.id',
    'cp.id',
    'pc.status',
    'pc.follow_date',
    'pc.followup_type'
);
$search = '';
if (isset($_POST['search']) && $_POST['search'] != "") {
    $search = " and (cp.cus_id LIKE '%" . $_POST['search'] . "%' or cp.cus_name LIKE '%" . $_POST['search'] . "%' or anc.areaname LIKE '%" . $_POST['search'] . "%'or lnc.linename LIKE '%" . $_POST['search'] . "%' or bc.branch_name LIKE '%" . $_POST['search'] . "%'or cp.mobile1 LIKE '%" . $_POST['search'] . "%'  or pc.status LIKE '%" . $_POST['search'] . "%' ) ";
}

$order = '';
if (isset($_POST['order'])) {
    $order = ' ORDER BY ' . $column[$_POST['order']['0']['column']] . ' ' . $_POST['order']['0']['dir'] . ' ';
}
$branchCondition = '';
$lineCondition = '';

// Branch Filter
if (!empty($_POST['branch'])) {
    $branch = $_POST['branch'];
    if (!is_array($branch)) {
        $branch = explode(',', $branch);
    }
    $branch = array_map('intval', $branch);
    if (!empty($branch)) {
        $branchCondition = " AND ac.branch_id IN (" . implode(',', $branch) . ")";
    }
}

// Line Filter
if (!empty($_POST['line'])) {
    $line = $_POST['line'];
    if (!is_array($line)) {
        $line = explode(',', $line);
    }
    $line = array_map('intval', $line);
    if (!empty($line)) {
        $lineCondition = " AND ac.line_id IN (" . implode(',', $line) . ")";
    }
}
// Step 4: Final query for customers
$qry = "
    SELECT
        cp.id,
        cp.cus_id,
        cp.aadhar_num,
        cp.cus_name,
        anc.areaname,
        lnc.linename,
        bc.branch_name,
        cp.mobile1,
        cs.status AS c_sts,
        cs.sub_status AS c_substs,
        cs.closed_date,
        pc.created_on AS created,
        pc.status AS followup_sts,
        cp.created_on AS cus_created,
        pc.follow_date,
        cs.closed_consider_sts,
        pc.followup_type

    FROM customer_profile cp

    INNER JOIN (
        SELECT cus_id, MAX(id) AS max_id
        FROM customer_profile
        GROUP BY cus_id
    ) latest ON latest.max_id = cp.id

    LEFT JOIN area_name_creation anc
        ON cp.area = anc.id

    LEFT JOIN area_creation_area_name acan
        ON cp.area = acan.area_id

    LEFT JOIN area_creation ac
        ON acan.area_creation_id = ac.id

    LEFT JOIN line_name_creation lnc
        ON ac.line_id = lnc.id

    LEFT JOIN branch_creation bc
        ON ac.branch_id = bc.id

   INNER JOIN customer_status cs
    ON cs.id = (
        SELECT MAX(cs1.id)
        FROM customer_status cs1
        WHERE cs1.cus_id = cp.cus_id
          AND cs1.status >= 9
    )
    AND cs.sub_status = 1

    LEFT JOIN promotion_customer pc
        ON pc.cus_id = cp.cus_id
        AND pc.created_on = (
            SELECT MAX(pc1.created_on)
            FROM promotion_customer pc1
            WHERE pc1.cus_id = cp.cus_id
        )

    WHERE

      -- Exclude cancelled/revoked loans not returned
      NOT EXISTS (
          SELECT 1
          FROM customer_status r
          WHERE r.cus_id = cp.cus_id
            AND r.status IN (5, 6, 13, 14)
            AND r.return_sts = 0
      )

      -- Exclude customers having new/current loans
      AND NOT EXISTS (
          SELECT 1
          FROM customer_status active
          WHERE active.cus_id = cp.cus_id
            AND active.status < 9
            AND NOT (
                active.status IN (5, 6, 13, 14)
                AND active.return_sts = 1
            )
      )

      $whereCondition
      $branchCondition
      $lineCondition
";
if ($_POST['followUpSts']) {
    $follow_up_sts = $_POST['followUpSts'];
    $qry_sts = ($follow_up_sts == 'tofollow') ? "AND pc.status IS NULL " : "AND TRIM(REPLACE(pc.status,' ','')) = '$follow_up_sts' ";

    $qry .= $qry_sts;
}

if ($_POST['dateType']) {
    $date_type = $_POST['dateType']; //1=Closed date, 2=Followup date.
    $qry_date = ($date_type == '1') ? "AND cs.closed_date BETWEEN '" . $_POST['followUpFromDate'] . "' AND '" . $_POST['followUpToDate'] . "' " : "AND pc.follow_date BETWEEN '" . $_POST['followUpFromDate'] . "' AND '" . $_POST['followUpToDate'] . "' ";

    $qry .= $qry_date;
}

if ($_POST['followupType']) {
    $followupType = $_POST['followupType'];
    $qry_sts = "AND pc.followup_type = '$followupType' ";

    $qry .= $qry_sts;
}


$qry .= "$search $order ";
// Count query for filtering (use the same logic but without limit)
$num_qry = $pdo->query($qry);
$number_filter_row = $num_qry->rowCount();

$limit = '';
if ($_POST['length'] != -1) {
    $limit = ' LIMIT ' . $_POST['start'] . ', ' . $_POST['length'];
}

$sql = $pdo->query($qry . $limit);

$data = array();
while ($row = $sql->fetch()) {
    $sub_array = array();
    $sub_array[] = $sno;
    $sub_array[] = $row['cus_id'];
    $sub_array[] = $row['aadhar_num'];
    $sub_array[] = $row['cus_name'];
    $sub_array[] = $row['mobile1'];
    $sub_array[] = $row['areaname'];
    $sub_array[] = $row['linename'];
    $sub_array[] = $row['branch_name'];
    $sub_array[] = $sub_status[$row['c_substs']]; //fetched from closed status table above mentioned    
    $sub_array[] = $consider_status[$row['closed_consider_sts']]; //fetched from closed status table above mentioned    

    //take last closed date of this customer to show when this customer added to promotion list
    $sub_array[] = date('d-m-Y', strtotime($row['closed_date']));

    $sub_array[] = "<div class='dropdown'><button class='btn btn-outline-secondary'><i class='fa'>&#xf107;</i></button><div class='dropdown-content'> <a href='#' class='promo-chart' data-id='" . $row['cus_id'] . "' data-toggle='modal' data-target='#promoChartModal'>Promotion Chart</a><a href='#'class='personal-info' data-toggle='modal' data-target='#personalInfoModal' data-cusid='" . $row['cus_id'] . "'>Personal Info</a><a href='#'class='customer-profile' data-cpid='" . $row['id'] . "' data-cusid='" . $row['cus_id'] . "'>Customer Profile</a><a  href='#' class='loan-history' data-cpid='" . $row['id'] . "' data-cusid='" . $row['cus_id'] . "'>Loan History</a><a  href='#' class='doc-history' data-cpid='" . $row['id'] . "' data-cusid='" . $row['cus_id'] . "'>Document History</a></div></div>";

    $action = "<div class='dropdown'><button class='btn btn-outline-secondary'><i class='fa'>&#xf107;</i></button><div class='dropdown-content'> <a  href='#' class='noc-call' data-toggle='modal' data-target='#addPromotion' data-cpid='" . $row['id'] . "' data-id='" . $row['cus_id'] . "'><span>NOC Call</span></a><a  href='#' class='intrest' data-toggle='modal' data-target='#addPromotion' data-cpid='" . $row['id'] . "' data-id='" . $row['cus_id'] . "'><span>Interested</span></a><a  href='#' class='not-intrest' data-toggle='modal' data-target='#addPromotion' data-cpid='" . $row['id'] . "' data-id='" . $row['cus_id'] . "'><span>Not Interested</span></a><a  href='#' class='un-available' data-toggle='modal' data-target='#addPromotion' data-cpid='" . $row['id'] . "' data-id='" . $row['cus_id'] . "'><span>Unavailable</span></a>";

    if ($action_access == 1) {
        $action .= "<a  href='#' class='add-close' data-toggle='modal' data-target='#addClosedModal' data-cpid='" . $row['id'] . "' data-id='" . $row['cus_id'] . "'><span>Closed Status</span></a>";
    }
    $action .= "</div></div>";
    $sub_array[] = $action;

    $sub_array[] = $row['followup_sts'];
    $sub_array[] = (isset($row['follow_date'])) ? date('d-m-Y', strtotime($row['follow_date'])) : '';
    $followup_type = '';
    if ($row['followup_type'] == '1') {
        $followup_type = 'Field';
    } else if ($row['followup_type'] == '2') {
        $followup_type = 'Telecalling';
    }
    $sub_array[] = $followup_type;
    $data[] = $sub_array;
    $sno++;
}

$output = array(
    'draw' => intval($_POST['draw']),
    'recordsFiltered' => $number_filter_row,
    'data' => $data
);

echo json_encode($output);

// Close the database connection
$pdo = null;

// Function to fetch loan status of a customer
