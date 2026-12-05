
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$batch_id = (int) ($_POST["batch_id"] ?? 0);
$medicine_id = (int) ($_POST["medicine_id"] ?? 0);
$batch_no = trim($_POST["batch_no"] ?? "");
$quantity = (int) ($_POST["quantity"] ?? 0);
$expiry_date = $_POST["expiry_date"] ?? "";

$date_check = DateTime::createFromFormat("Y-m-d", $expiry_date);
$valid_date = $date_check &&
              $date_check->format("Y-m-d") === $expiry_date;

if (
    $batch_id <= 0 ||
    $medicine_id <= 0 ||
    $batch_no === "" ||
    $quantity <= 0 ||
    !$valid_date
) {
    die("Invalid batch information.");
}

$check = $pdo->prepare(
    "SELECT medicine_id FROM medicines WHERE medicine_id = ?"
);
$check->execute([$medicine_id]);

if (!$check->fetch()) {
    die("Selected medicine does not exist.");
}

$check_batch = $pdo->prepare(
    "SELECT batch_id FROM stock_batches WHERE batch_id = ?"
);
$check_batch->execute([$batch_id]);

if (!$check_batch->fetch()) {
    die("Stock batch not found.");
}

$sql = "UPDATE stock_batches
        SET medicine_id = ?,
            batch_no = ?,
            quantity = ?,
            expiry_date = ?
        WHERE batch_id = ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $medicine_id,
    $batch_no,
    $quantity,
    $expiry_date,
    $batch_id
]);

header("Location: index.php?success=updated");
exit;

?>
