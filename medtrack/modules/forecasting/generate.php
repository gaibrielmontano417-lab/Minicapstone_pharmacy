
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
        SELECT medicine_id, medicine_name
        FROM medicines
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Get completed sales from the last 7 days
    $salesQuery = $pdo->prepare("
        SELECT COALESCE(SUM(si.quantity), 0)
        FROM sale_items si
        INNER JOIN sales s ON si.sale_id = s.sale_id
        WHERE si.medicine_id = ?
        AND s.status = 'completed'
        AND s.sale_datetime >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        AND s.sale_datetime < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
    ");

    // Set the next 7-day forecast period
    $periodStart = date("Y-m-d", strtotime("+1 day"));
    $periodEnd = date("Y-m-d", strtotime("+7 days"));

    // Remove previous forecasts for the same period
    $deleteForecast = $pdo->prepare("
        DELETE FROM forecasts
        WHERE period_start = ?
        AND period_end = ?
        AND period_type = 'weekly'
    ");

    $deleteForecast->execute([
        $periodStart,
        $periodEnd
    ]);

    // Insert new forecasts
    $insertForecast = $pdo->prepare("
        INSERT INTO forecasts
        (medicine_id, period_start, period_end, forecast_qty, method, period_type)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($medicines as $medicine) {

        $salesQuery->execute([
            $medicine["medicine_id"]
        ]);

        $totalSales = (int) $salesQuery->fetchColumn();

        // Calculate average daily sales
        $averageDailySales = $totalSales / 7;

        // Predict demand for the next 7 days
        $predictedDemand = (int) ceil($averageDailySales * 7);

        $insertForecast->execute([
            $medicine["medicine_id"],
            $periodStart,
            $periodEnd,
            $predictedDemand,
            "7-Day Moving Average",
            "weekly"
        ]);
    }

    $pdo->commit();

    header("Location: index.php?success=1");
    exit;

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die("Forecast generation failed: " . $e->getMessage());
}
?>
