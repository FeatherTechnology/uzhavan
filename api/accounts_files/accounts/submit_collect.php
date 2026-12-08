<?php
require "../../../ajaxconfig.php";

@session_start();

$user_id = $_SESSION['user_id'] ?? 0;

$userid = $_POST['id'] ?? '';
$line = $_POST['line'] ?? '';
$branch = $_POST['branch'] ?? '';
$no_of_bills = $_POST['no_of_bills'] ?? 0;
$collected_amnt = str_replace(',', '', $_POST['collected_amnt'] ?? 0);
$cash_type = $_POST['cash_type'] ?? 1;

try {

    $pdo->beginTransaction();

    /* ================= GET BRANCH IDS ================= */

    $branchNames = array_values(array_unique(array_filter(
        array_map('trim', explode(',', $branch))
    )));

    if (empty($branchNames)) {
        throw new Exception("Branch names are empty");
    }

    $branchPlaceholders = implode(',', array_fill(0, count($branchNames), '?'));

    $branchStmt = $pdo->prepare("SELECT id, branch_name
        FROM branch_creation
        WHERE branch_name IN ($branchPlaceholders)
    ");

    $branchStmt->execute($branchNames);

    $branchRows = $branchStmt->fetchAll(PDO::FETCH_ASSOC);

    $branchMap = [];

    foreach ($branchRows as $row) {
        $branchMap[$row['branch_name']] = $row['id'];
    }

    $branchIds = [];

    foreach ($branchNames as $name) {
        if (isset($branchMap[$name])) {
            $branchIds[] = $branchMap[$name];
        }
    }

    $branchIdString = implode(',', $branchIds);


    /* ================= GET LINE IDS ================= */

    $lineNames = array_values(array_unique(array_filter(
        array_map('trim', explode(',', $line))
    )));

    if (empty($lineNames)) {
        throw new Exception("Line names are empty");
    }

    $linePlaceholders = implode(',', array_fill(0, count($lineNames), '?'));

    $branchIdPlaceholders = implode(',', array_fill(0, count($branchIds), '?'));

    $lineStmt = $pdo->prepare("SELECT id, linename
        FROM line_name_creation
        WHERE linename IN ($linePlaceholders)
        AND branch_id IN ($branchIdPlaceholders)
    ");

    $lineStmt->execute(array_merge($lineNames, $branchIds));

    $lineIds = $lineStmt->fetchAll(PDO::FETCH_COLUMN);

    $lineIdString = implode(',', $lineIds);


    /* ================= INSERT COLLECTION ENTRY ================= */

    $insertStmt = $pdo->prepare("INSERT INTO accounts_collect_entry
        (
            user_id,
            line,
            branch,
            coll_mode,
            no_of_bills,
            collection_amnt,
            insert_login_id,
            created_on
        )
        VALUES
        (
            :userid,
            :line,
            :branch,
            :cash_type,
            :no_of_bills,
            :collection_amnt,
            :login_id,
            NOW()
        )
    ");

    $insertStmt->execute([
        ':userid'          => $userid,
        ':line'            => $lineIdString,
        ':branch'          => $branchIdString,
        ':cash_type'       => $cash_type,
        ':no_of_bills'     => $no_of_bills,
        ':collection_amnt' => $collected_amnt,
        ':login_id'        => $user_id
    ]);

    $pdo->commit();

    $result = 1;

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Collection Entry Error: " . $e->getMessage());

    $result = 2;
}

echo json_encode($result);

$pdo = null;
?>
