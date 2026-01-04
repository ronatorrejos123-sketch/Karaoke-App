<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

secure_session_start();
require_role('reseller');

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    logout();
}

$reseller_id = $_SESSION['user_id'];

// Get reseller stats
$stmt = $mysqli->prepare("SELECT COUNT(*) as total_users FROM users WHERE reseller_id = ?");
$stmt->bind_param('i', $reseller_id);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();
$stmt->close();

// Get active subscriptions for reseller's users
$stmt = $mysqli->prepare("SELECT COUNT(*) as active_subs FROM subscriptions s 
                         JOIN users u ON s.user_id = u.id 
                         WHERE u.reseller_id = ? AND s.status = 'active'");
$stmt->bind_param('i', $reseller_id);
$stmt->execute();
$result = $stmt->get_result();
$sub_stats = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reseller Dashboard - VPN Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>Reseller Panel</h2>
        <nav>
            <a href="/reseller/index.php" class="active">Dashboard</a>
            <a href="/reseller/users.php">Manage Users</a>
            <a href="/reseller/packages.php">Packages</a>
            <a href="/reseller/subscriptions.php">Subscriptions</a>
            <a href="/reseller/transactions.php">Transactions</a>
            <a href="/reseller/servers.php">VPN Servers</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>Reseller Dashboard</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="?action=logout">Logout</a>
            </div>
        </header>

        <section class="content">
            <h2>System Overview</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Users</h3>
                    <p><?php echo $stats['total_users']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Active Subscriptions</h3>
                    <p><?php echo $sub_stats['active_subs']; ?></p>
                </div>
            </div>
        </section>
    </main>

</body>
</html>