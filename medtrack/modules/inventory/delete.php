
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$medicine_id = (int) ($_POST["medicine_id"] ?? 0);

if ($medicine_id <= 0) {
    die("Invalid medicine ID.");
}

// Check if the medicine has existing stock batches or sales records.

$check = $pdo->prepare(
    "SELECT
        (SELECT COUNT(*) FROM stock_batches WHERE medicine_id = ?) +
        (SELECT COUNT(*) FROM sale_items WHERE medicine_id = ?)
        AS total_records"
);

$check->execute([$medicine_id, $medicine_id]);

$result = $check->fetch(PDO::FETCH_ASSOC);

if ($result["total_records"] > 0) {
    die("This medicine cannot be deleted because it already has stock or sales records.");
}

// Delete the medicine if it has no related records.

$stmt = $pdo->prepare(
    "DELETE FROM medicines WHERE medicine_id = ?"
);

$stmt->execute([$medicine_id]);

header("Location: index.php?success=deleted");
exit;

?>
