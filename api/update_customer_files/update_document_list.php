<?php
require '../../ajaxconfig.php';

$status = [
    1 => 'Loan Entry',
    2 => 'Loan Entry',
    3 => 'Loan Approval',
    4 => 'Loan Issued',
    5 => 'Loan Approval',
    6 => 'Loan Approval',
    7 => 'Present',
    8 => 'Closed',
    9 => 'Closed',
    10 => 'NOC',
    11 => 'NOC',
    12 => 'NOC',
    13 => 'Loan Issue',
    14 => 'Loan Issue',
    15 => 'Present',
    16 => 'Present',
    17 => 'Present',
];

//$sub_status = [''=>'',1 => 'Consider', 2 => 'Reject'];
$update_doc_list_arr = array();
$cus_id = $_POST['cus_id'];
$cus_profile_id = isset($_POST['cus_profile_id']) ? $_POST['cus_profile_id'] : null;
$statusMap = isset($_POST['status_map']) ? json_decode($_POST['status_map'], true) : [];

$qry = $pdo->query("SELECT lelc.cus_id,lelc.cus_profile_id, lelc.id, lelc.loan_id, lc.loan_category, lelc.loan_date,lelc.loan_amount,cs.closed_date,cs.status as c_sts,cs.sub_status FROM loan_entry_loan_calculation lelc 
LEFT JOIN loan_category_creation lcc ON lelc.loan_category = lcc.id 
LEFT JOIN loan_category lc ON lcc.loan_category = lc.id 
LEFT JOIN customer_status cs ON lelc.id = cs.loan_calculation_id 
WHERE cs.cus_id = '$cus_id' AND cs.status >= 7 AND cs.status NOT IN (13, 14) ORDER BY lelc.id DESC");

if ($qry->rowCount() > 0) {
    $i = 1;
    while ($updateDocInfo = $qry->fetch(PDO::FETCH_ASSOC)) {
        $loanDate = new DateTime($updateDocInfo['loan_date']);
        $updateDocInfo['loan_date'] = $loanDate->format('d-m-Y');
        $updateDocInfo['loan_amount'] = moneyFormatIndia($updateDocInfo['loan_amount']);

        if (!empty($updateDocInfo['closed_date']) && $updateDocInfo['closed_date'] != '0000-00-00') {
            $closedDate = new DateTime($updateDocInfo['closed_date']);
            $updateDocInfo['closed_date'] = $closedDate->format('d-m-Y');
        }

        $originalStatus = $updateDocInfo['c_sts']; // Convert numeric status to its string representation for display 
        $updateDocInfo['c_sts'] = isset($status[$originalStatus]) ? $status[$originalStatus] : '';

        // $updateDocInfo['c_sts'] = $status[$updateDocInfo['c_sts']];
        $loanCustomerStatus = loanCustomerStatus($pdo, $updateDocInfo['cus_profile_id'], $statusMap);
        $updateDocInfo['sub_status']  = $loanCustomerStatus;

        $updateDocInfo['action'] = '<div class="dropdown">
        <button type="button" class="btn btn-outline-secondary"><i class="fa">&#xf107;</i></button>
        <div class="dropdown-content">';

        if ($originalStatus < 8) {
            $updateDocInfo['action'] .= "<a href='#' class='doc-update' value='" . $updateDocInfo['cus_profile_id'] . "' data-id='" . $updateDocInfo['cus_id'] . "' title='update details'>Update</a>";
        }
        $updateDocInfo['action'] .= "<a href='#' class='doc-print' value='" . $updateDocInfo['cus_profile_id'] . "' title='print'>Print</a>";
        $updateDocInfo['action'] .= "</div></div>";

        $update_doc_list_arr[] = $updateDocInfo; // Append to the array
        $i++; // move to next element for next profile
    }
}
$pdo = null; //Close Connection.
echo json_encode($update_doc_list_arr);

function loanCustomerStatus($pdo, $cus_profile_id, $statusMap)
{
    $qry1 = $pdo->query("SELECT lelc.loan_date, cs.status as cs_status, cs.sub_status as sub_sts
    FROM loan_entry_loan_calculation lelc
    JOIN customer_status cs ON lelc.id = cs.loan_calculation_id
    WHERE lelc.cus_profile_id = '$cus_profile_id' ORDER BY lelc.id DESC");

    if ($qry1->rowCount() > 0) {
        $row1 = $qry1->fetch(PDO::FETCH_ASSOC);
        $cs_status = $row1['cs_status'];
        $sub_sts = $row1['sub_sts'];
        $loan_date = $row1['loan_date'];
        $flags   = $statusMap[$cus_profile_id] ?? null;
        $pending = $flags['pending'] ?? null;
        $od      = $flags['od'] ?? null;
        $dueNil  = $flags['due_nil'] ?? null;
        $bal     = $flags['bal'] ?? null;

        $status = '';
        if ($cs_status == '1' || $cs_status == '2') {
            $status = 'Loan Entry';
        } elseif ($cs_status == '3') {
            $status = 'In Approval';
        } elseif ($cs_status == '4') {
            $status = 'In Loan Issue';
        } elseif ($cs_status == '5') {
            $status = 'Cancel';
        } elseif ($cs_status == '6') {
            $status = 'Revoke';
        } elseif ($cs_status == '7') {
            if (date('Y-m-d', strtotime($loan_date)) > date('Y-m-d') && $bal !== null && $bal != 0) {
                $status = 'Current';
            } elseif ($pending === true && $od === false) {
                $status = 'Pending';
            } elseif ($od === true && $dueNil === false) {
                $status = 'OD';
            } elseif ($dueNil === true) {
                $status = 'Due Nil';
            } elseif ($pending === false) {
                $status = 'Current';
            }
        } elseif ($cs_status == '8') {
            $status = 'In Closed';
        } elseif ($cs_status == '9') {
            if ($sub_sts == '1') {
                $status = 'Consider';
            } elseif ($sub_sts == '2') {
                $status = 'Waiting List';
            } elseif ($sub_sts == '3') {
                $status = 'Block List';
            }
        } elseif ($cs_status == '10') {
            $status = 'Pending';
        } elseif ($cs_status == '11') {
            $status = 'Completed';
        } elseif ($cs_status == '12') {
            $status = 'Completed';
        } elseif ($cs_status == '13') {
            $status = 'Cancel';
        } elseif ($cs_status == '14') {
            $status = 'Revoke';
        } elseif ($cs_status == '15') {
            $status = 'Error';
        } elseif ($cs_status == '16') {
            $status = 'Legal';
        } elseif ($cs_status == '17') {
            $status = 'NIP';
        }

        return $status;
    }

    return ''; // Default return value if no conditions match
}

function moneyFormatIndia($num1)
{
    if ($num1 < 0) {
        $num = str_replace("-", "", $num1);
    } else {
        $num = $num1;
    }
    $explrestunits = "";
    if (strlen($num) > 3) {
        $lastthree = substr($num, strlen($num) - 3, strlen($num));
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

    if ($num1 < 0 && $num1 != '') {
        $thecash = "-" . $thecash;
    }

    return $thecash;
}
