
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$medicine_id = (int) ($_POST["medicine_id"] ?? 0);
$medicine_name = trim($_POST["medicine_name"] ?? "");
$brand = trim($_POST["brand"] ?? "");
$category_id = (int) ($_POST["category_id"] ?? 0);
$unit_price = (float) ($_POST["unit_price"] ?? 0);
$reorder_point = (int) ($_POST["reorder_point"] ?? 0);

if (
    $medicine_id <= 0 ||
    $medicine_name === "" ||
    $category_id <= 0 ||
    $unit_price < 0 ||
    $reorder_point < 0
) {
    die("Invalid medicine information.");
}

$sql = "UPDATE medicines
        SET medicine_name = ?,
            brand = ?,
            category_id = ?,
            unit_price = ?,
            reorder_point = ?
        WHERE medicine_id = ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $medicine_name,
    $brand,
    $category_id,
    $unit_price,
    $reorder_point,
    $medicine_id
]);

header("Location: index.php?success=updated");
exit;

?>
