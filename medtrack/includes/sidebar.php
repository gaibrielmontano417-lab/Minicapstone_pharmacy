
<div class="container">

    <aside class="sidebar">

        <div class="logo">
            MedTrack
        </div>

        <nav>

            <a href="/medtrack/index.php">Dashboard</a>

            <a href="/medtrack/modules/inventory/">Medicine Inventory</a>

            <a href="/medtrack/modules/sales/">Sales Management</a>

            <a href="/medtrack/modules/expiry/">Expiry Monitoring</a>

            <a href="/medtrack/modules/analytics/">Sales Analytics</a>

            <a href="/medtrack/modules/forecasting/">Demand Forecasting</a>

            <a href="/medtrack/modules/reorder/">Reorder Recommendations</a>

        </nav>

        <hr>

        <p style="margin-top: 20px;">
            Logged in as:
        </p>

        <p>
            <strong><?php echo htmlspecialchars($_SESSION["full_name"]); ?></strong>
        </p>

        <a href="/medtrack/logout.php">Logout</a>

    </aside>

    <main class="main-content">
