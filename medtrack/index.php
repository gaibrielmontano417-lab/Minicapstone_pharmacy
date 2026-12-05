
<?php

require_once "config/auth.php";
require_once "config/database.php";

// Total registered medicines
$total_medicines = $pdo->query("
    SELECT COUNT(*)
    FROM medicines
")->fetchColumn();

// Total available stock
$total_stock = $pdo->query("
    SELECT COALESCE(SUM(quantity), 0)
    FROM stock_batches
    WHERE quantity > 0
    AND expiry_date >= CURDATE()
")->fetchColumn();

// Today's sales revenue
$today_sales = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM sales
    WHERE DATE(sale_datetime) = CURDATE()
")->fetchColumn();

// Count low-stock medicines
$low_stock = $pdo->query("
    SELECT COUNT(*)
    FROM medicines m
    WHERE (
        SELECT COALESCE(SUM(sb.quantity), 0)
        FROM stock_batches sb
        WHERE sb.medicine_id = m.medicine_id
        AND sb.quantity > 0
        AND sb.expiry_date >= CURDATE()
    ) <= m.reorder_point
")->fetchColumn();

// Count expiring medicines
$expiring_count = $pdo->query("
    SELECT COUNT(DISTINCT medicine_id)
    FROM stock_batches
    WHERE quantity > 0
    AND expiry_date >= CURDATE()
    AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
")->fetchColumn();

// Get low-stock medicine details
$low_stock_items = $pdo->query("
    SELECT
        m.medicine_name,
        m.brand,
        m.reorder_point,
        (
            SELECT COALESCE(SUM(sb.quantity), 0)
            FROM stock_batches sb
            WHERE sb.medicine_id = m.medicine_id
            AND sb.quantity > 0
            AND sb.expiry_date >= CURDATE()
        ) AS current_stock
    FROM medicines m
    HAVING current_stock <= m.reorder_point
    ORDER BY current_stock ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Get expiring batches
$expiring_items = $pdo->query("
    SELECT
        m.medicine_name,
        sb.batch_no,
        sb.quantity,
        sb.expiry_date
    FROM stock_batches sb
    INNER JOIN medicines m
        ON sb.medicine_id = m.medicine_id
    WHERE sb.quantity > 0
    AND sb.expiry_date >= CURDATE()
    AND sb.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
    ORDER BY sb.expiry_date ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Get recent sales transactions
$recent_sales = $pdo->query("
    SELECT sale_id, sale_datetime, total_amount
    FROM sales
    ORDER BY sale_datetime DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

require_once "includes/header.php";
require_once "includes/sidebar.php";

?>

<h1 class="page-title">Dashboard</h1>

<p class="page-description">
    Welcome back, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    Here's your pharmacy overview.
</p>

<div class="dashboard-cards">

    <div class="card">
        <h3>Total Medicines</h3>
        <p><?php echo $total_medicines; ?></p>
    </div>

    <div class="card">
        <h3>Available Stock</h3>
        <p><?php echo number_format($total_stock); ?></p>
    </div>

    <div class="card">
        <h3>Today's Sales</h3>
        <p>₱<?php echo number_format($today_sales, 2); ?></p>
    </div>

    <div class="card">
        <h3>Low Stock Items</h3>
        <p style="color: #dc3545;">
            <?php echo $low_stock; ?>
        </p>
    </div>

    <div class="card">
        <h3>Expiring Medicines</h3>
        <p style="color: #e08a00;">
            <?php echo $expiring_count; ?>
        </p>
    </div>

</div>

<br><br>

<h2>Low Stock Alerts</h2>

<table>
    <thead>
        <tr>
            <th>Medicine</th>
            <th>Brand</th>
            <th>Current Stock</th>
            <th>Reorder Point</th>
            <th>Status</th>
        </tr>
    </thead>

    <tbody>

        <?php if (count($low_stock_items) > 0): ?>

            <?php foreach ($low_stock_items as $item): ?>

                <tr>
                    <td><?php echo htmlspecialchars($item["medicine_name"]); ?></td>

                    <td><?php echo htmlspecialchars($item["brand"]); ?></td>

                    <td><?php echo $item["current_stock"]; ?></td>

                    <td><?php echo $item["reorder_point"]; ?></td>

                    <td style="color: #dc3545;">
                        Low Stock
                    </td>
                </tr>

            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="5">No low-stock medicines.</td>
            </tr>

        <?php endif; ?>

    </tbody>
</table>

<br><br>

<h2>Expiring Soon</h2>

<table>
    <thead>
        <tr>
            <th>Medicine</th>
            <th>Batch Number</th>
            <th>Quantity</th>
            <th>Expiration Date</th>
        </tr>
    </thead>

    <tbody>

        <?php if (count($expiring_items) > 0): ?>

            <?php foreach ($expiring_items as $item): ?>

                <tr>
                    <td><?php echo htmlspecialchars($item["medicine_name"]); ?></td>

                    <td><?php echo htmlspecialchars($item["batch_no"]); ?></td>

                    <td><?php echo $item["quantity"]; ?></td>

                    <td style="color: #e08a00;">
                        <?php echo date("M d, Y", strtotime($item["expiry_date"])); ?>
                    </td>
                </tr>

            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="4">No medicines expiring within 90 days.</td>
            </tr>

        <?php endif; ?>

    </tbody>
</table>

<br><br>

<h2>Recent Activity</h2>

<table>
    <thead>
        <tr>
            <th>Activity</th>
            <th>Description</th>
            <th>Date</th>
        </tr>
    </thead>

    <tbody>

        <?php if (count($recent_sales) > 0): ?>

            <?php foreach ($recent_sales as $sale): ?>

                <tr>
                    <td>Sale Recorded</td>

                    <td>
                        Transaction #<?php echo $sale["sale_id"]; ?>
                        - ₱<?php echo number_format($sale["total_amount"], 2); ?>
                    </td>

                    <td>
                        <?php echo date("M d, Y h:i A", strtotime($sale["sale_datetime"])); ?>
                    </td>
                </tr>

            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="3">No recent activity yet.</td>
            </tr>

        <?php endif; ?>

    </tbody>
</table>

<?php require_once "includes/footer.php"; ?>
