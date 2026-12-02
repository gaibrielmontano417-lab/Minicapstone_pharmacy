<?php
$expiring_count = $pdo->query(
    "SELECT COUNT(*) FROM medicine_batches
     WHERE quantity > 0
     AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)"
)->fetchColumn();

// THEN replace the "Expiring Medicines" card with:
?>
<div class="card">
    <h3>Expiring Medicines</h3>
    <p style="color: #e08a00;"><?php echo $expiring_count; ?></p>
</div>
