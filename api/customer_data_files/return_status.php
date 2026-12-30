<?php
session_start();
$user_id = $_SESSION['user_id'];
include("../../ajaxconfig.php");
try {

    $cus_id = $_POST['cus_id'] ?? '';
    $cp_id = $_POST['cus_profile_id'] ?? '';
    if (empty($cus_id) || empty($cp_id)) {
        echo json_encode([
            'status' => 0,
            'message' => 'Invalid customer or Profile ID'
        ]);
        exit;
    }

    $stmt = $pdo->prepare(" UPDATE customer_status SET return_sts = 1 WHERE cus_profile_id = ? AND cus_id = ?");
    $stmt->execute([ $cp_id,$cus_id]);
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'status' => 1,
            'message' => 'Customer returned successfully'
        ]);
    } else {
        echo json_encode([
            'status' => 0,
            'message' => 'Profile not found or already returned'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'status' => 0,
        'message' => $e->getMessage()
    ]);
}

$pdo = null;
?>