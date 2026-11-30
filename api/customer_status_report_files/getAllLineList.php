<?php
require '../../ajaxconfig.php';

session_start();
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
        echo json_encode([]);
        exit;
}

$sql = "SELECT DISTINCT ln.id, ln.linename FROM line_name_creation ln
        INNER JOIN users u ON FIND_IN_SET(ln.id, u.line) > 0
        WHERE u.id = :user_id AND ln.status = 1
        ORDER BY ln.linename ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $user_id]);

$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($result);
