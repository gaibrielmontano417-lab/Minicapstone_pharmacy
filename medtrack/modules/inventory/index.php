
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

$sql = "SELECT medicines.*, categories.category_name
        FROM medicines
        INNER JOIN categories
        ON medicines.category_id = categories.category_id
        ORDER BY medicines.medicine_name ASC";

$stmt = $pdo->query($sql);
$medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once "../../includes/header.php";
require_once "../../includes/sidebar.php";

?>

<h1 class="page-title">Medicine Inventory</h1>

<p class="page-description">
    Manage your pharmacy's registered medicines.
</p>

<div style="margin-bottom: 20px;">
    <a href="add.php">
        <button type="button">+ Add New Medicine</button>
    </a>
</div>

<?php if (isset($_GET["success"])): ?>
    <p style="color: green; margin-bottom: 15px;">
        Medicine successfully updated or deleted!
    </p>
<?php endif; ?>

<div class="card">

    <table>

        <thead>
            <tr>
                <th>Medicine Name</th>
                <th>Brand</th>
                <th>Category</th>
                <th>Price</th>
                <th>Reorder Point</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php if (count($medicines) > 0): ?>

                <?php foreach ($medicines as $medicine): ?>

                    <tr>
                        <td><?php echo htmlspecialchars($medicine["medicine_name"]); ?></td>

                        <td><?php echo htmlspecialchars($medicine["brand"] ?? ""); ?></td>

                        <td><?php echo htmlspecialchars($medicine["category_name"]); ?></td>

                        <td>₱<?php echo number_format($medicine["unit_price"], 2); ?></td>

                        <td><?php echo $medicine["reorder_point"]; ?></td>

                        <td>
                            <a href="edit.php?id=<?php echo $medicine["medicine_id"]; ?>">
                                Edit
                            </a>

                            |

                            <form action="delete.php" method="POST"
                                  style="display:inline;"
                                  onsubmit="return confirm('Are you sure you want to delete this medicine?');">

                                <input type="hidden" name="medicine_id"
                                       value="<?php echo $medicine["medicine_id"]; ?>">

                                <button type="submit" style="background-color: #dc3545;">
                                    Delete
                                </button>

                            </form>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">No medicines registered yet.</td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>

<?php require_once "../../includes/footer.php"; ?>
