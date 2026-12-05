
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

// Get today's transaction count
$count_stmt = $pdo->query(
    "SELECT COUNT(*)
     FROM sales
     WHERE DATE(sale_datetime) = CURDATE()"
);

$today_transactions = $count_stmt->fetchColumn();

// Get today's revenue
$revenue_stmt = $pdo->query(
    "SELECT COALESCE(SUM(total_amount), 0)
     FROM sales
     WHERE DATE(sale_datetime) = CURDATE()"
);

$today_revenue = $revenue_stmt->fetchColumn();

// Get recent sales
$sales_stmt = $pdo->query(
    "SELECT sale_id, sale_datetime, total_amount
     FROM sales
     ORDER BY sale_datetime DESC
     LIMIT 10"
);

$recent_sales = $sales_stmt->fetchAll(PDO::FETCH_ASSOC);

require_once "../../includes/header.php";
require_once "../../includes/sidebar.php";

?>

<h1 class="page-title">Sales Management</h1>

<p class="page-description">
    Record and manage pharmacy sales transactions.
</p>

<div style="margin-bottom: 20px;">
    <a href="add.php">
        <button type="button">+ New Sale</button>
    </a>
</div>

<?php if (isset($_GET["success"])): ?>
    <p style="color: green; margin-bottom: 15px;">
        Sale successfully recorded!
    </p>
<?php endif; ?>

<div class="dashboard-cards">

    <div class="card">
        <h3>Today's Transactions</h3>
        <p><?php echo $today_transactions; ?></p>
    </div>

    <div class="card">
        <h3>Today's Revenue</h3>
        <p>₱<?php echo number_format($today_revenue, 2); ?></p>
    </div>

</div>

<br>

<div class="card">

    <h2>Recent Sales</h2>

    <table>

        <thead>
            <tr>
                <th>Sale ID</th>
                <th>Date</th>
                <th>Total Amount</th>
            </tr>
        </thead>

        <tbody>

            <?php if (count($recent_sales) > 0): ?>

                <?php foreach ($recent_sales as $sale): ?>

                    <tr>
                        <td><?php echo $sale["sale_id"]; ?></td>

                        <td>
                            <?php echo date(
                                "M d, Y h:i A",
                                strtotime($sale["sale_datetime"])
                            ); ?>
                        </td>

                        <td>
                            ₱<?php echo number_format(
                                $sale["total_amount"],
                                2
                            ); ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="3">No sales transactions yet.</td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>

<?php require_once "../../includes/footer.php"; ?>
