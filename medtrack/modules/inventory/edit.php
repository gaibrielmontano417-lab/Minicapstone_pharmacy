
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

$medicine_id = (int) ($_GET["id"] ?? 0);

if ($medicine_id <= 0) {
    die("Invalid medicine ID.");
}

$stmt = $pdo->prepare(
    "SELECT * FROM medicines WHERE medicine_id = ?"
);

$stmt->execute([$medicine_id]);

$medicine = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$medicine) {
    die("Medicine not found.");
}

$categories = $pdo->query(
    "SELECT * FROM categories ORDER BY category_name"
)->fetchAll(PDO::FETCH_ASSOC);

require_once "../../includes/header.php";
require_once "../../includes/sidebar.php";

?>

<h1 class="page-title">Edit Medicine</h1>

<p class="page-description">
    Update the information of this medicine.
</p>

<div class="card">

    <form action="update.php" method="POST">

        <input type="hidden" name="medicine_id"
               value="<?php echo $medicine["medicine_id"]; ?>">

        <label>Medicine Name</label><br>
        <input type="text" name="medicine_name"
               value="<?php echo htmlspecialchars($medicine["medicine_name"]); ?>"
               required>
        <br><br>

        <label>Brand</label><br>
        <input type="text" name="brand"
               value="<?php echo htmlspecialchars($medicine["brand"] ?? ""); ?>">
        <br><br>

        <label>Category</label><br>

        <select name="category_id" required>

            <?php foreach ($categories as $category): ?>

                <option value="<?php echo $category["category_id"]; ?>"
                    <?php echo ($medicine["category_id"] == $category["category_id"]) ? "selected" : ""; ?>>

                    <?php echo htmlspecialchars($category["category_name"]); ?>

                </option>

            <?php endforeach; ?>

        </select>

        <br><br>

        <label>Unit Price (₱)</label><br>
        <input type="number" name="unit_price"
               step="0.01" min="0"
               value="<?php echo $medicine["unit_price"]; ?>"
               required>
        <br><br>

        <label>Reorder Point</label><br>
        <input type="number" name="reorder_point"
               min="0"
               value="<?php echo $medicine["reorder_point"]; ?>"
               required>
        <br><br>

        <button type="submit">Update Medicine</button>

        <a href="index.php">Cancel</a>

    </form>

</div>

<?php require_once "../../includes/footer.php"; ?>
