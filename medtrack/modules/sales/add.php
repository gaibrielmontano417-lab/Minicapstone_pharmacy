
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

$medicines = $pdo->query(
    "SELECT medicine_id, medicine_name, brand, unit_price
     FROM medicines
     ORDER BY medicine_name"
)->fetchAll(PDO::FETCH_ASSOC);

require_once "../../includes/header.php";
require_once "../../includes/sidebar.php";

?>

<h1 class="page-title">New Sale</h1>

<p class="page-description">
    Select medicines and enter the quantities purchased.
</p>

<div class="card">

    <?php if (count($medicines) > 0): ?>

        <form action="save.php" method="POST">

            <label>Medicine</label><br>

            <select name="medicine_id" required>
                <option value="">Select Medicine</option>

                <?php foreach ($medicines as $medicine): ?>

                    <option value="<?php echo $medicine["medicine_id"]; ?>">
                        <?php echo htmlspecialchars($medicine["medicine_name"]); ?>

                        <?php if (!empty($medicine["brand"])): ?>
                            (<?php echo htmlspecialchars($medicine["brand"]); ?>)
                        <?php endif; ?>

                        - ₱<?php echo number_format($medicine["unit_price"], 2); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <br><br>

            <label>Quantity</label><br>
            <input type="number" name="quantity" min="1" required>

            <br><br>

            <button type="submit">Record Sale</button>

            <a href="index.php">Cancel</a>

        </form>

    <?php else: ?>

        <p>No medicines available. Please add medicines to your inventory first.</p>

        <a href="../inventory/add.php">Add Medicine</a>

    <?php endif; ?>

</div>

<?php require_once "../../includes/footer.php"; ?>
