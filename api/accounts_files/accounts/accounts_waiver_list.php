<?php

require "../../../ajaxconfig.php";
require_once '../../../include/views/money_format_india.php';

@session_start();

$user_id = (int)($_SESSION['user_id'] ?? 0);

$collection_list_arr = [];

$cash_type = $_POST['cash_type'] ?? '';
$bank_id = (int)($_POST['bank_id'] ?? 0);

/* ================= CASH / BANK CONDITION ================= */

if ($cash_type == '1') {
    $cashCondition = function ($alias) {
        return "$alias.coll_mode = '1'";
    };
} elseif ($cash_type == '2' && $bank_id > 0) {
    $cashCondition = function ($alias) use ($bank_id) {
        return "$alias.coll_mode != '1' AND $alias.bank_id = $bank_id";
    };
} else {
    echo json_encode([]);
    exit;
}

/* ================= USER BRANCH CONDITION ================= */

$branchStmt = $pdo->prepare("SELECT branch FROM users WHERE id = :user_id");

$branchStmt->execute([':user_id' => $user_id]);

$user_branch = $branchStmt->fetchColumn();

$branch_ids = array_values(array_unique(array_filter(
    array_map('intval', explode(',', (string)$user_branch)),
    function ($id) {
        return $id > 0;
    }
)));

if (empty($branch_ids)) {
    echo json_encode([]);
    exit;
}

/* ================= GENERATE BRANCH CONDITIONS ================= */

// Collection and other single-branch ID columns
$branch_id_list = implode(',', $branch_ids);

// Accounts waiver entry stores comma-separated branch IDs
$branchCondition = function ($alias) use ($branch_ids) {

    $conditions = [];

    foreach ($branch_ids as $branch_id) {
        $conditions[] = "FIND_IN_SET($branch_id, $alias.branch) > 0";
    }

    return " AND (" . implode(' OR ', $conditions) . ") ";
};

/* ================= TABLE ALIAS CONDITIONS ================= */

$c_cash_condition   = $cashCondition('c');
$nbc_cash_condition = $cashCondition('nbc');
$awe_cash_condition = $cashCondition('awe');
$ac_cash_condition  = $cashCondition('ac');
$ac2_cash_condition = $cashCondition('ac2');

$c_branch_condition   = " AND c.branch IN ($branch_id_list) ";
$nbc_branch_condition = " AND nbc.branch IN ($branch_id_list) ";

$awe_branch_condition = $branchCondition('awe');
$ac_branch_condition  = $branchCondition('ac');
$ac2_branch_condition = $branchCondition('ac2');

/* ================= WAIVER LIST QUERY ================= */

$sql = "WITH first_query AS (

    SELECT
        u.id AS userid,
        u.name,

        GROUP_CONCAT(DISTINCT lnc.linename) AS linename,

        GROUP_CONCAT(DISTINCT bc.branch_name) AS branch_name,

        (
            SELECT COUNT(*)
            FROM collection nbc

            WHERE $nbc_cash_condition
            $nbc_branch_condition

            AND nbc.total_waiver > 0
            AND nbc.insert_login_id = u.id

            AND nbc.coll_date > COALESCE(

                (
                    SELECT awe.created_on
                    FROM accounts_waiver_entry awe

                    WHERE awe.user_id = u.id
                    AND $awe_cash_condition
                    $awe_branch_condition

                    ORDER BY awe.id DESC
                    LIMIT 1
                ),

                '1970-01-01 00:00:00'
            )

            AND nbc.coll_date <= NOW()

        ) AS no_of_bills,

        SUM(c.total_waiver) AS total_amount,

        '1' AS type

    FROM collection c

    JOIN line_name_creation lnc
        ON c.line = lnc.id

    JOIN branch_creation bc
        ON c.branch = bc.id

    JOIN users u
        ON FIND_IN_SET(c.line, u.line)

    WHERE $c_cash_condition
    $c_branch_condition

    AND c.coll_date > COALESCE(

        (
            SELECT awe.created_on
            FROM accounts_waiver_entry awe

            WHERE awe.user_id = u.id
            AND $awe_cash_condition
            $awe_branch_condition

            ORDER BY awe.id DESC
            LIMIT 1
        ),

        '1970-01-01 00:00:00'
    )

    AND c.coll_date <= NOW()

    AND c.insert_login_id = u.id
    AND c.total_waiver > 0

    GROUP BY u.id
),

second_query AS (

    SELECT
        us.id AS userid,
        us.name,

        /* ================= GET LINE NAMES ================= */

        (
            SELECT GROUP_CONCAT(
                DISTINCT lnc.linename
                ORDER BY lnc.id
            )

            FROM line_name_creation lnc

            WHERE EXISTS (

                SELECT 1
                FROM accounts_waiver_entry ac2

                WHERE ac2.user_id = us.id

                AND FIND_IN_SET(lnc.id, ac2.line)

                AND DATE(ac2.created_on) = CURDATE()

                AND $ac2_cash_condition
                $ac2_branch_condition
            )

        ) AS linename,

        /* ================= GET BRANCH NAMES ================= */

        (
            SELECT GROUP_CONCAT(
                DISTINCT bc.branch_name
                ORDER BY bc.id
            )

            FROM branch_creation bc

            WHERE EXISTS (

                SELECT 1
                FROM accounts_waiver_entry ac2

                WHERE ac2.user_id = us.id

                AND FIND_IN_SET(bc.id, ac2.branch)

                AND DATE(ac2.created_on) = CURDATE()

                AND $ac2_cash_condition
                $ac2_branch_condition
            )

        ) AS branch_name,


        SUM(ac.no_of_bills) AS no_of_bills,

        SUM(ac.waiver_amount) AS total_amount,

        '2' AS type

    FROM accounts_waiver_entry ac

    JOIN users us
        ON ac.user_id = us.id

    WHERE $ac_cash_condition
    $ac_branch_condition

    AND DATE(ac.created_on) = CURDATE()

    AND ac.user_id NOT IN (
        SELECT userid
        FROM first_query
    )

    GROUP BY us.id
)

/* ================= FINAL RESULT ================= */

SELECT
    userid,
    name,
    linename,
    branch_name,
    no_of_bills,
    total_amount,
    type

FROM (

    SELECT * FROM first_query

    UNION ALL

    SELECT * FROM second_query

) AS subqry

ORDER BY userid ASC
";

$qry = $pdo->query($sql);

$results = $qry->fetchAll(PDO::FETCH_ASSOC);

/* ================= PREPARE DATATABLE RESPONSE ================= */

foreach ($results as $data) {

    $disabled = ($data['type'] == 2) ? 'disabled' : '';

    $data['total_amount'] = moneyFormatIndia($data['total_amount']);

    $data['action'] = "
        <a href='#' class='collect-waiver' value='" . $data['userid'] . "'>
            <button class='btn btn-primary' $disabled>
                Collect
            </button>
        </a>
    ";

    $collection_list_arr[] = $data;
}

/* ================= JSON RESPONSE ================= */

echo json_encode($collection_list_arr);

?>
