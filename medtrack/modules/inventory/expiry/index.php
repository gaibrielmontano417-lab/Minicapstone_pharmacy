<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

// Medicines expiring within this many days are flagged "Expiring Soon"
$warning_days = 90;

$filter = $_GET["filter"] ?? "all";

$sql = "SELECT medicine_batches.*,
               medicines.medicine_name,
               medicines.brand,
               DATEDIFF(medicine_batches.expiry_date, CURDATE()) AS days_left
        FROM medicine_batches
        INNER JOIN medicines
        ON medicine_batches.medicine_id = medicines.medicine_id
        WHERE medicine_batches.quantity > 0
        ORDER BY medicine_batches.expiry_date ASC";

$batches = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Work out the status of each batch + count totals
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
        Stock batch successfully saved!
    </p>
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

                        <td><?php echo htmlspecialchars($row["batch_number"]); ?></td>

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
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7">No batches found.</td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>

<?php require_once "../../includes/footer.php"; ?>
