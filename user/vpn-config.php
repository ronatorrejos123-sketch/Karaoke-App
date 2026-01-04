<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';

secure_session_start();
require_role('user');

$user_id = $_SESSION['user_id'];

// Get active subscription
$stmt = $mysqli->prepare("SELECT s.*, p.bandwidth_gb, p.name as package_name 
                         FROM subscriptions s 
                         JOIN packages p ON s.package_id = p.id 
                         WHERE s.user_id = ? AND s.status = 'active' LIMIT 1");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$subscription = $result->fetch_assoc();
$stmt->close();

// Get available servers
$servers_result = $mysqli->query("SELECT * FROM vpn_servers WHERE status = 'online' ORDER BY country, name");
$servers = [];
while ($row = $servers_result->fetch_assoc()) {
    $servers[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VPN Configuration - VPN Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>VPN Panel</h2>
        <nav>
            <a href="/user/index.php">Dashboard</a>
            <a href="/user/subscription.php">My Subscription</a>
            <a href="/user/transactions.php">My Transactions</a>
            <a href="/user/vpn-config.php" class="active">VPN Configuration</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>VPN Configuration</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="/user/index.php?action=logout">Logout</a>
            </div>
        </header>

        <section class="content">
            <?php if ($subscription): ?>
                <h2>Your VPN Access Details</h2>
                <div class="config-section">
                    <h3>Subscription Info</h3>
                    <p><strong>Package:</strong> <?php echo htmlspecialchars($subscription['package_name']); ?></p>
                    <p><strong>Status:</strong> <span class="status-active">Active</span></p>
                    <p><strong>Expires:</strong> <?php echo date('M j, Y', strtotime($subscription['end_date'])); ?></p>
                    <p><strong>Data Used:</strong> <?php echo number_format($subscription['bandwidth_used_gb'], 2); ?> GB / <?php echo $subscription['bandwidth_gb']; ?> GB</p>
                </div>

                <h3>Available VPN Servers</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Server Name</th>
                            <th>Country</th>
                            <th>IP Address</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($servers as $server): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($server['name']); ?></td>
                                <td><?php echo htmlspecialchars($server['country']); ?></td>
                                <td><?php echo htmlspecialchars($server['ip_address']); ?></td>
                                <td class="status-online">Online</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="config-section" style="margin-top: 20px;">
                    <h3>Connection Details</h3>
                    <p><strong>Protocol:</strong> OpenVPN UDP</p>
                    <p><strong>Port:</strong> 1194</p>
                    <p><strong>Authentication:</strong> Your account username and password</p>
                    <p><strong>Certificate:</strong> Download from support</p>
                </div>

                <div class="message success">
                    <p>✅ Your VPN access is active. Use the server details above to configure your VPN client.</p>
                </div>
            <?php else: ?>
                <div class="message error">
                    <p>You need an active subscription to access VPN servers. <a href="/user/subscription.php">Purchase a subscription</a>.</p>
                </div>
            <?php endif; ?>
        </section>
    </main>

</body>
</html>