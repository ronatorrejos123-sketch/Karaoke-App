<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';

secure_session_start();
require_role('reseller');

$reseller_id = $_SESSION['user_id'];

// Get transaction history for reseller's customers
$stmt = $mysqli->prepare("SELECT t.*, u.username, p.name as package_name 
                         FROM transactions t 
                         JOIN subscriptions s ON t.subscription_id = s.id 
                         JOIN users u ON s.user_id = u.id 
                         JOIN packages p ON s.package_id = p.id 
                         WHERE u.reseller_id = ? 
                         ORDER BY t.created_at DESC");
$stmt->bind_param('i', $reseller_id);
$stmt->execute();
$result = $stmt->get_result();
$transactions = [];
while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}
$stmt->close();

// Get reseller revenue totals
$revenue_stmt = $mysqli->prepare("SELECT COUNT(*) as total_txns, COALESCE(SUM(t.amount), 0) as total_revenue 
                                 FROM transactions t 
                                 JOIN subscriptions s ON t.subscription_id = s.id 
                                 JOIN users u ON s.user_id = u.id 
                                 WHERE u.reseller_id = ? AND t.status = 'completed'");
$revenue_stmt->bind_param('i', $reseller_id);
$revenue_stmt->execute();
$revenue_result = $revenue_stmt->get_result();
$revenue_stats = $revenue_result->fetch_assoc();
$revenue_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Transactions - Reseller Panel</title>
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
            <a href="/reseller/transactions.php" class="active">Transactions</a>
            <a href="/reseller/servers.php">VPN Servers</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>Customer Transactions</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="/reseller/index.php?action=logout">Logout</a>
            </div>
        </header>

        <section class="content">
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Revenue</h3>
                    <p>$<?php echo number_format($revenue_stats['total_revenue'], 2); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Completed Sales</h3>
                    <p><?php echo number_format($revenue_stats['total_txns']); ?></p>
                </div>
            </div>

            <h2>Transaction History</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Package</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $txn): ?>
                        <tr>
                            <td><?php echo date('M j, Y', strtotime($txn['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($txn['username']); ?></td>
                            <td><?php echo htmlspecialchars($txn['package_name']); ?></td>
                            <td>$<?php echo number_format($txn['amount'], 2); ?></td>
                            <td class="status-<?php echo htmlspecialchars($txn['status']); ?>"><?php echo ucfirst(htmlspecialchars($txn['status'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

</body>
</html>