<?php
include('../../ajaxconfig.php');

$response = array();
$current_page = $_POST['current_page'] ?? '';

if ($current_page != '') {
    $stmt = $pdo->prepare("SELECT sub_menu FROM sub_menu_list WHERE link = :current_page LIMIT 1");

    $stmt->execute([':current_page' => $current_page]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $response['sub_menu'] = $row['sub_menu'];
    }
}

$pdo = null;

echo json_encode($response);
