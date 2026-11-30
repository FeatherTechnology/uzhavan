<?php
require '../../ajaxconfig.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT bc.id, bc.branch_name FROM branch_creation bc
        INNER JOIN users u ON FIND_IN_SET(bc.id, u.branch) > 0
        WHERE u.id = :user_id
        ORDER BY bc.branch_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $user_id]);

$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($result);
