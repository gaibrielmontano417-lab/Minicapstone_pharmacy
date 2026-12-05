
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

$batch_id = (int) ($_GET["id"] ?? 0);

if ($batch_id <= 0) {
    die("Invalid batch ID.");
}

$stmt = $pdo->prepare(
    "SELECT * FROM stock_batches WHERE batch_id = ?"
);
$stmt->execute([$batch_id]);

$batch = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$batch) {
    die("Stock batch not found.");
}

$medicines = $pdo->query(
    "SELECT medicine_id, medicine_name, brand
     FROM medicines
     ORDER BY medicine_name"
)->fetchAll(PDO::FETCH_ASSOC);

require_once "../../includes/header.php";
require_once "../../includes/sidebar.php";

?>

<h1 class="page-title">Edit Stock Batch</h1>

<p class="page-description">
    Update the medicine batch information.
</p>

<div class="card">

    <form action="update_batch.php" method="POST">

        <input type="hidden" name="batch_id"
               value="<?php echo $batch["batch_id"]; ?>">

        <label>Medicine</label><br>

        <select name="medicine_id" required>

            <?php foreach ($medicines as $medicine): ?>

                <option value="<?php echo $medicine["medicine_id"]; ?>"
                    <?php echo $medicine["medicine_id"] == $batch["medicine_id"] ? "selected" : ""; ?>>

                    <?php echo htmlspecialchars($medicine["medicine_name"]); ?>

                    <?php if (!empty($medicine["brand"])): ?>
                        (<?php echo htmlspecialchars($medicine["brand"]); ?>)
                    <?php endif; ?>

                </option>

            <?php endforeach; ?>

        </select>

        <br><br>

        <label>Batch Number</label><br>
        <input type="text" name="batch_no" maxlength="100"
               value="<?php echo htmlspecialchars($batch["batch_no"]); ?>"
               required>

        <br><br>

        <label>Quantity</label><br>
        <input type="number" name="quantity" min="1"
               value="<?php echo $batch["quantity"]; ?>" required>

        <br><br>

        <label>Expiry Date</label><br>
        <input type="date" name="expiry_date"
               value="<?php echo $batch["expiry_date"]; ?>" required>

        <br><br>

        <button type="submit">Update Batch</button>
        <a href="index.php">Cancel</a>

    </form>

</div>

<?php require_once "../../includes/footer.php"; ?>
