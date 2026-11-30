
<?php

require "../../ajaxconfig.php";
@session_start();

$user_id = $_SESSION['user_id'] ?? '';

$cus_sts_tableid = $_POST['cus_sts_id'] ?? '';
$cus_sts = $_POST['cus_sts'] ?? '';
$is_approval = $_POST['is_approval'] ?? 0;

$result = 1; // Default: Failed

if ($user_id != '' && $cus_sts_tableid != '' && $cus_sts != '') {

    if ($is_approval == 1) {

        // Approval Screen
        $sql = "UPDATE `customer_status`
                SET `approved_date` = NOW(),
                    `approved_login_id` = :user_id,
                    `status` = :cus_sts,
                    `update_login_id` = :user_id,
                    `updated_on` = NOW()
                WHERE `id` = :id";

    } else {

        // Other Screens
        $sql = "UPDATE `customer_status`
                SET `status` = :cus_sts,
                    `update_login_id` = :user_id,
                    `updated_on` = NOW()
                WHERE `id` = :id";
    }

    $stmt = $pdo->prepare($sql);

    if ($stmt->execute([
        ':user_id' => $user_id,
        ':cus_sts' => $cus_sts,
        ':id' => $cus_sts_tableid
    ])) {
        $result = 0; // Success
    }
}

$pdo = null; // Close Connection

echo json_encode($result);
?>
