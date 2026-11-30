<?php
include '../../ajaxconfig.php';

$to_date = date('Y-m-d', strtotime($_POST['toDate']));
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
        JOIN area_creation_area_name acan
            ON cp.area = acan.area_id
        JOIN area_creation ac
            ON ac.id = acan.area_creation_id
        JOIN line_name_creation lnc
            ON lnc.id = ac.line_id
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
        JOIN area_creation_area_name acan
            ON cp.area = acan.area_id
        JOIN area_creation ac
            ON ac.id = acan.area_creation_id
        JOIN line_name_creation lnc
            ON lnc.id = ac.line_id
    ";
} else {
    echo json_encode(["data" => []]);
    exit;
}

?>

<table id="ledger_view_monthlyreport_table" class="table custom-table">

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

            // Calculate start date (15 months)
            $startDate = clone $todate;
            $startDate->modify('-14 months');

            // Generate months between start and end dates
            $months = generateMonths($startDate, $todate);

            $total_months = count($months);

            foreach ($months as $month) {
            ?>
                <th><?php echo date('M', strtotime($month)); ?></th>
            <?php
            }
            ?>

            <th>Paid Amount</th>
        </tr>
    </thead>

    <tbody>

        <?php

        // Main SQL Query
        $query = "SELECT
            cp.id,
            cp.cus_id,
            cp.aadhar_num,
            lelc.loan_id,
            lelc.loan_date AS issue_date,
            lelc.due_startdate,
            lelc.maturity_date,
            lelc.due_amnt,
            lelc.total_amnt,

            COALESCE((
                SELECT SUM(c2.due_amt_track)
                FROM collection c2
                WHERE c2.cus_profile_id = cp.id
                AND DATE(c2.coll_date) < :total_paid_date
            ), 0) AS total_due_amt,

            c.coll_sub_status,

            COALESCE(lelc.total_amnt, 0) -
            COALESCE((
                SELECT SUM(c3.due_amt_track)
                FROM collection c3
                WHERE c3.cus_profile_id = cp.id
                AND DATE(c3.coll_date) < :balance_date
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
        AND lelc.scheme_due_method = 1
        AND $condition

        GROUP BY cp.id, lelc.loan_id

        ORDER BY lelc.loan_id ASC
        ";

        $dailyData = $pdo->prepare($query);

        $dailyData->execute([

            ':total_paid_date' => $to_date,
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

        // Fetch and display report rows
        while ($dailyInfo = $dailyData->fetch(PDO::FETCH_ASSOC)) {

            // Due Nil validation - Monthly loans
            $start = strtotime($dailyInfo['due_startdate']);
            $maturity = strtotime($dailyInfo['maturity_date']);
            $searchDate = strtotime($to_date);

            if (!$start || !$maturity || !$searchDate) {
                continue;
            }

            if ($maturity < $searchDate) {
                // Maturity date is before report date
                $end = $maturity;

                $due_month_count = (
                    (date('Y', $end) - date('Y', $start)) * 12
                    + (date('m', $end) - date('m', $start))
                ) + 1;

                if (
                    date('m', $searchDate) == date('m', $end) &&
                    date('Y', $searchDate) == date('Y', $end)
                ) {
                    $due_month_count -= 1;
                }

                $pending_month = $due_month_count;
            } else {
                // Maturity date is on or after report date
                $end = $searchDate;

                $due_month_count = (
                    (date('Y', $end) - date('Y', $start)) * 12
                    + (date('m', $end) - date('m', $start))
                ) + 1;

                $pending_month = $due_month_count - 1;
            }

            // Calculate amounts using Due List logic
            $balance_amount = $dailyInfo['total_amnt']
                - $dailyInfo['total_due_amt'];

            $pending_amount = (
                $pending_month * $dailyInfo['due_amnt']
            ) - $dailyInfo['total_due_amt'];

            $payable_amount = (
                $due_month_count * $dailyInfo['due_amnt']
            ) - $dailyInfo['total_due_amt'];

            $balance_amount = max(0, $balance_amount);
            $pending_amount = max(0, $pending_amount);
            $payable_amount = max(0, $payable_amount);

            // Exclude fully paid / Due Nil loans
            if (
                $payable_amount == 0 &&
                $pending_amount == 0 &&
                $balance_amount == 0
            ) {
                continue;
            }

            // Existing Ledger View display
            $total_paid = 0;
            $bal_amnt = $dailyInfo['bal_amt'];

        ?>

            <tr>
                <td><?php echo $i++; ?></td>

                <td><?php echo $dailyInfo['cus_id']; ?></td>

                <td><?php echo $dailyInfo['aadhar_num']; ?></td>

                <td><?php echo $dailyInfo['loan_id']; ?></td>

                <td>
                    <?php
                    echo date(
                        'd-m-Y',
                        strtotime($dailyInfo['issue_date'])
                    );
                    ?>
                </td>

                <td>
                    <?php
                    echo date(
                        'd-m-Y',
                        strtotime($dailyInfo['maturity_date'])
                    );
                    ?>
                </td>

                <td>
                    <?php echo moneyFormatIndia($bal_amnt); ?>
                </td>

                <td>
                    <?php
                    echo ($dailyInfo['coll_sub_status'])
                        ? $dailyInfo['coll_sub_status']
                        : 'Current';
                    ?>
                </td>

                <?php

                for ($j = 0; $j < count($months); $j++) {

                ?>

                    <td>
                        <?php

                        // Get monthly paid amount from collection table
                        $monthDate = $months[$j];

                        $coll_qry = $pdo->prepare("SELECT COALESCE(
                                SUM(due_amt_track), 0
                            ) AS due_amt_track
                            FROM collection
                            WHERE cus_profile_id = :cus_profile_id
                            AND MONTH(coll_date) = MONTH(:month_date)
                            AND YEAR(coll_date) = YEAR(:month_date)
                        ");

                        $coll_qry->execute([
                            ':cus_profile_id' => $dailyInfo['id'],
                            ':month_date' => $monthDate
                        ]);

                        $coll_row = $coll_qry->fetch(PDO::FETCH_ASSOC);

                        $month_paid = $coll_row['due_amt_track'];

                        echo moneyFormatIndia($month_paid);

                        $total_paid += $month_paid;

                        ?>
                    </td>

                <?php
                }

                ?>

                <td>
                    <?php echo moneyFormatIndia($total_paid); ?>
                </td>

            </tr>

        <?php

            $total_bal_sum += $bal_amnt;
            $total_paid_sum += $total_paid;
        }

        ?>

    </tbody>

    <tfoot>

        <?php

        $tfoot = "
            <tr>
                <td colspan='6'><b>Total</b></td>
                <td><b>" . moneyFormatIndia($total_bal_sum) . "</b></td>
                <td></td>
                <td colspan='" . $total_months . "'></td>
                <td><b>" . moneyFormatIndia($total_paid_sum) . "</b></td>
            </tr>
        ";

        echo $tfoot;

        ?>

    </tfoot>

</table>

<?php

// Function to loop through months
function generateMonths($start, $end)
{
    $months = [];

    $currentDate = clone $start;

    while ($currentDate <= $end) {

        $months[] = $currentDate->format('Y-m-d');

        $currentDate->modify('+1 month');
    }

    return $months;
}

// Function to get Monday and Sunday
function getMondayAndSunday($inputDate)
{
    $inputDateTime = new DateTime($inputDate);

    $inputDayOfWeek = $inputDateTime->format('N');

    $startDate = clone $inputDateTime;
    $endDate = clone $inputDateTime;

    if ($inputDayOfWeek != 1) {
        $startDate->modify('last monday');
    }

    $endDate->modify('next sunday');

    $monday = $startDate->format('Y-m-d');
    $sunday = $endDate->format('Y-m-d');

    return [
        'monday' => $monday,
        'sunday' => $sunday
    ];
}

// Indian number format
function moneyFormatIndia($num)
{
    $num = (string)$num;

    $explrestunits = "";

    if (strlen($num) > 3) {

        $lastthree = substr($num, strlen($num) - 3);

        $restunits = substr($num, 0, strlen($num) - 3);

        $restunits = (strlen($restunits) % 2 == 1)
            ? "0" . $restunits
            : $restunits;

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

?>