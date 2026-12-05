
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

// Get saved reorder recommendations
$stmt = $pdo->query("
    SELECT
        r.recommendation_id,
        m.medicine_name,
        m.brand,
        m.reorder_point,
        r.current_stock,
        r.suggested_qty,
        r.generated_at
    FROM reorder_recommendations r
    INNER JOIN medicines m
        ON r.medicine_id = m.medicine_id
    ORDER BY r.generated_at DESC
");

$recommendations = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once "../../includes/header.php";
require_once "../../includes/sidebar.php";

?>

<h1>Reorder Recommendations</h1>
<p>Monitor medicine stock levels and identify medicines that need restocking.</p>

<?php if (isset($_GET["success"])): ?>
    <div class="card">
        <p style="color: green;">
            Reorder recommendations successfully generated!
        </p>
    </div>
<?php endif; ?>

<div class="card">
    <h2>Reorder Overview</h2>

    <p>
        This module checks current medicine stock against reorder points
        and forecasted demand.
    </p>

    <form action="generate.php" method="POST">
        <button type="submit" class="btn">
            Generate Recommendations
        </button>
    </form>
</div>

<div class="card">
    <h2>Medicine Reorder List</h2>

    <?php if (count($recommendations) > 0): ?>

        <table>
            <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Brand</th>
                    <th>Reorder Point</th>
                    <th>Current Stock</th>
                    <th>Suggested Quantity</th>
                    <th>Generated At</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($recommendations as $item): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($item["medicine_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($item["brand"]); ?>
                        </td>

                        <td>
                            <?php echo (int)$item["reorder_point"]; ?>
                        </td>

                        <td>
                            <?php echo (int)$item["current_stock"]; ?>
                        </td>

                        <td>
                            <?php echo (int)$item["suggested_qty"]; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($item["generated_at"]); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php else: ?>

        <p>No reorder recommendations available yet.</p>

    <?php endif; ?>
</div>

<?php require_once "../../includes/footer.php"; ?>
