<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

secure_session_start();
require_role('user');

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    logout();
}

$user_id = $_SESSION['user_id'];

// Get user's current subscription info
$stmt = $mysqli->prepare("SELECT s.*, p.name as package_name, p.bandwidth_gb, 
                         (p.bandwidth_gb - s.bandwidth_used_gb) as remaining_gb
                         FROM subscriptions s 
                         JOIN packages p ON s.package_id = p.id 
                         WHERE s.user_id = ? AND s.status = 'active' ORDER BY s.end_date DESC LIMIT 1");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$subscription = $result->fetch_assoc();
$stmt->close();

// Get user's transaction history count
$stmt = $mysqli->prepare("SELECT COUNT(*) as total_txns FROM transactions WHERE user_id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$txn_stats = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - VPN Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>VPN Panel</h2>
        <nav>
            <a href="/user/index.php" class="active">Dashboard</a>
            <a href="/user/subscription.php">My Subscription</a>
            <a href="/user/transactions.php">My Transactions</a>
            <a href="/user/vpn-config.php">VPN Configuration</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>My Dashboard</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="?action=logout">Logout</a>
            </div>
        </header>

        <section class="content">
            <h2>Subscription Overview</h2>
            <?php if ($subscription): ?>
                <div class="subscription-info">
                    <p><strong>Package:</strong> <?php echo htmlspecialchars($subscription['package_name']); ?></p>
                    <p><strong>Status:</strong> <span class="status-active">Active</span></p>
                    <p><strong>Expires:</strong> <?php echo date('M j, Y', strtotime($subscription['end_date'])); ?></p>
                    <p><strong>Data Used:</strong> <?php echo number_format($subscription['bandwidth_used_gb'], 2); ?> GB / <?php echo $subscription['bandwidth_gb']; ?> GB</p>
                    <p><strong>Remaining:</strong> <?php echo number_format($subscription['remaining_gb'], 2); ?> GB</p>
                </div>
            <?php else: ?>
                <p>You don't have an active subscription.</p>
                <a href="/user/subscription.php" class="button">Purchase Subscription</a>
            <?php endif; ?>
        </section>
    </main>

</body>
</html>