
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

// Get saved forecasts
$stmt = $pdo->query("
    SELECT
        f.forecast_id,
        m.medicine_name,
        f.period_start,
        f.period_end,
        f.forecast_qty,
        f.method,
        f.period_type
    FROM forecasts f
    INNER JOIN medicines m
        ON f.medicine_id = m.medicine_id
    ORDER BY f.period_start DESC, m.medicine_name ASC
");

$forecasts = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once "../../includes/header.php";
require_once "../../includes/sidebar.php";

?>

<h1>Demand Forecasting</h1>
<p>Estimate future medicine demand based on previous sales.</p>

<?php if (isset($_GET["success"])): ?>
    <div class="card">
        <p style="color: green;">
            Forecast successfully generated!
        </p>
    </div>
<?php endif; ?>

<div class="card">
    <h2>Forecast Overview</h2>
    <p>
        This module uses the 7-day moving average method
        to estimate future medicine demand.
    </p>

    <form action="generate.php" method="POST">
        <button type="submit" class="btn">
            Generate Forecast
        </button>
    </form>
</div>

<div class="card">
    <h2>Medicine Demand Forecast</h2>

    <?php if (count($forecasts) > 0): ?>

        <table>
            <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Forecast Start</th>
                    <th>Forecast End</th>
                    <th>Predicted Demand</th>
                    <th>Method</th>
                    <th>Period</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($forecasts as $forecast): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($forecast["medicine_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($forecast["period_start"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($forecast["period_end"]); ?>
                        </td>

                        <td>
                            <?php echo number_format((float)$forecast["forecast_qty"], 2); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($forecast["method"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars(ucfirst($forecast["period_type"])); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php else: ?>

        <p>No forecasts available yet. Click Generate Forecast to begin.</p>

    <?php endif; ?>
</div>

<?php require_once "../../includes/footer.php"; ?>
