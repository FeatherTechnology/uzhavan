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
    $whereCondition = "AND li.insert_login_id = ?";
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

/* =====================  USER MAP + LOAN CATS ===================== */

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

// Initialize grand totals
$grandTotals = [
    'new' => 0,
    'additional' => 0,
    'renewal' => 0,
    'existing' => 0,
    'total_count' => 0,
    'current' => 0,
    'pending' => 0,
    'od' => 0,
    'error' => 0,
    'legal' => 0,
    'status_total' => 0
];

/* =====================  COUNTERS ===================== */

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

function emptyTypeCounter()
{
    return ['new' => 0, 'renewal' => 0, 'additional' => 0, 'existing' => 0, 'total' => 0];
}

function emptyStatusCounter()
{
    return ['current' => 0, 'pending' => 0, 'od' => 0, 'error' => 0, 'legal' => 0, 'total' => 0];
}

// Select either the Sector Map ID or User ID dynamically so records group correctly (Fixed Table Alias to dt)
$groupSelect = "";

if ($selectedType == '1') {
    $groupSelect = "li.insert_login_id AS target_group_id";
} elseif ($selectedType == '2') {
    $groupSelect = "lnc.id AS target_group_id";
}

// Get the current record
$currentQuery = "SELECT 
        lelc.cus_profile_id,
        lelc.agent_id,
        li.insert_login_id,
        cp.cus_data,
        cp.cus_status,
        agc.agent_name,
        li.issue_date,
        lelc.loan_category,
        cs.coll_status,
        $groupSelect

    FROM loan_issue li
    JOIN loan_entry_loan_calculation lelc ON li.cus_profile_id = lelc.cus_profile_id
    LEFT JOIN customer_status cs ON lelc.cus_profile_id = cs.cus_profile_id
    LEFT JOIN agent_creation agc ON lelc.agent_id = agc.id
    LEFT JOIN customer_profile cp ON cp.id = lelc.cus_profile_id
    $joinTable
    WHERE DATE(li.issue_date) BETWEEN ? AND ?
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

$currentByUserCat = [];
foreach ($currentRecords as $r) {
    $currentByUserCat[$r['target_group_id']][$r['agent_id']][$r['loan_category']][] = $r;
}

/* =====================  PROCESS DATA (OPTIMIZED) ===================== */
$data = [];
$sno = 1;

foreach ($nameMap as $targetId => $userName) {

    if (empty($currentByUserCat[$targetId])) {
        continue;
    }

    foreach ($currentByUserCat[$targetId] as $agentId => $catData) {

        foreach ($loanCats as $cat) {
            $cat_id = $cat['id'];
            $cat_name = $cat['loan_category'];

            if (empty($catData[$cat_id] ?? [])) {
                continue;
            }

            $counters = [
                'issued'   => emptyTypeCounter(),
                'status'   => emptyStatusCounter()
            ];

            // Process current records
            foreach ($catData[$cat_id] as $r) {
                processRecord($r, $counters);
            }

            // Prepare the row
            $row = [
                "sno" => $sno++,
                "fullname" => $userName,
                "agent_name" => $catData[$cat_id][0]['agent_name'],
                "loan_category" => $cat_name,

                "new" => $counters['issued']['new'],
                "additional" => $counters['issued']['additional'],
                "renewal" => $counters['issued']['renewal'],
                "existing" => $counters['issued']['existing'],
                "total_count" => $counters['issued']['total'],

                "current" => $counters['status']['current'],
                "pending" => $counters['status']['pending'],
                "od" => $counters['status']['od'],
                "error" => $counters['status']['error'],
                "legal" => $counters['status']['legal'],
                "status_total" => $counters['status']['total']
            ];

            // Accumulate grand totals
            foreach ($grandTotals as $key => &$val) {
                if (isset($row[$key])) {
                    $val += $row[$key];
                }
            }
            unset($val); // break reference

            // Push the row
            $data[] = $row;
        }
    }
}

/* ===================== PROCESS RECORD FUNCTION (DRY) ===================== */

function processRecord($r, &$counters)
{

    $type = getCustomerType($r['cus_data'], $r['cus_status']);

    $counters['issued'][$type]++;
    $counters['issued']['total']++;

    // Status breakdown FIXED
    $sub = strtolower($r['coll_status']);
    if (isset($counters['status'][$sub])) {
        $counters['status'][$sub]++;
        $counters['status']['total']++;
    }
}
/* =====================  TOTALS ===================== */

$totals = [
    'issued' => emptyTypeCounter(),
    'status' => emptyStatusCounter()
];

foreach ($data as $row) {
    foreach ($totals as $key => &$totalCounter) {
        foreach ($totalCounter as $type => $v) {
            $totalCounter[$type] += $row[$key][$type] ?? 0;
        }
    }
}

$data[] = [
    "sno" => "",
    "fullname" => "Total",
    "agent_name" => "",
    "loan_category" => "",

    "new" => $grandTotals['new'],
    "additional" => $grandTotals['additional'],
    "renewal" => $grandTotals['renewal'],
    "existing" => $grandTotals['existing'],
    "total_count" => $grandTotals['total_count'],

    "current" => $grandTotals['current'],
    "pending" => $grandTotals['pending'],
    "od" => $grandTotals['od'],
    "error" => $grandTotals['error'],
    "legal" => $grandTotals['legal'],
    "status_total" => $grandTotals['status_total']
];

echo json_encode(["data" => $data]);
