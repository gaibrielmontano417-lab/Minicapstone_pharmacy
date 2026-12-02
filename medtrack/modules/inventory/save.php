
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: add.php");
    exit;
}

$medicine_name = trim($_POST["medicine_name"] ?? "");
$brand = trim($_POST["brand"] ?? "");
$category_id = (int) ($_POST["category_id"] ?? 0);
$unit_price = (float) ($_POST["unit_price"] ?? 0);
$reorder_point = (int) ($_POST["reorder_point"] ?? 10);

if (
    $medicine_name === "" ||
    $category_id <= 0 ||
    $unit_price < 0 ||
    $reorder_point < 0
) {
    die("Invalid medicine information.");
}

$sql = "INSERT INTO medicines
        (medicine_name, brand, category_id, unit_price, reorder_point)
        VALUES (?, ?, ?, ?, ?)";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $medicine_name,
    $brand,
    $category_id,
    $unit_price,
    $reorder_point
]);

header("Location: index.php?success=added");
exit;

?>
