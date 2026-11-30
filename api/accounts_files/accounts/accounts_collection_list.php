<?php
require "../../../ajaxconfig.php";

$collection_list_arr = [];

$cash_type = $_POST['cash_type'] ?? '';
$bank_id   = $_POST['bank_id'] ?? '';

// Conditions

if ($cash_type == '1') {

    // Cash
    $collectionCondition = "c.coll_mode = '1'";
    $billCondition       = "nbc.coll_mode = '1'";
    $entryCondition      = "ac.coll_mode = '1'";
    $latestEntryCondition = "ace.coll_mode = '1'";
} elseif ($cash_type == '2') {

    // Bank
    if ($bank_id === '' || !is_numeric($bank_id)) {
        echo json_encode([]);
        exit;
    }

    $bank_id = (int)$bank_id;

    $collectionCondition = "c.coll_mode != '1' AND c.bank_id = $bank_id";
    $billCondition = "nbc.coll_mode != '1' AND nbc.bank_id = $bank_id";
    $entryCondition = "ac.coll_mode != '1' AND ac.bank_id = $bank_id";
    $latestEntryCondition = "ace.coll_mode != '1' AND ace.bank_id = $bank_id";
} else {
    echo json_encode([]);
    exit;
}

// Optimized SQL

$sql = "WITH latest_entry_id AS (

    SELECT
        ace.user_id,
        MAX(ace.id) AS latest_id
    FROM accounts_collect_entry ace
    WHERE $latestEntryCondition
    GROUP BY ace.user_id

),

last_entry AS (

    SELECT
        le.user_id,
        le.created_on
    FROM accounts_collect_entry le
    INNER JOIN latest_entry_id lei ON lei.latest_id = le.id

),

bill_count AS (

    SELECT
        nbc.insert_login_id AS userid,
        COUNT(*) AS no_of_bills
    FROM collection nbc
    LEFT JOIN last_entry le ON le.user_id = nbc.insert_login_id
    WHERE $billCondition
    AND nbc.coll_date > COALESCE(
        le.created_on,
        '1970-01-01 00:00:00'
    )
    AND nbc.coll_date <= NOW()
    GROUP BY nbc.insert_login_id

),

first_query AS (

    SELECT
        u.id AS userid,
        u.name,
        GROUP_CONCAT(DISTINCT lnc.linename) AS linename,
        GROUP_CONCAT(DISTINCT bc.branch_name) AS branch_name,
        COALESCE(MAX(bcnt.no_of_bills), 0) AS no_of_bills,
        SUM(c.total_paid_track) AS total_amount,
        '1' AS type
    FROM collection c
    INNER JOIN line_name_creation lnc ON c.line = lnc.id
    INNER JOIN branch_creation bc ON c.branch = bc.id
    INNER JOIN users u ON FIND_IN_SET(c.line, u.line)
    LEFT JOIN last_entry le ON le.user_id = u.id
    LEFT JOIN bill_count bcnt ON bcnt.userid = u.id
    WHERE $collectionCondition
    AND c.coll_date > COALESCE(
        le.created_on,
        '1970-01-01 00:00:00'
    )
    AND c.coll_date <= NOW()
    AND c.insert_login_id = u.id
    AND c.total_paid_track > 0
    GROUP BY u.id, u.name
),

second_query AS (

    SELECT
        us.id AS userid,
        us.name,
        GROUP_CONCAT(DISTINCT ac.line) AS linename,
        GROUP_CONCAT(DISTINCT ac.branch) AS branch_name,
        SUM(ac.no_of_bills) AS no_of_bills,
        SUM(ac.collection_amnt) AS total_amount,
        '2' AS type

    FROM accounts_collect_entry ac
    INNER JOIN users us ON ac.user_id = us.id
    WHERE $entryCondition
    AND ac.created_on >= CURDATE()
    AND ac.created_on < CURDATE() + INTERVAL 1 DAY
    AND NOT EXISTS (
        SELECT 1
        FROM first_query fq
        WHERE fq.userid = ac.user_id
    )

    GROUP BY us.id, us.name
)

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

// Execute Query

try {

    $qry = $pdo->query($sql);

    while ($data = $qry->fetch(PDO::FETCH_ASSOC)) {
        $disabled = ($data['type'] == '2') ? 'disabled' : '';
        $data['total_amount'] = moneyFormatIndia($data['total_amount']);
        $data['action'] = "<a href='#' class='collect-money' value='" . $data['userid'] . "'><button class='btn btn-primary' " . $disabled . ">Collect</button></a>";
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

// Indian Number Formatting
function moneyFormatIndia($num)
{
    // 🔹 FIX: handle -0 / 0 / 0.00
    if ((float)$num == 0) {
        return '0';
    }

    $isNegative = false;
    if ($num < 0) {
        $isNegative = true;
        $num = abs($num);
    }

    $numStr = (string)$num;
    $parts = explode('.', $numStr);
    $intPart = $parts[0];
    $decPart = isset($parts[1]) ? '.' . $parts[1] : '';

    $len = strlen($intPart);
    if ($len <= 3) {
        $formatted = $intPart;
    } else {
        $lastThree = substr($intPart, -3);
        $rest = substr($intPart, 0, -3);
        $rest = preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", $rest);
        $formatted = $rest . "," . $lastThree;
    }

    return ($isNegative ? '-' : '') . $formatted . $decPart;
}
