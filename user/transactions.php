<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';

secure_session_start();
require_role('user');

$user_id = $_SESSION['user_id'];

// Get user's transaction history
$stmt = $mysqli->prepare("SELECT t.*, p.name as package_name 
                         FROM transactions t 
                         JOIN subscriptions s ON t.subscription_id = s.id 
                         JOIN packages p ON s.package_id = p.id 
                         WHERE t.user_id = ? 
                         ORDER BY t.created_at DESC");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$transactions = [];
while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}
$stmt->close();

// Get user's total spending
$total_stmt = $mysqli->prepare("SELECT COALESCE(SUM(amount), 0) as total_spent 
                               FROM transactions 
                               WHERE user_id = ? AND status = 'completed'");
$total_stmt->bind_param('i', $user_id);
$total_stmt->execute();
$total_result = $total_stmt->get_result();
$total_stats = $total_result->fetch_assoc();
$total_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Transactions - VPN Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>VPN Panel</h2>
        <nav>
            <a href="/user/index.php">Dashboard</a>
            <a href="/user/subscription.php">My Subscription</a>
            <a href="/user/transactions.php" class="active">My Transactions</a>
            <a href="/user/vpn-config.php">VPN Configuration</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>My Transactions</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="/user/index.php?action=logout">Logout</a>
            </div>
        </header>

        <section class="content">
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Spent</h3>
                    <p>$<?php echo number_format($total_stats['total_spent'], 2); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Purchases</h3>
                    <p><?php echo count($transactions); ?></p>
                </div>
            </div>

            <h2>Transaction History</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Package</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $txn): ?>
                        <tr>
                            <td><?php echo date('M j, Y', strtotime($txn['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($txn['package_name']); ?></td>
                            <td>$<?php echo number_format($txn['amount'], 2); ?></td>
                            <td><?php echo ucfirst(htmlspecialchars($txn['gateway'])); ?></td>
                            <td class="status-<?php echo htmlspecialchars($txn['status']); ?>"><?php echo ucfirst(htmlspecialchars($txn['status'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if (empty($transactions)): ?>
                <p style="text-align: center; margin-top: 20px;">No transactions found. <a href="/user/subscription.php">Purchase your first subscription</a>.</p>
            <?php endif; ?>
        </section>
    </main>

</body>
</html>