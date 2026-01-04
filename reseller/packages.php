<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';

secure_session_start();
require_role('reseller');

// Get active packages for reseller to offer customers
$result = $mysqli->query("SELECT * FROM packages WHERE is_active=1 ORDER BY price ASC");
$packages = [];
while ($row = $result->fetch_assoc()) {
    $packages[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Packages - Reseller Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>Reseller Panel</h2>
        <nav>
            <a href="/reseller/index.php">Dashboard</a>
            <a href="/reseller/users.php">Manage Users</a>
            <a href="/reseller/packages.php" class="active">Packages</a>
            <a href="/reseller/subscriptions.php">Subscriptions</a>
            <a href="/reseller/transactions.php">Transactions</a>
            <a href="/reseller/servers.php">VPN Servers</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>Available Packages</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="/reseller/index.php?action=logout">Logout</a>
            </div>
        </header>

        <section class="content">
            <p>Packages available for your customers:</p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Duration</th>
                        <th>Bandwidth</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($packages as $package): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($package['name']); ?></td>
                            <td>$<?php echo number_format($package['price'], 2); ?></td>
                            <td><?php echo $package['duration_days']; ?> days</td>
                            <td><?php echo $package['bandwidth_gb']; ?> GB</td>
                            <td class="status-active">Active</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

</body>
</html>