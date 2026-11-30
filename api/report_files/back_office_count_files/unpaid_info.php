<?php
include '../../../ajaxconfig.php';

header('Content-Type: application/json');

$unpaid_cus_profile_ids = $_POST['unpaid_cus_profile_ids'] ?? '';
$from_date = $_POST['from_date'] ?? '';
$to_date = $_POST['to_date'] ?? '';

if (empty($unpaid_cus_profile_ids)) {
    echo json_encode([]);
    exit;
}

$cus_profile_id_list = array_filter(
    array_map('intval', explode(',', $unpaid_cus_profile_ids))
);

if (empty($cus_profile_id_list)) {
    echo json_encode([]);
    exit;
}

$placeholders = implode(',', array_fill(0, count($cus_profile_id_list), '?'));

$query = "SELECT 
        lelc.cus_profile_id,
        lelc.loan_id,
        cp.cus_id,
        cp.aadhar_num,
        cp.cus_name,

        CASE 
            WHEN cs.last_paid_date = 1 THEN '1-10'
            WHEN cs.last_paid_date = 2 THEN '11-15'
            WHEN cs.last_paid_date = 3 THEN '16-20'
            WHEN cs.last_paid_date = 4 THEN '21-25'
            WHEN cs.last_paid_date = 5 THEN '26-30'
            ELSE ''
        END AS last_paid_date,

        COALESCE(
            CASE 
                WHEN priority_com.follow_status = 1 THEN 
                    CASE priority_com.follow_type
                        WHEN 2 THEN 'Mobile - Commitment'
                        WHEN 1 THEN 'Direct - Commitment'
                    END

                WHEN priority_com.follow_status IN (2,3,4,5,6,7) THEN 
                    CASE priority_com.follow_type
                        WHEN 2 THEN 'Mobile - Unavailable'
                        WHEN 1 THEN 'Direct - Unavailable'
                    END

                WHEN priority_com.follow_status = 8 THEN 
                    CASE priority_com.follow_type
                        WHEN 2 THEN 'Mobile - Paid'
                        WHEN 1 THEN 'Direct - Paid'
                    END
            END,

            CASE 
                WHEN coll.cus_profile_id IS NOT NULL 
                THEN 'Paid (Collection)' 
            END,

            'To Follow'
        ) AS status

    FROM loan_entry_loan_calculation lelc

    INNER JOIN customer_profile cp 
        ON lelc.cus_profile_id = cp.id

    JOIN customer_status cs 
        ON lelc.cus_profile_id = cs.cus_profile_id

    LEFT JOIN (
        SELECT 
            com.cus_profile_id,
            com.follow_type,
            com.follow_status,

            ROW_NUMBER() OVER (
                PARTITION BY com.cus_profile_id 
                ORDER BY 
                    FIELD(com.follow_status, 1, 2,3,4,5,6,7,8),
                    com.created_date DESC
            ) AS rn

        FROM commitment com

        WHERE com.created_date BETWEEN ? AND ?

    ) priority_com 
        ON lelc.cus_profile_id = priority_com.cus_profile_id 
        AND priority_com.rn = 1

    LEFT JOIN collection coll 
        ON lelc.cus_profile_id = coll.cus_profile_id 
        AND DATE(coll.coll_date) BETWEEN ? AND ?
        AND coll.due_amt_track > 0

    WHERE lelc.cus_profile_id IN ($placeholders)

    ORDER BY 
        CASE status 
            WHEN 'Mobile - Commitment' THEN 1
            WHEN 'Direct - Commitment' THEN 2
            WHEN 'Mobile - Unavailable' THEN 3
            WHEN 'Direct - Unavailable' THEN 4
            WHEN 'Mobile - Paid' THEN 5
            WHEN 'Direct - Paid' THEN 5
            WHEN 'Paid (Collection)' THEN 6
            ELSE 7
        END,
        cp.cus_name
";

$stmt = $pdo->prepare($query);

$params = [
    $from_date . ' 00:00:00',
    $to_date . ' 23:59:59',
    $from_date,
    $to_date,
    ...$cus_profile_id_list
];

$stmt->execute($params);

$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format response for common DataTable
$data = [];

foreach ($records as $index => $result) {

    $data[] = [
        'sno' => $index + 1,
        'aadhar_num' => $result['aadhar_num'],
        'cus_id' => $result['cus_id'],
        'loan_id' => $result['loan_id'],
        'cus_name' => $result['cus_name'],
        'last_paid_date' => $result['last_paid_date'],
        'status' => $result['status']
    ];
}

echo json_encode($data);
?>