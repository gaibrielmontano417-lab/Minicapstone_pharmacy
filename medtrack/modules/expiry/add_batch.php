
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

$medicines = $pdo->query(
    "SELECT medicine_id, medicine_name, brand
     FROM medicines
     ORDER BY medicine_name"
)->fetchAll(PDO::FETCH_ASSOC);

require_once "../../includes/header.php";
require_once "../../includes/sidebar.php";

?>

<h1 class="page-title">Add Stock Batch</h1>

<p class="page-description">
    Record a new batch of medicine with its quantity and expiry date.
</p>

<div class="card">

    <?php if (count($medicines) > 0): ?>

        <form action="save_batch.php" method="POST">

            <label>Medicine</label><br>

            <select name="medicine_id" required>
                <option value="">Select Medicine</option>

                <?php foreach ($medicines as $medicine): ?>

                    <option value="<?php echo $medicine["medicine_id"]; ?>">

                        <?php
                            echo htmlspecialchars($medicine["medicine_name"]);

                            if (!empty($medicine["brand"])) {
                                echo " (" . htmlspecialchars($medicine["brand"]) . ")";
                            }
                        ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <br><br>

            <label>Batch Number</label><br>
            <input type="text" name="batch_no" maxlength="100" required>

            <br><br>

            <label>Quantity</label><br>
            <input type="number" name="quantity" min="1" required>

            <br><br>

            <label>Expiry Date</label><br>
            <input type="date" name="expiry_date" required>

            <br><br>

            <button type="submit">Save Batch</button>

            <a href="index.php">Cancel</a>

        </form>

    <?php else: ?>

        <p>Please register a medicine in the inventory before adding a stock batch.</p>

        <a href="../inventory/add.php">Register Medicine</a>

    <?php endif; ?>

</div>

<?php require_once "../../includes/footer.php"; ?>
