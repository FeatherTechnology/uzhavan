<?php

include '../../ajaxconfig.php';

$from_date = $_POST['from_date'];
$to_date   = $_POST['to_date'];
$user_id   = $_POST['user_id'];

$selectedType = $_POST['selectedType'] ?? '';
$selectedVal = $_POST['selectedVal'] ?? '';

$selectedVal = is_array($selectedVal) ? implode(',', $selectedVal) : $selectedVal;

$loanCatVal = $_POST['loanCatVal'] ?? '';

if (is_array($loanCatVal)) {
    $loanCatVal = implode(',', $loanCatVal);
}

$joinTable = '';
$condition = '';
$whereCondition = '';
$params = [];

if ($selectedType == '1') {

    // User-wise report
    $whereCondition = "AND lelc.insert_login_id = ?";
    $params[] = $user_id;

} elseif ($selectedType == '2') {

    // Line-wise report
    $joinTable = " 
        JOIN area_creation_area_name acan ON cp.area = acan.area_id
        JOIN area_creation ac ON ac.id = acan.area_creation_id
        JOIN line_name_creation lnc ON lnc.id = ac.line_id
    ";

    $valArray = array_filter(explode(',', $selectedVal), 'strlen');

    if (!empty($valArray)) {
        $placeholders = implode(',', array_fill(0, count($valArray), '?'));
        $condition = "AND lnc.id IN ($placeholders)";
        $params = array_merge($params, $valArray);
    }
}

$nameMap = [];
if ($selectedType == '1') {
    // Default fallback: Fetch User names
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $nameMap = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

} elseif ($selectedType == '2' && !empty($selectedVal)) {
    // If Line is selected, split selectedVal into an array for placeholders
    $valArray = explode(',', $selectedVal);
    $linePlaceholders = str_repeat('?,', count($valArray) - 1) . '?';

    $stmt = $pdo->prepare("SELECT id, linename FROM line_name_creation WHERE id IN ($linePlaceholders) ORDER BY linename ASC");
    $stmt->execute($valArray);
    $nameMap = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Loan categories
$query = "SELECT id, loan_category FROM loan_category";

if ($selectedType !== '1') {
    $query .= " WHERE id IN ($loanCatVal)";
}

$loanCats = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);

function emptyTypeCounter()
{
    return ['new' => 0, 'renewal' => 0, 'additional' => 0, 'existing' => 0, 'total' => 0];
}
function emptyStatusCounter()
{
    return ['current' => 0, 'pending' => 0, 'od' => 0, 'error' => 0, 'legal' => 0, 'total' => 0];
}

function getCustomerType($cus_data, $cus_status)
{
    $cus_data = strtolower(trim($cus_data));
    $cus_status = strtolower(trim($cus_status));

    if ($cus_data === 'new') {
        return 'new';
    }

    if ($cus_status === 'renewal') {
        return 'renewal';
    }

    if ($cus_status === 'additional') {
        return 'additional';
    }

    return 'existing';
}

// Select either the Sector Map ID or User ID dynamically so records group correctly
$groupSelect = "";

if ($selectedType == '1') {
    $groupSelect = ", lelc.insert_login_id AS target_group_id";
} elseif ($selectedType == '2') {
    $groupSelect = ", lnc.id AS target_group_id";
}

// Get the previous record
$prevQuery = "SELECT 
        lelc.cus_profile_id,
        cp.cus_data,
        cp.cus_status,
        lelc.created_on,
        li.issue_date,
        lelc.loan_category,
        cs.coll_status,
        cs.updated_on,
        cs.status
        $groupSelect

    FROM loan_entry_loan_calculation lelc
    LEFT JOIN customer_profile cp ON cp.id = lelc.cus_profile_id
    LEFT JOIN loan_issue li ON li.cus_profile_id = lelc.cus_profile_id
    LEFT JOIN customer_status cs ON lelc.cus_profile_id = cs.cus_profile_id
    $joinTable
    WHERE DATE(lelc.created_on) < ?
    AND NOT (
        cs.status IN (5,6,13,14)
        AND DATE(cs.updated_on) < ?
    )
    AND NOT (
        li.issue_date IS NOT NULL
        AND DATE(li.issue_date) < ?
    )
    $whereCondition
    $condition
";

$prevParams = array_merge(
    [$from_date, $from_date, $from_date],
    $params
);

$stmt = $pdo->prepare($prevQuery);
$stmt->execute($prevParams);
$previousRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get the current record
$currentQuery = "SELECT 
        lelc.cus_profile_id,
        cp.cus_data,
        cp.cus_status,
        lelc.created_on,
        li.issue_date,
        lelc.loan_category,
        cs.coll_status,
        cs.updated_on,
        cs.status
        $groupSelect

    FROM loan_entry_loan_calculation lelc
    LEFT JOIN customer_profile cp ON cp.id = lelc.cus_profile_id
    LEFT JOIN loan_issue li ON li.cus_profile_id = lelc.cus_profile_id
    LEFT JOIN customer_status cs ON lelc.cus_profile_id = cs.cus_profile_id
    $joinTable
    WHERE DATE(lelc.created_on) BETWEEN ? AND ?
    $whereCondition
    $condition
";

$queryParams = array_merge(
    [$from_date, $to_date],
    $params
);

$stmt = $pdo->prepare($currentQuery);
$stmt->execute($queryParams);
$currentRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by Group ID (Sector or User ID) + CATEGORY
$prevByGroupCat = [];
foreach ($previousRecords as $r) {
    $prevByGroupCat[$r['target_group_id']][$r['loan_category']][] = $r;
}

$currentByGroupCat = [];
foreach ($currentRecords as $r) {
    $currentByGroupCat[$r['target_group_id']][$r['loan_category']][] = $r;
}

$data = [];
$sno = 1;

foreach ($nameMap as $targetId => $targetName) {
    foreach ($loanCats as $cat) {
        $cat_id = $cat['id'];
        $cat_name = $cat['loan_category'];

        if (
            empty($prevByGroupCat[$targetId][$cat_id] ?? []) &&
            empty($currentByGroupCat[$targetId][$cat_id] ?? [])
        ) {
            continue;
        }

        $counters = [
            'previous'      => emptyTypeCounter(),
            'loan_entry'    => emptyTypeCounter(),
            'cancel'        => emptyTypeCounter(),
            'revoke'        => emptyTypeCounter(),
            'process'       => emptyTypeCounter(),
            'issued'        => emptyTypeCounter(),
            'status'        => emptyStatusCounter()
        ];

        // Process previous records
        foreach ($prevByGroupCat[$targetId][$cat_id] ?? [] as $r) {
            processRecord($r, $counters, 'previous', $from_date, $to_date);
        }

        // Process current records
        foreach ($currentByGroupCat[$targetId][$cat_id] ?? [] as $r) {
            processRecord($r, $counters, 'loan_entry', $from_date, $to_date);
        }

        $data[] = [
            "sno"           => $sno++,
            "fullname"      => $targetName, // Dynamic Column: Shows Sector Name if selectedType == 2, else User's Fullname
            "loan_category" => $cat_name,
            "previous"      => $counters['previous'],
            "loan_entry"    => $counters['loan_entry'],
            "cancel"        => $counters['cancel'],
            "revoke"        => $counters['revoke'],
            "process"       => $counters['process'],
            "issued"        => $counters['issued'],
            "status"        => $counters['status']
        ];
    }
}

// PROCESS RECORD FUNCTION (DRY)
function processRecord($r, &$counters, $baseCounter, $from_date, $to_date)
{
    $type = getCustomerType($r['cus_data'], $r['cus_status']);
    $status_date = !empty($r['updated_on']) ? date('Y-m-d', strtotime($r['updated_on'])) : '';
    $issue_date = !empty($r['issue_date']) ? date('Y-m-d', strtotime($r['issue_date'])) : '';
    $req_status = $r['status'];

    // Base counter
    $counters[$baseCounter][$type]++;
    $counters[$baseCounter]['total']++;

    // Status checks
    if ($status_date >= $from_date && $status_date <= $to_date && in_array($req_status, [5, 13])) {
        $counters['cancel'][$type]++;
        $counters['cancel']['total']++;
    } elseif ($status_date >= $from_date && $status_date <= $to_date && in_array($req_status, [6, 14])) {
        $counters['revoke'][$type]++;
        $counters['revoke']['total']++;
    } elseif ($issue_date >= $from_date && $issue_date <= $to_date && !empty($r['coll_status'])) {
        $counters['issued'][$type]++;
        $counters['issued']['total']++;

        // Status breakdown FIXED
        $sub = strtolower($r['coll_status']);
        if (isset($counters['status'][$sub])) {
            $counters['status'][$sub]++;
            $counters['status']['total']++;
        }
    } elseif ($baseCounter === 'loan_entry' || $baseCounter === 'previous') {
        $counters['process'][$type]++;
        $counters['process']['total']++;
    }
}

// TOTALS
$totals = [
    'previous'      => emptyTypeCounter(),
    'loan_entry'    => emptyTypeCounter(),
    'cancel'        => emptyTypeCounter(),
    'revoke'        => emptyTypeCounter(),
    'process'       => emptyTypeCounter(),
    'issued'        => emptyTypeCounter(),
    'status'        => emptyStatusCounter()
];

foreach ($data as $row) {
    foreach ($totals as $key => &$totalCounter) {
        foreach ($totalCounter as $type => $v) {
            $totalCounter[$type] += $row[$key][$type] ?? 0;
        }
    }
}

$data[] = [
    "sno"           => "",
    "fullname"      => "Total",
    "loan_category" => "",
    "previous"      => $totals['previous'],
    "loan_entry"    => $totals['loan_entry'],
    "cancel"        => $totals['cancel'],
    "revoke"        => $totals['revoke'],
    "process"       => $totals['process'],
    "issued"        => $totals['issued'],
    "status"        => $totals['status']
];

echo json_encode(["data" => $data]);
