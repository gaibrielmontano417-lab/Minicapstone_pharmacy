
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

$categories = $pdo->query(
    "SELECT * FROM categories ORDER BY category_name"
)->fetchAll(PDO::FETCH_ASSOC);

require_once "../../includes/header.php";
require_once "../../includes/sidebar.php";

?>

<h1 class="page-title">Add New Medicine</h1>

<p class="page-description">
    Register a new medicine in your pharmacy inventory.
</p>

<div class="card">

    <form action="save.php" method="POST">

        <label>Medicine Name</label><br>
        <input type="text" name="medicine_name" required>
        <br><br>

        <label>Brand</label><br>
        <input type="text" name="brand">
        <br><br>

        <label>Category</label><br>
        <select name="category_id" required>
            <option value="">Select Category</option>

            <?php foreach ($categories as $category): ?>
                <option value="<?php echo $category["category_id"]; ?>">
                    <?php echo htmlspecialchars($category["category_name"]); ?>
                </option>
            <?php endforeach; ?>

        </select>
        <br><br>

        <label>Unit Price (₱)</label><br>
        <input type="number" name="unit_price" step="0.01" min="0" required>
        <br><br>

        <label>Reorder Point</label><br>
        <input type="number" name="reorder_point" min="0" value="10" required>
        <br><br>

        <button type="submit">Save Medicine</button>

        <a href="index.php">Cancel</a>

    </form>

</div>

<?php require_once "../../includes/footer.php"; ?>
