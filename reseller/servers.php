<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';

secure_session_start();
require_role('reseller');

// Get available VPN servers for reseller's reference
$result = $mysqli->query("SELECT * FROM vpn_servers WHERE status='online' ORDER BY country, name");
$servers = [];
while ($row = $result->fetch_assoc()) {
    $servers[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VPN Servers - Reseller Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>Reseller Panel</h2>
        <nav>
            <a href="/reseller/index.php">Dashboard</a>
            <a href="/reseller/users.php">Manage Users</a>
            <a href="/reseller/packages.php">Packages</a>
            <a href="/reseller/subscriptions.php">Subscriptions</a>
            <a href="/reseller/transactions.php">Transactions</a>
            <a href="/reseller/servers.php" class="active">VPN Servers</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>Available VPN Servers</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="/reseller/index.php?action=logout">Logout</a>
            </div>
        </header>

        <section class="content">
            <p>Servers available for your customers:</p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Server Name</th>
                        <th>Country</th>
                        <th>IP Address</th>
                        <th>Capacity</th>
                        <th>Load</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($servers as $server): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($server['name']); ?></td>
                            <td><?php echo htmlspecialchars($server['country']); ?></td>
                            <td><?php echo htmlspecialchars($server['ip_address']); ?></td>
                            <td><?php echo htmlspecialchars($server['capacity']); ?></td>
                            <td><?php echo htmlspecialchars($server['current_load']); ?></td>
                            <td class="status-online">Online</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

</body>
</html>