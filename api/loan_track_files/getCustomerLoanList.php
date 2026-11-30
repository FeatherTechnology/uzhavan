
<?php

require '../../ajaxconfig.php';
require_once '../../include/views/money_format_india.php';

$records = [];

try {

    $cus_id = $_POST['cus_id'] ?? '';

    if (empty($cus_id)) {
        echo json_encode($records);
        exit;
    }

    $sql = "SELECT
                lelc.id,
                lelc.cus_profile_id,
                li.issue_date,
                lelc.loan_id,
                lc.loan_category,
                lelc.loan_amount,
                cs.status

            FROM loan_entry_loan_calculation lelc
            LEFT JOIN loan_category_creation lcc ON lelc.loan_category = lcc.id
            LEFT JOIN loan_category lc ON lcc.loan_category = lc.id
            LEFT JOIN loan_issue li ON li.cus_profile_id = lelc.cus_profile_id
            LEFT JOIN customer_status cs ON cs.cus_profile_id = lelc.cus_profile_id
            WHERE lelc.cus_id = :cus_id
            ORDER BY lelc.cus_profile_id DESC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([':cus_id' => $cus_id]);

    $i = 1;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

        $loan_entry_id = (int)$row['id'];
        $cus_profile_id = (int)$row['cus_profile_id'];
        $cus_status = (int)($row['status'] ?? 0);

        $loan_id = htmlspecialchars(
            (string)$row['loan_id'],
            ENT_QUOTES,
            'UTF-8'
        );

        // Loan Date
        $loan_date = '';

        if (!empty($row['issue_date'])) {
            $loan_date = date(
                'd-m-Y',
                strtotime($row['issue_date'])
            );
        }

        // Loan Category
        $loan_category = htmlspecialchars(
            (string)($row['loan_category'] ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );

        // Loan Amount
        $loan_amount = moneyFormatIndia(
            $row['loan_amount']
        );


        $chart_action = "
            <div class='dropdown'>
                <button type='button' class='btn btn-outline-secondary'>
                    <i class='fa'>&#xf107;</i>
                </button>
            <div class='dropdown-content'>
        ";

        // Due, Penalty and Fine Charts
        if ($cus_status >= 7 && !in_array($cus_status, [13, 14])) {

            $chart_action .= "
                <a href='#'
                    data-toggle='modal'
                    class='due-chart'
                    value='{$cus_profile_id}'
                    data-cusid='{$cus_id}'>
                    Due Chart
                </a>

                <a href='#'
                    data-toggle='modal'
                    class='penalty-chart'
                    value='{$cus_profile_id}'
                    data-cusid='{$cus_id}'>
                    Penalty Chart
                </a>

                <a href='#'
                    data-toggle='modal'
                    class='fine-chart'
                    value='{$cus_profile_id}'
                    data-cusid='{$cus_id}'>
                    Fine Chart
                </a>
            ";
        }

        // Commitment Chart
        if ($cus_status >= 7 && $cus_status <= 10) {

            $chart_action .= "
                <a href='#'
                    data-toggle='modal'
                    class='commitment-chart'
                    value='{$cus_profile_id}'
                    data-cusid='{$cus_id}'>
                    Commitment Chart
                </a>
            ";
        }

        $chart_action .= "</div></div>";

        // Final Records
        $records[] = [

            'sno' => $i,
            'loan_date' => $loan_date,
            'loan_id' => $loan_id,
            'loan_category' => $loan_category,
            'loan_amount' => $loan_amount,
            'charts' => $chart_action,

            // Track Button
            'action' => "
                <button type='button'
                    class='btn btn-primary track-btn'
                    data-cus_profile_id='{$cus_profile_id}'
                    data-loan_id='{$loan_id}'>
                    Track
                </button>
            "
        ];

        $i++;
    }

    echo json_encode($records);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'error' => 'Unable to fetch customer loan list.'
    ]);

}

$pdo = null;

?>
