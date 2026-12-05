
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

$warning_days = 90;
$filter = $_GET["filter"] ?? "all";

$sql = "SELECT stock_batches.*,
               medicines.medicine_name,
               medicines.brand,
               DATEDIFF(stock_batches.expiry_date, CURDATE()) AS days_left
        FROM stock_batches
        INNER JOIN medicines
        ON stock_batches.medicine_id = medicines.medicine_id
        WHERE stock_batches.quantity > 0
        ORDER BY stock_batches.expiry_date ASC";

$batches = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$expired_count = 0;
$soon_count = 0;
$good_count = 0;
$rows = [];

foreach ($batches as $batch) {

    if ($batch["days_left"] < 0) {
        $batch["status"] = "Expired";
        $expired_count++;
    } elseif ($batch["days_left"] <= $warning_days) {
        $batch["status"] = "Expiring Soon";
        $soon_count++;
    } else {
        $batch["status"] = "Good";
        $good_count++;
    }

    if (
        $filter === "all" ||
        ($filter === "expired" && $batch["status"] === "Expired") ||
        ($filter === "soon" && $batch["status"] === "Expiring Soon") ||
        ($filter === "good" && $batch["status"] === "Good")
    ) {
        $rows[] = $batch;
    }
}

require_once "../../includes/header.php";
require_once "../../includes/sidebar.php";

?>

<h1 class="page-title">Expiry Monitoring</h1>

<p class="page-description">
    Track medicine batches that are expired or close to expiring
    (warning window: <?php echo $warning_days; ?> days).
</p>

<div style="margin-bottom: 20px;">
    <a href="add_batch.php">
        <button type="button">+ Add Stock Batch</button>
    </a>
</div>

<?php if (isset($_GET["success"])): ?>

    <p style="color: green; margin-bottom: 15px;">

        <?php if ($_GET["success"] === "deleted"): ?>
            Stock batch successfully deleted!

        <?php else: ?>
            Stock batch successfully saved or updated!
        <?php endif; ?>

    </p>

<?php endif; ?>

<?php if (isset($_GET["error"])): ?>

    <?php if ($_GET["error"] === "batch_in_use"): ?>
        <p style="color: #dc3545; margin-bottom: 15px;">
            Cannot delete this batch because it is linked to an existing sales transaction.
        </p>

    <?php elseif ($_GET["error"] === "not_found"): ?>
        <p style="color: #dc3545; margin-bottom: 15px;">
            Stock batch not found.
        </p>

    <?php elseif ($_GET["error"] === "invalid"): ?>
        <p style="color: #dc3545; margin-bottom: 15px;">
            Invalid batch information.
        </p>
    <?php endif; ?>

<?php endif; ?>

<div class="dashboard-cards" style="grid-template-columns: repeat(3, 1fr);">

    <div class="card">
        <h3>Expired Batches</h3>
        <p style="color: #dc3545;"><?php echo $expired_count; ?></p>
    </div>

    <div class="card">
        <h3>Expiring Soon</h3>
        <p style="color: #e08a00;"><?php echo $soon_count; ?></p>
    </div>

    <div class="card">
        <h3>Good Condition</h3>
        <p style="color: #28a745;"><?php echo $good_count; ?></p>
    </div>

</div>

<br>

<div>
    <a href="?filter=all"><button type="button">All</button></a>
    <a href="?filter=expired"><button type="button" style="background-color: #dc3545;">Expired</button></a>
    <a href="?filter=soon"><button type="button" style="background-color: #e08a00;">Expiring Soon</button></a>
    <a href="?filter=good"><button type="button" style="background-color: #28a745;">Good</button></a>
</div>

<div class="card" style="margin-top: 20px;">

    <table>

        <thead>
            <tr>
                <th>Medicine Name</th>
                <th>Brand</th>
                <th>Batch No.</th>
                <th>Quantity</th>
                <th>Expiry Date</th>
                <th>Days Left</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php if (count($rows) > 0): ?>

                <?php foreach ($rows as $row): ?>

                    <?php
                        if ($row["status"] === "Expired") {
                            $color = "#dc3545";
                        } elseif ($row["status"] === "Expiring Soon") {
                            $color = "#e08a00";
                        } else {
                            $color = "#28a745";
                        }
                    ?>

                    <tr>
                        <td><?php echo htmlspecialchars($row["medicine_name"]); ?></td>
                        <td><?php echo htmlspecialchars($row["brand"] ?? ""); ?></td>
                        <td><?php echo htmlspecialchars($row["batch_no"]); ?></td>
                        <td><?php echo $row["quantity"]; ?></td>
                        <td><?php echo date("M d, Y", strtotime($row["expiry_date"])); ?></td>

                        <td>
                            <?php
                                if ($row["days_left"] < 0) {
                                    echo abs($row["days_left"]) . " days ago";
                                } else {
                                    echo $row["days_left"] . " days";
                                }
                            ?>
                        </td>

                        <td>
                            <strong style="color: <?php echo $color; ?>;">
                                <?php echo $row["status"]; ?>
                            </strong>
                        </td>

                        <td>
                            <a href="edit_batch.php?id=<?php echo $row['batch_id']; ?>">
                                <button type="button">Edit</button>
                            </a>

                            <form action="delete_batch.php" method="POST"
                                  style="display: inline;"
                                  onsubmit="return confirm('Are you sure you want to delete this batch?');">

                                <input type="hidden" name="batch_id"
                                       value="<?php echo $row['batch_id']; ?>">

                                <button type="submit" style="background-color: #dc3545;">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8">No batches found.</td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>

<?php require_once "../../includes/footer.php"; ?>
