
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

// Date range filter
$start_date = $_GET["start_date"] ?? date("Y-m-01");
$end_date = $_GET["end_date"] ?? date("Y-m-d");

if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date) ||
    $start_date > $end_date ||
    !checkdate(
        (int) substr($start_date, 5, 2),
        (int) substr($start_date, 8, 2),
        (int) substr($start_date, 0, 4)
    ) ||
    !checkdate(
        (int) substr($end_date, 5, 2),
        (int) substr($end_date, 8, 2),
        (int) substr($end_date, 0, 4)
    )
) {
    $start_date = date("Y-m-01");
    $end_date = date("Y-m-d");
}

// Filtered sales summary
$range_stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS transactions,
        COALESCE(SUM(total_amount), 0) AS revenue
    FROM sales
    WHERE status = 'completed'
    AND sale_datetime >= ?
    AND sale_datetime < DATE_ADD(?, INTERVAL 1 DAY)
");

$range_stmt->execute([$start_date, $end_date]);
$range_sales = $range_stmt->fetch(PDO::FETCH_ASSOC);

// Today's sales
$daily_stmt = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM sales
    WHERE status = 'completed'
    AND sale_datetime >= CURDATE()
    AND sale_datetime < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
");

$daily_sales = $daily_stmt->fetchColumn();

// Weekly sales
$weekly_stmt = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM sales
    WHERE status = 'completed'
    AND YEARWEEK(sale_datetime, 1) = YEARWEEK(CURDATE(), 1)
");

$weekly_sales = $weekly_stmt->fetchColumn();

// Monthly sales
$monthly_stmt = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM sales
    WHERE status = 'completed'
    AND YEAR(sale_datetime) = YEAR(CURDATE())
    AND MONTH(sale_datetime) = MONTH(CURDATE())
");

$monthly_sales = $monthly_stmt->fetchColumn();

// Sales trend for selected date range
$trend_stmt = $pdo->prepare("
    SELECT
        DATE(sale_datetime) AS sale_date,
        SUM(total_amount) AS daily_revenue
    FROM sales
    WHERE status = 'completed'
    AND sale_datetime >= ?
    AND sale_datetime < DATE_ADD(?, INTERVAL 1 DAY)
    GROUP BY DATE(sale_datetime)
    ORDER BY sale_date ASC
");

$trend_stmt->execute([$start_date, $end_date]);
$sales_trend = $trend_stmt->fetchAll(PDO::FETCH_ASSOC);

// Category sales performance
$category_stmt = $pdo->prepare("
    SELECT
        c.category_name,
        COALESCE(SUM(
            CASE
                WHEN s.sale_id IS NOT NULL THEN si.quantity
                ELSE 0
            END
        ), 0) AS units_sold,

        COALESCE(SUM(
            CASE
                WHEN s.sale_id IS NOT NULL
                THEN si.quantity * si.unit_price
                ELSE 0
            END
        ), 0) AS total_revenue

    FROM categories c

    LEFT JOIN medicines m
        ON c.category_id = m.category_id

    LEFT JOIN sale_items si
        ON m.medicine_id = si.medicine_id

    LEFT JOIN sales s
        ON si.sale_id = s.sale_id
        AND s.status = 'completed'
        AND s.sale_datetime >= ?
        AND s.sale_datetime < DATE_ADD(?, INTERVAL 1 DAY)

    GROUP BY c.category_id, c.category_name
    ORDER BY total_revenue DESC
");

$category_stmt->execute([$start_date, $end_date]);
$category_sales = $category_stmt->fetchAll(PDO::FETCH_ASSOC);

// Best-selling medicines
$best_stmt = $pdo->prepare("
    SELECT
        m.medicine_name,
        SUM(si.quantity) AS total_sold

    FROM sale_items si

    JOIN medicines m
        ON si.medicine_id = m.medicine_id

    JOIN sales s
        ON si.sale_id = s.sale_id

    WHERE s.status = 'completed'
    AND s.sale_datetime >= ?
    AND s.sale_datetime < DATE_ADD(?, INTERVAL 1 DAY)

    GROUP BY m.medicine_id, m.medicine_name
    ORDER BY total_sold DESC
    LIMIT 5
");

$best_stmt->execute([$start_date, $end_date]);
$best_sellers = $best_stmt->fetchAll(PDO::FETCH_ASSOC);

// Slow-moving medicines
$slow_stmt = $pdo->prepare("
    SELECT
        m.medicine_name,

        COALESCE(SUM(
            CASE
                WHEN s.sale_id IS NOT NULL THEN si.quantity
                ELSE 0
            END
        ), 0) AS total_sold

    FROM medicines m

    LEFT JOIN sale_items si
        ON m.medicine_id = si.medicine_id

    LEFT JOIN sales s
        ON si.sale_id = s.sale_id
        AND s.status = 'completed'
        AND s.sale_datetime >= ?
        AND s.sale_datetime < DATE_ADD(?, INTERVAL 1 DAY)

    GROUP BY m.medicine_id, m.medicine_name
    ORDER BY total_sold ASC, m.medicine_name ASC
    LIMIT 5
");

$slow_stmt->execute([$start_date, $end_date]);
$slow_movers = $slow_stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare chart data
$chart_labels = [];
$chart_values = [];

foreach ($sales_trend as $trend) {

    $chart_labels[] = date(
        "M d",
        strtotime($trend["sale_date"])
    );

    $chart_values[] = (float) $trend["daily_revenue"];
}

require_once "../../includes/header.php";
require_once "../../includes/sidebar.php";

?>

<h1 class="page-title">Sales Analytics</h1>

<p class="page-description">
    Monitor sales performance, medicine trends, and category revenue.
</p>

<!-- Date Filter -->
<div class="card">

    <h2>Filter Sales by Date</h2>

    <form method="GET" action="index.php">

        <label>Start Date</label><br>

        <input
            type="date"
            name="start_date"
            value="<?php echo htmlspecialchars($start_date); ?>"
            required
        >

        <br><br>

        <label>End Date</label><br>

        <input
            type="date"
            name="end_date"
            value="<?php echo htmlspecialchars($end_date); ?>"
            required
        >

        <br><br>

        <button type="submit">Apply Filter</button>

        <a href="index.php">Reset</a>

    </form>

</div>

<!-- Filtered Summary -->
<div class="dashboard-cards">

    <div class="card">
        <h3>Filtered Revenue</h3>

        <h2>
            ₱<?php echo number_format($range_sales["revenue"], 2); ?>
        </h2>

        <p>
            <?php echo date("M d, Y", strtotime($start_date)); ?>
            to
            <?php echo date("M d, Y", strtotime($end_date)); ?>
        </p>
    </div>

    <div class="card">
        <h3>Filtered Transactions</h3>

        <h2>
            <?php echo $range_sales["transactions"]; ?>
        </h2>

        <p>Transactions within selected dates</p>
    </div>

</div>

<!-- Daily Weekly Monthly Summary -->
<div class="dashboard-cards">

    <div class="card">
        <h3>Today's Sales</h3>
        <h2>₱<?php echo number_format($daily_sales, 2); ?></h2>
    </div>

    <div class="card">
        <h3>This Week</h3>
        <h2>₱<?php echo number_format($weekly_sales, 2); ?></h2>
    </div>

    <div class="card">
        <h3>This Month</h3>
        <h2>₱<?php echo number_format($monthly_sales, 2); ?></h2>
    </div>

</div>

<!-- Sales Trend Chart -->
<div class="card">

    <h2>Sales Trend</h2>

    <p>Daily revenue within the selected date range.</p>

    <?php if (count($sales_trend) > 0): ?>

        <canvas id="salesTrendChart" height="100"></canvas>

    <?php else: ?>

        <p>No sales data available for this date range.</p>

    <?php endif; ?>

</div>

<!-- Category Performance -->
<div class="card">

    <h2>Category Sales Performance</h2>

    <table>

        <thead>
            <tr>
                <th>Category</th>
                <th>Units Sold</th>
                <th>Total Revenue</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($category_sales as $category): ?>

                <tr>
                    <td>
                        <?php echo htmlspecialchars($category["category_name"]); ?>
                    </td>

                    <td>
                        <?php echo $category["units_sold"]; ?>
                    </td>

                    <td>
                        ₱<?php echo number_format($category["total_revenue"], 2); ?>
                    </td>
                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

</div>

<!-- Best Sellers -->
<div class="card">

    <h2>Best-Selling Medicines</h2>

    <table>

        <thead>
            <tr>
                <th>Medicine</th>
                <th>Quantity Sold</th>
            </tr>
        </thead>

        <tbody>

            <?php if (count($best_sellers) > 0): ?>

                <?php foreach ($best_sellers as $medicine): ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($medicine["medicine_name"]); ?>
                        </td>

                        <td>
                            <?php echo $medicine["total_sold"]; ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="2">No sales recorded in this period.</td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>

<!-- Slow Movers -->
<div class="card">

    <h2>Slow-Moving Medicines</h2>

    <p>Medicines with the lowest recorded sales in the selected period.</p>

    <table>

        <thead>
            <tr>
                <th>Medicine</th>
                <th>Quantity Sold</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($slow_movers as $medicine): ?>

                <tr>
                    <td>
                        <?php echo htmlspecialchars($medicine["medicine_name"]); ?>
                    </td>

                    <td>
                        <?php echo $medicine["total_sold"]; ?>
                    </td>
                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

const chartLabels = <?php echo json_encode($chart_labels); ?>;
const chartValues = <?php echo json_encode($chart_values); ?>;

const chartCanvas = document.getElementById("salesTrendChart");

if (chartCanvas) {

    new Chart(chartCanvas, {
        type: "line",

        data: {
            labels: chartLabels,

            datasets: [{
                label: "Daily Revenue (₱)",
                data: chartValues,
                borderWidth: 2,
                tension: 0.3,
                fill: false
            }]
        },

        options: {
            responsive: true,

            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

}

</script>

<?php require_once "../../includes/footer.php"; ?>
