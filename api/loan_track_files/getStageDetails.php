<?php
require '../../ajaxconfig.php';

$cus_profile_id = $_POST['cp_id'] ?? '';
$stage = $_POST['stage'] ?? '';
$detail_arr = [];
$heading_arr = [];

if ($stage == 'li') { // Loan Issue

    $qry = $pdo->prepare("SELECT li.issue_person, li.relationship FROM loan_issue li
        INNER JOIN customer_profile cp ON cp.id = li.cus_profile_id
        WHERE li.cus_profile_id = ? AND cp.payment_mode_status = 1");

    $qry->execute([$cus_profile_id]);
    $row = $qry->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $heading_arr = ['Issued To', 'Relationship'];

        $detail_arr = [
            $row['issue_person'] ?? '',
            $row['relationship'] ?? ''
        ];
    }

} elseif ($stage == 'ali') { // Accounts Loan Issue

    $qry = $pdo->prepare("SELECT li.issue_person, li.relationship FROM loan_issue li
        INNER JOIN customer_profile cp ON cp.id = li.cus_profile_id
        WHERE li.cus_profile_id = ? AND cp.payment_mode_status = 2");

    $qry->execute([$cus_profile_id]);
    $row = $qry->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $heading_arr = ['Issued To', 'Relationship'];

        $detail_arr = [
            $row['issue_person'] ?? '',
            $row['relationship'] ?? ''
        ];
    }
} elseif ($stage == 'noc') { // NOC

    $qry = $pdo->prepare("SELECT nr.date_of_noc, nr.noc_member, nr.noc_relationship
        FROM noc n
        INNER JOIN noc_ref nr ON nr.noc_id = n.id
        WHERE n.cus_profile_id = ?
    ");

    $qry->execute([$cus_profile_id]);
    $row = $qry->fetch(PDO::FETCH_ASSOC);

    if ($row) {

        $heading_arr = [
            'Date of NOC',
            'Member',
            'Relationship'
        ];

        $detail_arr = [
            $row['date_of_noc'] ?? '',
            $row['noc_member'] ?? '',
            $row['noc_relationship'] ?? ''
        ];
    }
}
?>

<table class="table table-bordered">
    <thead>
        <th width="10%">S.No</th>
        <?php
        foreach ($heading_arr as $heading) {
            echo '<th>' . $heading . '</th>';
        }
?>
    </thead>
    <tbody>
        <?php if (!empty(array_filter($detail_arr))) { ?>
            <tr>
                <td><?php echo 1; ?></td>
                <?php foreach ($detail_arr as $item) { ?>
                    <td><?php echo $item; ?></td>
                <?php } ?>
            </tr>
        <?php } ?>
    </tbody>
</table>

<?php
// Close the database pdoion
$pdo = null;
?>