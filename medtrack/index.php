
<?php

require_once "config/auth.php";
require_once "config/database.php";

require_once "includes/header.php";
require_once "includes/sidebar.php";

?>

<h1 class="page-title">Dashboard</h1>

<p class="page-description">
    Welcome back, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    Here's your pharmacy overview.
</p>

<div class="dashboard-cards">

    <div class="card">
        <h3>Total Medicines</h3>
        <p>0</p>
    </div>

    <div class="card">
        <h3>Today's Sales</h3>
        <p>₱0.00</p>
    </div>

    <div class="card">
        <h3>Low Stock Items</h3>
        <p>0</p>
    </div>

    <div class="card">
        <h3>Expiring Medicines</h3>
        <p>0</p>
    </div>

</div>

<br><br>

<h2>Recent Activity</h2>

<table>

    <thead>
        <tr>
            <th>Activity</th>
            <th>Description</th>
            <th>Date</th>
        </tr>
    </thead>

    <tbody>
        <tr>
            <td colspan="3">No recent activity yet.</td>
        </tr>
    </tbody>

</table>

<?php

require_once "includes/footer.php";

?>
