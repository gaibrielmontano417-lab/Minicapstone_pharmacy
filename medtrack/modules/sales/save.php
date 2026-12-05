
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$medicine_id = (int) ($_POST["medicine_id"] ?? 0);
$quantity = (int) ($_POST["quantity"] ?? 0);

if ($medicine_id <= 0 || $quantity <= 0) {
    die("Invalid sale information.");
}

try {

    $pdo->beginTransaction();

    // Get medicine price
    $medicine_stmt = $pdo->prepare(
        "SELECT medicine_id, unit_price
         FROM medicines
         WHERE medicine_id = ?"
    );

    $medicine_stmt->execute([$medicine_id]);
    $medicine = $medicine_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$medicine) {
        throw new Exception("Medicine not found.");
    }

    $unit_price = (float) $medicine["unit_price"];

    // Get available batches using FEFO
    $batch_stmt = $pdo->prepare(
        "SELECT batch_id, quantity
         FROM stock_batches
         WHERE medicine_id = ?
         AND quantity > 0
         AND expiry_date >= CURDATE()
         ORDER BY expiry_date ASC, batch_id ASC
         FOR UPDATE"
    );

    $batch_stmt->execute([$medicine_id]);
    $batches = $batch_stmt->fetchAll(PDO::FETCH_ASSOC);

    $available = 0;

    foreach ($batches as $batch) {
        $available += (int) $batch["quantity"];
    }

    if ($available < $quantity) {
        throw new Exception(
            "Insufficient stock. Available quantity: " . $available
        );
    }

    // Create sale record
    $sale_stmt = $pdo->prepare(
        "INSERT INTO sales (user_id, sale_datetime, total_amount)
         VALUES (?, NOW(), 0)"
    );

    $sale_stmt->execute([
        $_SESSION["user_id"]
    ]);

    $sale_id = $pdo->lastInsertId();

    $remaining = $quantity;
    $total_amount = 0;

    // Deduct stock from earliest-expiring batches first
    foreach ($batches as $batch) {

        if ($remaining <= 0) {
            break;
        }

        $deduct = min(
            $remaining,
            (int) $batch["quantity"]
        );

        $subtotal = $deduct * $unit_price;

        $item_stmt = $pdo->prepare(
            "INSERT INTO sale_items
             (sale_id, medicine_id, batch_id, quantity, unit_price)
             VALUES (?, ?, ?, ?, ?)"
        );

        $item_stmt->execute([
            $sale_id,
            $medicine_id,
            $batch["batch_id"],
            $deduct,
            $unit_price
        ]);

        $update_stock = $pdo->prepare(
            "UPDATE stock_batches
             SET quantity = quantity - ?
             WHERE batch_id = ?"
        );

        $update_stock->execute([
            $deduct,
            $batch["batch_id"]
        ]);

        $remaining -= $deduct;
        $total_amount += $subtotal;
    }

    // Update total sale amount
    $total_stmt = $pdo->prepare(
        "UPDATE sales
         SET total_amount = ?
         WHERE sale_id = ?"
    );

    $total_stmt->execute([
        $total_amount,
        $sale_id
    ]);

    $pdo->commit();

    header("Location: index.php?success=sale");
    exit;

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die("Sale failed: " . htmlspecialchars($e->getMessage()));
}

?>
