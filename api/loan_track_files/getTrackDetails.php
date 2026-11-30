<?php

require '../../ajaxconfig.php';

$obj = new getTrackTableDetails();

if (!isset($_POST['stage'])) {
    //this is to prevent auto loading track details
    //if stage is set in post, then the class is called from getStageDetails.php , so it should not call and return table of Track details
    $obj->getBaseDetails($pdo);
}

class getTrackTableDetails
{
    public function getBaseDetails($pdo)
    {

        $cus_profile_id = $_POST['cp_id'] ?? '';
        $i = 0;
        $data = array();

        $qry = $pdo->query("SELECT status, update_login_id, updated_on FROM customer_status WHERE cus_profile_id = '$cus_profile_id'");
        $row = $qry->fetch();
        $status = $row['status'] ?? '';
        $update_login_id = $row['update_login_id'] ?? '';
        $updated_date = $row['updated_on'] ?? '';

        if ($status != '') {

            // Loan Entry
            $qry = $pdo->prepare("SELECT cp.area, cp.created_on AS cp_created_on, cp.insert_login_id AS cp_insert_login_id, lelc.created_on AS lelc_created_on,
            lelc.insert_login_id AS lelc_insert_login_id
            FROM customer_profile cp
            LEFT JOIN loan_entry_loan_calculation lelc ON lelc.cus_profile_id = cp.id
            WHERE cp.id = ?");

            $qry->execute([$cus_profile_id]);

            if ($qry->rowCount() > 0) {

                $row = $qry->fetch(PDO::FETCH_ASSOC);

                // Default: Customer Profile
                $created_on = $row['cp_created_on'];
                $insert_login_id = $row['cp_insert_login_id'];

                // Loan Calculation takes priority if date is greater or equal
                if (
                    !empty($row['lelc_created_on']) &&
                    (
                        empty($row['cp_created_on']) ||
                        strtotime($row['lelc_created_on']) >= strtotime($row['cp_created_on'])
                    )
                ) {
                    $created_on = $row['lelc_created_on'];
                    $insert_login_id = $row['lelc_insert_login_id'];
                }

                $branch = $this->getBranchName($pdo, $row['area']);

                $data[] = $this->getTrackDetails(
                    $pdo,
                    'Loan Entry',
                    $created_on,
                    $insert_login_id,
                    $branch
                );
            }

            // Approval
            $qry = $pdo->prepare("SELECT approved_date, approved_login_id FROM customer_status
            WHERE cus_profile_id = ? AND status >= 4 AND status NOT IN (5, 6, 13, 14)");

            $qry->execute([$cus_profile_id]);
            $row = $qry->fetch(PDO::FETCH_ASSOC);

            if ($row && !empty($row['approved_date'])) {
                $data[] = $this->getTrackDetails(
                    $pdo,
                    'Approval',
                    $row['approved_date'],
                    $row['approved_login_id'],
                    $branch
                );
            }

            // Approval Cancel / Revoke
            if ($status == 5) {
                $data[] = $this->getTrackDetails($pdo, 'Approval - Cancel', $updated_date, $update_login_id, $branch);
            } elseif ($status == 6) {
                $data[] = $this->getTrackDetails($pdo, 'Approval - Revoke', $updated_date, $update_login_id, $branch);
            }

            // Loan Issue
            $qry = $pdo->prepare("SELECT li.insert_login_id, li.issue_date, cp.payment_mode_status
            FROM loan_issue li
            LEFT JOIN customer_profile cp ON cp.id = li.cus_profile_id
            WHERE li.cus_profile_id = ? AND cp.payment_mode_status = 1");

            $qry->execute([$cus_profile_id]);

            if ($qry->rowCount() > 0) {
                $row = $qry->fetch(PDO::FETCH_ASSOC);

                $data[] = $this->getTrackDetails(
                    $pdo,
                    'Loan Issue',
                    $row['issue_date'],
                    $row['insert_login_id'],
                    $branch
                );
            }

            // Accounts Loan Issue
            $qry = $pdo->prepare("SELECT li.insert_login_id, li.created_on, cp.payment_mode_status
            FROM loan_issue li
            LEFT JOIN customer_profile cp ON cp.id = li.cus_profile_id
            WHERE li.cus_profile_id = ? AND cp.payment_mode_status = 2");

            $qry->execute([$cus_profile_id]);

            if ($qry->rowCount() > 0) {
                $row = $qry->fetch(PDO::FETCH_ASSOC);

                $data[] = $this->getTrackDetails(
                    $pdo,
                    'Accounts Loan Issue',
                    $row['created_on'],
                    $row['insert_login_id'],
                    $branch
                );
            }

            // Loan Issue Cancel / Revoke
            if ($status == 13) {
                $data[] = $this->getTrackDetails($pdo, 'Loan Issue - Cancel', $updated_date, $update_login_id, $branch);
            } elseif ($status == 14) {
                $data[] = $this->getTrackDetails($pdo, 'Loan Issue - Revoke', $updated_date, $update_login_id, $branch);
            }

            // Closed
            $qry = $pdo->prepare("SELECT closed_login_id, closed_date FROM customer_status 
            WHERE cus_profile_id = ? AND status >= 10 AND status NOT IN (13, 14)");

            $qry->execute([$cus_profile_id]);
            $row = $qry->fetch(PDO::FETCH_ASSOC);

            if ($row && !empty($row['closed_date'])) {
                $data[] = $this->getTrackDetails(
                    $pdo,
                    'Closed',
                    $row['closed_date'],
                    $row['closed_login_id'],
                    $branch
                );
            }

            // NOC
            $qry = $pdo->query("SELECT insert_login_id, created_on FROM noc WHERE cus_profile_id = $cus_profile_id");
            if ($qry->rowCount() > 0) {
                $row = $qry->fetch();
                $data[] = $this->getTrackDetails($pdo, 'NOC', $row['created_on'], $row['insert_login_id'], $branch, );
            }

        }
        ?>

    <table class="table table-bordered">
        <thead>
            <th width="10%">S.No</th>
            <th>Loan Stage</th>
            <th>Date</th>
            <th>User Type</th>
            <th>User Name</th>
            <th>Branch</th>
            <th>Details</th>
        </thead>
        <tbody>
            <?php
                    foreach ($data as $item) {
                        ?>
                <tr>
                    <td><?php echo $i + 1; ?></td>
                    <td><?php echo $item['stage']; ?></td>
                    <td><?php echo $item['date']; ?></td>
                    <td><?php echo $item['usertype']; ?></td>
                    <td><?php echo $item['name']; ?></td>
                    <td><?php echo $item['branch']; ?></td>
                    <td><?php echo $item['action']; ?></td>
                </tr>
            <?php
                            $i++;
                    }
        ?>
        </tbody>
    </table>

<?php
    }

    public function getTrackDetails($pdo, $stage, $date, $user_id, $branch)
    {
        $cus_profile_id = $_POST['cp_id'] ?? '';

        // Get user name and role name
        $qry = $pdo->prepare("SELECT u.name, r.role AS usertype
        FROM users u
        LEFT JOIN role r ON r.id = u.role
        WHERE u.id = ?");

        $qry->execute([$user_id]);
        $row = $qry->fetch(PDO::FETCH_ASSOC);

        // Handle invalid or missing user ID
        $username = '';
        $usertype = '';

        if ($row) {
            $username = $row['name'] ?? '';
            $usertype = $row['usertype'] ?? '';
        }

        // Format date safely
        $formatted_date = '';

        if (!empty($date) && strtotime($date) !== false) {
            $formatted_date = date('d-m-Y', strtotime($date));
        }

        $response = array(
            'stage' => $stage,
            'date' => $formatted_date,
            'usertype' => $usertype,
            'name' => $username,
            'branch' => $branch,
            'action' => ''
        );

        // Loan Issue details button
        if ($stage == 'Loan Issue') {
            $response['action'] = "
                <input type='button'
                class='btn btn-primary stage-detail'
                value='View'
                data-toggle='modal'
                data-target='#stageDetails'
                data-cus_profile_id='$cus_profile_id'
                data-stage='li'>
            ";
        }

        // Accounts Loan Issue details button
        if ($stage == 'Accounts Loan Issue') {
            $response['action'] = "
                <input type='button'
                class='btn btn-primary stage-detail'
                value='View'
                data-toggle='modal'
                data-target='#stageDetails'
                data-cus_profile_id='$cus_profile_id'
                data-stage='ali'>
            ";
        }

        // NOC details button
        if ($stage == 'NOC') {
            $response['action'] = "
                <input type='button'
                class='btn btn-primary stage-detail'
                value='View'
                data-toggle='modal'
                data-target='#stageDetails'
                data-cus_profile_id='$cus_profile_id'
                data-stage='noc'>
            ";
        }

        return $response;
    }


    public function getBranchName($pdo, $area)
    {
        $qry = $pdo->prepare("SELECT bc.branch_name FROM customer_profile cp
        JOIN area_creation ac ON cp.line = ac.line_id
        LEFT JOIN branch_creation bc ON ac.branch_id = bc.id
        WHERE cp.area = ?");

        $qry->execute([$area]);
        $branch_name = $qry->fetchColumn();
        return $branch_name ?: '';
    }
}
?>