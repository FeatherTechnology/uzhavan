
<?php
require '../../ajaxconfig.php';
@session_start();

$cus_id             = $_POST['cus_id'] ?? '';
$bank_name          = $_POST['bank_name'] ?? '';
$branch_name        = $_POST['branch_name'] ?? '';
$acc_holder_name    = $_POST['acc_holder_name'] ?? '';
$acc_number         = $_POST['acc_number'] ?? '';
$ifsc_code          = $_POST['ifsc_code'] ?? '';
$bank_id            = $_POST['bank_id'] ?? '';
$user_id            = $_SESSION['user_id'] ?? '';
$cus_profile_id     = $_POST['cus_profile_id'] ?? '';

// Existing uploaded file name
$pic = $_POST['bnk_upload'] ?? '';

// File Upload
if (
    isset($_FILES['bank_upload']) &&
    !empty($_FILES['bank_upload']['name'])
) {

    $path = "../../uploads/loan_entry/bank_info/";

    // Create directory if not exists
    if (!is_dir($path)) {
        mkdir($path, 0777, true);
    }

    $original_name = $_FILES['bank_upload']['name'];

    $pic_temp = $_FILES['bank_upload']['tmp_name'];

    $fileExtension = pathinfo(
        $original_name,
        PATHINFO_EXTENSION
    );

    $pic = uniqid() . '.' . $fileExtension;

    while (file_exists($path . $pic)) {
        $pic = uniqid() . '.' . $fileExtension;
    }

    // Move uploaded file
    if (!move_uploaded_file($pic_temp, $path . $pic)) {
        echo "File upload failed";
        exit;
    }
}

// UPDATE
if ($bank_id != '') {

    $sql = "UPDATE bank_info SET
                cus_id = :cus_id,
                cus_profile_id = :cus_profile_id,
                bank_name = :bank_name,
                branch_name = :branch_name,
                acc_holder_name = :acc_holder_name,
                acc_number = :acc_number,
                ifsc_code = :ifsc_code,
                upload = :upload,
                update_login_id = :user_id,
                updated_on = NOW()
            WHERE id = :bank_id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':cus_id' => $cus_id,
        ':cus_profile_id' => $cus_profile_id,
        ':bank_name' => $bank_name,
        ':branch_name' => $branch_name,
        ':acc_holder_name' => $acc_holder_name,
        ':acc_number' => $acc_number,
        ':ifsc_code' => $ifsc_code,
        ':upload' => $pic,
        ':user_id' => $user_id,
        ':bank_id' => $bank_id
    ]);

    $result = 0; // Update

} else {

    // INSERT
    $sql = "INSERT INTO bank_info (
                cus_id,
                cus_profile_id,
                bank_name,
                branch_name,
                acc_holder_name,
                acc_number,
                ifsc_code,
                upload,
                insert_login_id,
                created_on
            ) VALUES (
                :cus_id,
                :cus_profile_id,
                :bank_name,
                :branch_name,
                :acc_holder_name,
                :acc_number,
                :ifsc_code,
                :upload,
                :user_id,
                NOW()
            )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':cus_id' => $cus_id,
        ':cus_profile_id' => $cus_profile_id,
        ':bank_name' => $bank_name,
        ':branch_name' => $branch_name,
        ':acc_holder_name' => $acc_holder_name,
        ':acc_number' => $acc_number,
        ':ifsc_code' => $ifsc_code,
        ':upload' => $pic,
        ':user_id' => $user_id
    ]);

    $result = 1; // Insert

}


// Return result
echo json_encode($result);

?>
