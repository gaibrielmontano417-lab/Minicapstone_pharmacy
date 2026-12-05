
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

try {

    $pdo->beginTransaction();

    // Get all registered medicines
    $medicines = $pdo->query("
        SELECT medicine_id, medicine_name, reorder_point
        FROM medicines
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Get current available stock
    $stockQuery = $pdo->prepare("
        SELECT COALESCE(SUM(quantity), 0)
        FROM stock_batches
        WHERE medicine_id = ?
        AND quantity > 0
        AND expiry_date >= CURDATE()
    ");

    // Get the latest weekly forecast
    $forecastQuery = $pdo->prepare("
        SELECT forecast_qty
        FROM forecasts
        WHERE medicine_id = ?
        AND period_type = 'weekly'
        AND period_end >= CURDATE()
        ORDER BY period_start DESC
        LIMIT 1
    ");

    // Clear previous recommendations
    $pdo->exec("DELETE FROM reorder_recommendations");

    // Prepare recommendation insertion
    $insertRecommendation = $pdo->prepare("
        INSERT INTO reorder_recommendations
        (medicine_id, current_stock, suggested_qty)
        VALUES (?, ?, ?)
    ");

    foreach ($medicines as $medicine) {

        // Calculate current stock
        $stockQuery->execute([
            $medicine["medicine_id"]
        ]);

        $currentStock = (int) $stockQuery->fetchColumn();

        // Get predicted demand
        $forecastQuery->execute([
            $medicine["medicine_id"]
        ]);

        $forecastDemand = (float) $forecastQuery->fetchColumn();

        // Calculate suggested reorder quantity
        $reorderPoint = (int) $medicine["reorder_point"];

        $suggestedQty = max(
            0,
            (int) ceil($reorderPoint + $forecastDemand - $currentStock)
        );

        // Save recommendation
        $insertRecommendation->execute([
            $medicine["medicine_id"],
            $currentStock,
            $suggestedQty
        ]);
    }

    $pdo->commit();

    header("Location: index.php?success=1");
    exit;

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die("Recommendation generation failed: " . $e->getMessage());
}
?>
