
<?php

require "../../../ajaxconfig.php";
require_once '../../../include/views/money_format_india.php';

@session_start();

$user_id = (int)($_SESSION['user_id'] ?? 0);

$collection_list_arr = [];

$cash_type = $_POST['cash_type'] ?? '';
$bank_id   = $_POST['bank_id'] ?? '';


/* ================= CASH / BANK CONDITIONS ================= */

if ($cash_type == '1') {

    $cashCondition = function ($alias) {
        return "$alias.coll_mode = '1'";
    };

} elseif ($cash_type == '2') {

    if ($bank_id === '' || !is_numeric($bank_id)) {
        echo json_encode([]);
        exit;
    }

    $bank_id = (int)$bank_id;

    $cashCondition = function ($alias) use ($bank_id) {
        return "$alias.coll_mode != '1' AND $alias.bank_id = $bank_id";
    };

} else {

    echo json_encode([]);
    exit;
}

/* ================= GET LOGGED-IN USER BRANCH ================= */

$branchStmt = $pdo->prepare("SELECT branch
    FROM users
    WHERE id = :user_id
");

$branchStmt->execute([
    ':user_id' => $user_id
]);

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


/* ================= BRANCH CONDITIONS ================= */

// Collection table stores single branch ID
$branch_id_list = implode(',', $branch_ids);

$collectionBranchCondition = function ($alias) use ($branch_id_list) {
    return "$alias.branch IN ($branch_id_list)";
};


// Accounts collect entry stores comma-separated branch IDs
$entryBranchCondition = function ($alias) use ($branch_ids) {

    $conditions = [];

    foreach ($branch_ids as $branch_id) {
        $conditions[] = "FIND_IN_SET($branch_id, $alias.branch) > 0";
    }

    return "(" . implode(' OR ', $conditions) . ")";
};


/* ================= ALIAS CONDITIONS ================= */

// Cash / Bank
$cCashCondition   = $cashCondition('c');
$nbcCashCondition = $cashCondition('nbc');
$acCashCondition  = $cashCondition('ac');
$aceCashCondition = $cashCondition('ace');
$ac2CashCondition = $cashCondition('ac2');

// Branch
$cBranchCondition   = $collectionBranchCondition('c');
$nbcBranchCondition = $collectionBranchCondition('nbc');

$acBranchCondition  = $entryBranchCondition('ac');
$aceBranchCondition = $entryBranchCondition('ace');
$ac2BranchCondition = $entryBranchCondition('ac2');


/* ================= COLLECTION LIST QUERY ================= */

$sql = "WITH latest_entry_id AS (

    SELECT
        ace.user_id,
        MAX(ace.id) AS latest_id

    FROM accounts_collect_entry ace

    WHERE $aceCashCondition
    AND $aceBranchCondition

    GROUP BY ace.user_id

),

last_entry AS (

    SELECT
        le.user_id,
        le.created_on

    FROM accounts_collect_entry le

    INNER JOIN latest_entry_id lei
        ON lei.latest_id = le.id

),

bill_count AS (

    SELECT
        nbc.insert_login_id AS userid,
        COUNT(*) AS no_of_bills

    FROM collection nbc

    LEFT JOIN last_entry le
        ON le.user_id = nbc.insert_login_id

    WHERE $nbcCashCondition
    AND $nbcBranchCondition

    AND nbc.coll_date > COALESCE(
        le.created_on,
        '1970-01-01 00:00:00'
    )

    AND nbc.coll_date <= NOW()

    GROUP BY nbc.insert_login_id

),

/* ================= FIRST QUERY ================= */

first_query AS (

    SELECT
        u.id AS userid,
        u.name,

        GROUP_CONCAT(
            DISTINCT lnc.linename
            ORDER BY lnc.id
        ) AS linename,

        GROUP_CONCAT(
            DISTINCT bc.branch_name
            ORDER BY bc.id
        ) AS branch_name,

        COALESCE(MAX(bcnt.no_of_bills), 0) AS no_of_bills,

        SUM(c.total_paid_track) AS total_amount,

        '1' AS type

    FROM collection c

    INNER JOIN line_name_creation lnc
        ON c.line = lnc.id

    INNER JOIN branch_creation bc
        ON c.branch = bc.id

    INNER JOIN users u ON FIND_IN_SET(c.line, u.line)
    AND FIND_IN_SET(c.branch, u.branch)

    LEFT JOIN last_entry le
        ON le.user_id = u.id

    LEFT JOIN bill_count bcnt
        ON bcnt.userid = u.id

    WHERE $cCashCondition
    AND $cBranchCondition

    AND c.coll_date > COALESCE(
        le.created_on,
        '1970-01-01 00:00:00'
    )

    AND c.coll_date <= NOW()

    AND c.insert_login_id = u.id

    AND c.total_paid_track > 0

    GROUP BY u.id, u.name

),

/* ================= SECOND QUERY ================= */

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

                FROM accounts_collect_entry ac2

                WHERE ac2.user_id = us.id

                AND FIND_IN_SET(lnc.id, ac2.line)

                AND $ac2CashCondition
                AND $ac2BranchCondition

                AND ac2.created_on >= CURDATE()

                AND ac2.created_on < CURDATE() + INTERVAL 1 DAY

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

                FROM accounts_collect_entry ac2

                WHERE ac2.user_id = us.id

                AND FIND_IN_SET(bc.id, ac2.branch)

                AND $ac2CashCondition
                AND $ac2BranchCondition

                AND ac2.created_on >= CURDATE()

                AND ac2.created_on < CURDATE() + INTERVAL 1 DAY

            )

        ) AS branch_name,


        SUM(ac.no_of_bills) AS no_of_bills,

        SUM(ac.collection_amnt) AS total_amount,

        '2' AS type

    FROM accounts_collect_entry ac

    INNER JOIN users us
        ON ac.user_id = us.id

    WHERE $acCashCondition
    AND $acBranchCondition

    AND ac.created_on >= CURDATE()

    AND ac.created_on < CURDATE() + INTERVAL 1 DAY

    AND NOT EXISTS (

        SELECT 1

        FROM first_query fq

        WHERE fq.userid = ac.user_id

    )

    GROUP BY us.id, us.name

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

/* ================= EXECUTE QUERY ================= */

try {

    $qry = $pdo->query($sql);

    $results = $qry->fetchAll(PDO::FETCH_ASSOC);

    foreach ($results as $data) {

        $disabled = ($data['type'] == '2') ? 'disabled' : '';

        $data['total_amount'] = moneyFormatIndia($data['total_amount']);

        $data['action'] = "
            <a href='#' class='collect-money' value='" . $data['userid'] . "'>
                <button class='btn btn-primary' $disabled>
                    Collect
                </button>
            </a>
        ";

        $collection_list_arr[] = $data;
    }

    echo json_encode($collection_list_arr);

} catch (PDOException $e) {

    error_log("Collection list query error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'data' => [],
        'error' => 'Unable to load collection list.'
    ]);
}

?>
