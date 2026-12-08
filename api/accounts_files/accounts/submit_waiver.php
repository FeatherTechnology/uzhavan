<?php

require "../../../ajaxconfig.php";
@session_start();

$user_id = $_SESSION['user_id'];

$userid          = $_POST['id'];
$line            = $_POST['line'];
$branch          = $_POST['branch'];
$no_of_bills     = $_POST['no_of_bills'];
$collected_amnt  = str_replace(',', '', $_POST['collected_amnt']);
$cash_type       = $_POST['cash_type'];

try {

    $pdo->beginTransaction();

    /* ================= GET BRANCH IDS ================= */

    $branchNames = array_map('trim', explode(',', $branch));

    $branchPlaceholders = implode(',', array_fill(0, count($branchNames), '?'));

    $branchStmt = $pdo->prepare("SELECT id, branch_name FROM branch_creation WHERE branch_name IN ($branchPlaceholders)");

    $branchStmt->execute($branchNames);

    $branchRows = $branchStmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($branchRows) != count(array_unique($branchNames))) {
        throw new Exception("Branch not found");
    }

    $branchIds = array_column($branchRows, 'id');

    $branchIdString = implode(',', $branchIds);

    /* ================= GET LINE IDS ================= */

    $lineNames = array_map('trim', explode(',', $line));

    $linePlaceholders = implode(',', array_fill(0, count($lineNames), '?'));

    $lineStmt = $pdo->prepare("SELECT id FROM line_name_creation WHERE linename IN ($linePlaceholders)");

    $lineStmt->execute($lineNames);

    $lineIds = $lineStmt->fetchAll(PDO::FETCH_COLUMN);

    $lineIdString = implode(',', $lineIds);

    /* ================= WAIVER ENTRY INSERT ================= */

    $waiverStmt = $pdo->prepare("INSERT INTO accounts_waiver_entry
        (
            user_id,
            line,
            branch,
            coll_mode,
            no_of_bills,
            waiver_amount,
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
            :waiver_amount,
            :user_id,
            NOW()
        )
    ");

    $waiverStmt->execute([
        ':userid'        => $userid,
        ':line'          => $lineIdString,
        ':branch'        => $branchIdString,
        ':cash_type'     => $cash_type,
        ':no_of_bills'   => $no_of_bills,
        ':waiver_amount' => $collected_amnt,
        ':user_id'       => $user_id
    ]);


    /* ================= GENERATE INVOICE NUMBER ================= */

    $stmt = $pdo->query("SELECT invoice_id FROM expenses WHERE invoice_id != '' ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($last) {

        $prefix = substr($last['invoice_id'], 0, 4);
        $number = substr($last['invoice_id'], 4, 3);

        $invoice_no_final = $prefix .
            str_pad($number + 1, 3, '0', STR_PAD_LEFT);
    } else {

        $invoice_no_final = date('ym') . "001";
    }

    /* ================= EXPENSE ENTRY INSERT ================= */

    $insertStmt = $pdo->prepare("INSERT INTO expenses
        (
            coll_mode,
            bank_id,
            invoice_id,
            branch,
            expenses_category,
            description,
            amount,
            trans_id,
            history_id,
            insert_login_id,
            created_on
        )
        VALUES
        (
            :cash_type,
            0,
            :invoice_id,
            :branch_id,
            17,
            'Waiver Amount',
            :amount,
            '',
            0,
            :user_id,
            NOW()
        )
    ");

    $insertStmt->execute([
        ':cash_type'  => $cash_type,
        ':invoice_id' => $invoice_no_final,
        ':branch_id'  => $branchIdString,
        ':amount'     => $collected_amnt,
        ':user_id'    => $user_id
    ]);

    /* ================= COMMIT TRANSACTION ================= */

    $pdo->commit();

    $result = 1;
} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Waiver Entry Error: " . $e->getMessage());

    $result = 2;
}

echo json_encode($result);

$pdo = null;
