
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: add_batch.php");
    exit;
}

$medicine_id = (int) ($_POST["medicine_id"] ?? 0);
$batch_no = trim($_POST["batch_no"] ?? "");
$quantity = (int) ($_POST["quantity"] ?? 0);
$expiry_date = $_POST["expiry_date"] ?? "";

$date_check = DateTime::createFromFormat("Y-m-d", $expiry_date);
$valid_date = $date_check &&
              $date_check->format("Y-m-d") === $expiry_date;

if (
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

$sql = "INSERT INTO stock_batches
        (medicine_id, batch_no, quantity, expiry_date)
        VALUES (?, ?, ?, ?)";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $medicine_id,
    $batch_no,
    $quantity,
    $expiry_date
]);

header("Location: index.php?success=added");
exit;

?>
