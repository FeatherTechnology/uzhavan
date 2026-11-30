<?php
include '../../ajaxconfig.php';

$to_date = $_POST['toDate'];
$type = $_POST['type'] ?? '';

$branchNames = $_POST['branch_name'] ?? [];
$lineNames = $_POST['line_name'] ?? [];

// Build conditions based on report type
$joinTable = '';

if ($type == 1) {
    // Branch-based report
    if (empty($branchNames)) {
        echo json_encode(["data" => []]);
        exit;
    }

    $branchIds = array_map('intval', $branchNames);
    $branch_str = implode(',', $branchIds);

    $condition = "ac.branch_id IN ($branch_str)";

    $joinTable = "
        JOIN area_creation_area_name acan ON cp.area = acan.area_id
        JOIN area_creation ac ON ac.id = acan.area_creation_id
        JOIN line_name_creation lnc ON lnc.id = ac.line_id
    ";
} elseif ($type == 2) {
    // Line-based report
    if (empty($lineNames)) {
        echo json_encode(["data" => []]);
        exit;
    }

    $lineIds = array_map('intval', $lineNames);
    $line_str = implode(',', $lineIds);

    $condition = "lnc.id IN ($line_str)";

    $joinTable = "
        JOIN area_creation_area_name acan ON cp.area = acan.area_id
        JOIN area_creation ac ON ac.id = acan.area_creation_id
        JOIN line_name_creation lnc ON lnc.id = ac.line_id
    ";
} else {
    echo json_encode(["data" => []]);
    exit;
}

?>

<table id="ledger_view_dailyreport_table" class="table custom-table">
    <thead>
        <tr>
            <th>S.No</th>
            <th>Cus ID</th>
            <th>Aadhar Number</th>
            <th>Loan ID</th>
            <th>Loan Date</th>
            <th>Maturity Date</th>
            <th>Balance Amount</th>
            <th>Sub Status</th>

            <?php
            $todate = new DateTime($to_date);
            $start = new DateTime($todate->format('Y-m-01'));
            $end = new DateTime($todate->format('Y-m-d'));

            $total_dates = 0;

            for ($date = clone $start; $date <= $end; $date->modify('+1 day')) {
                $total_dates++;
            ?>
                <th><?php echo $date->format('d'); ?></th>
            <?php
            }
            ?>

            <th>Paid Amount</th>
        </tr>
    </thead>

    <tbody>
        <?php

        $query = "SELECT
    cp.id,
    cp.cus_id,
    cp.aadhar_num,
    lelc.loan_id,
    lelc.loan_date AS issue_date,
    lelc.maturity_date,
    c.coll_sub_status,

    COALESCE(lelc.total_amnt, 0) -
    COALESCE((
        SELECT SUM(c2.due_amt_track)
        FROM collection c2
        WHERE c2.cus_profile_id = cp.id
          AND DATE(c2.coll_date) < :balance_date
    ), 0) AS bal_amt

FROM customer_profile cp

JOIN (
    /* First condition from Due List Report */
    SELECT cp1.id AS cus_profile_id
    FROM customer_profile cp1

    LEFT JOIN customer_status cs1
        ON cp1.id = cs1.cus_profile_id

    LEFT JOIN (
        SELECT
            cus_profile_id,
            MAX(coll_date) AS last_collection_date
        FROM collection
        GROUP BY cus_profile_id
    ) coll1
        ON cp1.id = coll1.cus_profile_id

    JOIN loan_issue li1
        ON cp1.id = li1.cus_profile_id
       AND DATE(li1.issue_date) < DATE(:first_issue_date)
       AND li1.balance_amount = '0'

    WHERE cs1.status = 7
      AND (
          cs1.coll_status != 'Due Nil'
          OR (
              cs1.coll_status = 'Due Nil'
              AND coll1.last_collection_date > :last_collection_date
          )
      )

    UNION

    /* Second condition from Due List Report */
    SELECT li2.cus_profile_id
    FROM loan_issue li2

    JOIN customer_status cs2
        ON li2.cus_profile_id = cs2.cus_profile_id

    LEFT JOIN (
        SELECT
            cus_profile_id,
            MAX(coll_date) AS max_coll_date
        FROM collection
        WHERE coll_date <= :latest_collection_date
        GROUP BY cus_profile_id
    ) latest_collection
        ON li2.cus_profile_id = latest_collection.cus_profile_id

    LEFT JOIN collection c2
        ON latest_collection.cus_profile_id = c2.cus_profile_id
       AND latest_collection.max_coll_date = c2.coll_date

    WHERE DATE(cs2.in_closed_date) >= DATE(:closed_date)
      AND DATE(li2.issue_date) <= DATE(:second_issue_date)
      AND (
          c2.cus_profile_id IS NULL
          OR (c2.bal_amt - c2.due_amt_track) > 0
      )
      AND li2.balance_amount = '0'

) eligible
    ON eligible.cus_profile_id = cp.id

JOIN loan_entry_loan_calculation lelc
    ON lelc.cus_profile_id = cp.id

LEFT JOIN (
    SELECT
        c1.cus_profile_id,
        c1.coll_sub_status
    FROM collection c1

    JOIN (
        SELECT
            cus_profile_id,
            MAX(id) AS max_coll_id
        FROM collection
        WHERE DATE(coll_date) < :status_date
        GROUP BY cus_profile_id
    ) latest_status
        ON c1.cus_profile_id = latest_status.cus_profile_id
       AND c1.id = latest_status.max_coll_id

) c
    ON cp.id = c.cus_profile_id

$joinTable

WHERE lelc.profit_type = 1
  AND lelc.scheme_due_method = 3
  AND $condition

GROUP BY cp.id, lelc.loan_id

ORDER BY lelc.loan_id ASC
";

        $dailyData = $pdo->prepare($query);

        $dailyData->execute([
            ':balance_date' => $to_date,
            ':first_issue_date' => $to_date,
            ':last_collection_date' => $to_date,
            ':latest_collection_date' => $to_date,
            ':closed_date' => $to_date,
            ':second_issue_date' => $to_date,
            ':status_date' => $to_date
        ]);

        $i = 1;
        $total_bal_sum = 0;
        $total_paid_sum = 0;

        while ($dailyInfo = $dailyData->fetch(PDO::FETCH_ASSOC)) {
            $bal_amnt = $dailyInfo['bal_amt'];
            $total_paid = 0;
        ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo htmlspecialchars($dailyInfo['cus_id']); ?></td>
                <td><?php echo htmlspecialchars($dailyInfo['aadhar_num']); ?></td>
                <td><?php echo htmlspecialchars($dailyInfo['loan_id']); ?></td>

                <td>
                    <?php echo date('d-m-Y', strtotime($dailyInfo['issue_date'])); ?>
                </td>

                <td>
                    <?php echo date('d-m-Y', strtotime($dailyInfo['maturity_date'])); ?>
                </td>

                <td>
                    <?php echo moneyFormatIndia($bal_amnt); ?>
                </td>

                <td>
                    <?php
                    echo !empty($dailyInfo['coll_sub_status'])
                        ? htmlspecialchars($dailyInfo['coll_sub_status'])
                        : 'Current';
                    ?>
                </td>

                <?php
                for ($date = clone $start; $date <= $end; $date->modify('+1 day')) {

                    $coll_date = $date->format('Y-m-d');

                    $collQry = $pdo->prepare("SELECT COALESCE(SUM(due_amt_track), 0) AS due_amt_track
                        FROM collection
                        WHERE cus_profile_id = :cus_profile_id
                        AND DATE(coll_date) = :coll_date
                    ");

                    $collQry->execute([
                        ':cus_profile_id' => $dailyInfo['id'],
                        ':coll_date' => $coll_date
                    ]);

                    $due_amt_track = $collQry->fetchColumn() ?: 0;

                    $total_paid += $due_amt_track;
                ?>
                    <td><?php echo moneyFormatIndia($due_amt_track); ?></td>
                <?php
                }
                ?>

                <td><?php echo moneyFormatIndia($total_paid); ?></td>
            </tr>
        <?php
            $total_bal_sum += $bal_amnt;
            $total_paid_sum += $total_paid;
        }
        ?>
    </tbody>

    <tfoot>
        <tr>
            <td colspan="6"><b>Total</b></td>
            <td><b><?php echo moneyFormatIndia($total_bal_sum); ?></b></td>
            <td></td>
            <td colspan="<?php echo $total_dates; ?>"></td>
            <td><b><?php echo moneyFormatIndia($total_paid_sum); ?></b></td>
        </tr>
    </tfoot>
</table>

<?php
function moneyFormatIndia($num)
{
    $num = (float) $num;
    $negative = $num < 0;
    $num = (string) abs((int) $num);

    if (strlen($num) > 3) {
        $lastthree = substr($num, -3);
        $restunits = substr($num, 0, -3);
        $restunits = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $restunits);

        $formatted = $restunits . ',' . $lastthree;
    } else {
        $formatted = $num;
    }

    return ($negative ? '-' : '') . $formatted;
}
?>