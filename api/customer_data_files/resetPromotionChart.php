
<?php
include('../../ajaxconfig.php');

$cus_id = $_POST['cus_id'] ?? '';
$promo_id = $_POST['promo_id'] ?? '';

$promo_arr = [
    '1' => 'Direct',
    '2' => 'Mobile'
];

$follow_arr = [
    '1' => 'Field',
    '2' => 'Telecalling'
];

$sql = null;

if (!empty($cus_id)) {
    $stmt = $pdo->prepare("SELECT a.*, b.user_name, r.role
        FROM promotion_customer a
        JOIN users b ON a.insert_login_id = b.id
        JOIN role r ON r.id = b.role
        WHERE a.cus_id = :cus_id
        ORDER BY a.id DESC");

    $stmt->execute([':cus_id' => $cus_id]);
    $sql = $stmt;

} elseif (!empty($promo_id)) {
    $stmt = $pdo->prepare("SELECT a.*, b.user_name, r.role
        FROM new_cus_promo a
        JOIN users b ON a.insert_login_id = b.id
        JOIN role r ON r.id = b.role
        WHERE a.promo_id = :promo_id
        ORDER BY a.id DESC");

    $stmt->execute([':promo_id' => $promo_id]);
    $sql = $stmt;
}
?>

<table class="table custom-table" id="promo_chart">
    <thead>
        <tr>
            <th>Date</th>
            <th>Promotion Type</th>
            <th>Status</th>
            <th>Label</th>
            <th>Remark</th>
            <th>User Type</th>
            <th>User</th>
            <th>Follow Date</th>
            <th>Followup Type</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($sql) {
            while ($row = $sql->fetch(PDO::FETCH_ASSOC)) { ?>
                <tr>
                    <td>
                        <?= !empty($row['created_on']) ? date('d-m-Y', strtotime($row['created_on'])) : ''; ?>
                    </td>
                    <td>
                        <?= $promo_arr[$row['promo_type']] ?? ''; ?>
                    </td>
                    <td><?= htmlspecialchars($row['status'] ?? ''); ?></td>
                    <td><?= htmlspecialchars($row['label'] ?? ''); ?></td>
                    <td><?= htmlspecialchars($row['remark'] ?? ''); ?></td>
                    <td><?= htmlspecialchars($row['role'] ?? ''); ?></td>
                    <td><?= htmlspecialchars($row['user_name'] ?? ''); ?></td>
                    <td>
                        <?= !empty($row['follow_date']) ? date('d-m-Y', strtotime($row['follow_date'])) : ''; ?>
                    </td>
                    <td>
                        <?= !empty($row['followup_type']) ? ($follow_arr[$row['followup_type']] ?? '') : ''; ?>
                    </td>
                </tr>
        <?php }
        } ?>
    </tbody>
</table>

<script>
    $('#promo_chart').DataTable({
        processing: true,
        iDisplayLength: 5,
        lengthMenu: [
            [10, 25, 50, -1],
            [10, 25, 50, "All"]
        ],
        dom: 'lBfrtip',
        buttons: [
            {
                extend: 'excel'
            },
            {
                extend: 'colvis',
                collectionLayout: 'fixed four-column'
            }
        ]
    });
</script>

<style>
    @media (max-width: 598px) {
        #promoChartDiv {
            overflow: auto;
        }
    }
</style>

<?php
$pdo = null;
?>
