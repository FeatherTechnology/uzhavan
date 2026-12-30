<?php
session_start();

$userid = $_SESSION['user_id'];
require '../../ajaxconfig.php';
$cus_id = $_POST['cus_id'] ?? '';
$closed_Sts = $_POST['closed_Sts'] ?? '';

// Get the latest cus_profile_id for this customer
$stmt = $pdo->prepare("SELECT cus_profile_id FROM customer_status WHERE cus_id = :cus_id and status >=10  ORDER BY closed_date DESC, cus_profile_id DESC LIMIT 1");
$stmt->execute([':cus_id' => $cus_id]);
$latest = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$latest) {
    echo "Error: No closed status found for this customer";
    exit;
}
$cus_profile_id = $latest['cus_profile_id'];
// Update only the latest customer entry
$update = $pdo->prepare("UPDATE customer_status SET sub_status = :closed_sts,closed_consider_sts = '',screen =2,closed_updated_id = :update_login_id,closed_updated_date = NOW() WHERE cus_profile_id = :cus_profile_id AND cus_id = :cus_id");
$sql = $update->execute([  ':closed_sts' => $closed_Sts,':update_login_id' => $userid,':cus_profile_id' => $cus_profile_id,':cus_id' => $cus_id]);
echo $sql ? 'Closed Status Updated Successfully': 'Error While Update';
$connect = null;
?>