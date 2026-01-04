<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';

secure_session_start();
require_role('user');

$errors = [];
$success_message = '';
$user_id = $_SESSION['user_id'];

// Handle package purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    if (isset($_POST['action']) && $_POST['action'] === 'purchase' && isset($_POST['package_id'])) {
        $package_id = filter_input(INPUT_POST, 'package_id', FILTER_VALIDATE_INT);
        
        // Check if user already has active subscription
        $check_stmt = $mysqli->prepare("SELECT id FROM subscriptions WHERE user_id=? AND status='active'");
        $check_stmt->bind_param('i', $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->fetch_assoc()) {
            $errors[] = 'You already have an active subscription. Please wait for it to expire before purchasing a new one.';
        } else {
            // Get package details
            $pkg_stmt = $mysqli->prepare("SELECT duration_days FROM packages WHERE id=? AND is_active=1");
            $pkg_stmt->bind_param('i', $package_id);
            $pkg_stmt->execute();
            $pkg_result = $pkg_stmt->get_result();
            
            if ($package = $pkg_result->fetch_assoc()) {
                $start_date = date('Y-m-d');
                $end_date = date('Y-m-d', strtotime($start_date . ' + ' . $package['duration_days'] . ' days'));
                
                $stmt = $mysqli->prepare("INSERT INTO subscriptions (user_id, package_id, start_date, end_date) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('iiss', $user_id, $package_id, $start_date, $end_date);
                
                if ($stmt->execute()) {
                    $subscription_id = $mysqli->insert_id;
                    
                    // Get package price for transaction
                    $price_stmt = $mysqli->prepare("SELECT price FROM packages WHERE id=?");
                    $price_stmt->bind_param('i', $package_id);
                    $price_stmt->execute();
                    $price_result = $price_stmt->get_result();
                    $pkg_data = $price_result->fetch_assoc();
                    $price_stmt->close();
                    
                    // Create transaction record
                    $txn_stmt = $mysqli->prepare("INSERT INTO transactions (user_id, subscription_id, amount, gateway, transaction_id, status) VALUES (?, ?, ?, 'paypal', ?, 'completed')");
                    $txn_id = 'TXN' . time() . '-' . $subscription_id;
                    $txn_stmt->bind_param('iis', $user_id, $subscription_id, $txn_id);
                    $txn_stmt->execute();
                    $txn_stmt->close();
                    
                    log_action('User purchased subscription package ID: ' . $package_id, 'info', $user_id);
                    $success_message = 'Subscription purchased successfully! Please check your VPN configuration page.';
                } else {
                    $errors[] = 'Failed to create subscription: ' . $mysqli->error;
                }
                $stmt->close();
            } else {
                $errors[] = 'Invalid package selected.';
            }
            $pkg_stmt->close();
        }
        $check_stmt->close();
    }
}

// Get user's current subscription
$current_stmt = $mysqli->prepare("SELECT s.*, p.name as package_name, p.bandwidth_gb, p.price, p.duration_days
                                 FROM subscriptions s 
                                 JOIN packages p ON s.package_id = p.id 
                                 WHERE s.user_id=? AND s.status='active'");
$current_stmt->bind_param('i', $user_id);
$current_stmt->execute();
$current_result = $current_stmt->get_result();
$current_subscription = $current_result->fetch_assoc();
$current_stmt->close();

// Get active packages for purchase
$packages_stmt = $mysqli->prepare("SELECT * FROM packages WHERE is_active=1 ORDER BY price ASC");
$packages_stmt->execute();
$packages_result = $packages_stmt->get_result();
$packages = [];
while ($row = $packages_result->fetch_assoc()) {
    $packages[] = $row;
}
$packages_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Subscription - VPN Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>VPN Panel</h2>
        <nav>
            <a href="/user/index.php">Dashboard</a>
            <a href="/user/subscription.php" class="active">My Subscription</a>
            <a href="/user/transactions.php">My Transactions</a>
            <a href="/user/vpn-config.php">VPN Configuration</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>My Subscription</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="/user/index.php?action=logout">Logout</a>
            </div>
        </header>

        <section class="content">
            <?php if (!empty($errors)): ?>
                <div class="message error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success_message)): ?>
                <div class="message success">
                    <p><?php echo htmlspecialchars($success_message); ?></p>
                </div>
            <?php endif; ?>

            <h2>Current Subscription</h2>
            <?php if ($current_subscription): ?>
                <div class="subscription-details">
                    <p><strong>Package:</strong> <?php echo htmlspecialchars($current_subscription['package_name']); ?></p>
                    <p><strong>Status:</strong> <span class="status-active">Active</span></p>
                    <p><strong>Purchased:</strong> <?php echo date('M j, Y', strtotime($current_subscription['start_date'])); ?></p>
                    <p><strong>Expires:</strong> <?php echo date('M j, Y', strtotime($current_subscription['end_date'])); ?></p>
                    <p><strong>Package:</strong> <?php echo $current_subscription['duration_days']; ?> days (<?php echo $current_subscription['bandwidth_gb']; ?>GB)</p>
                    <p><strong>Data Used:</strong> <?php echo number_format($current_subscription['bandwidth_used_gb'], 2); ?> GB</p>
                    <p><strong>Remaining:</strong> <?php echo number_format($current_subscription['bandwidth_gb'] - $current_subscription['bandwidth_used_gb'], 2); ?> GB</p>
                </div>
            <?php else: ?>
                <p>You don't have an active subscription.</p>
            <?php endif; ?>

            <h2 style="margin-top: 30px;">Available Packages</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Package</th>
                        <th>Duration</th>
                        <th>Bandwidth</th>
                        <th>Price</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($packages as $package): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($package['name']); ?></td>
                            <td><?php echo $package['duration_days']; ?> days</td>
                            <td><?php echo $package['bandwidth_gb']; ?> GB</td>
                            <td>$<?php echo number_format($package['price'], 2); ?></td>
                            <td>
                                <?php if (!$current_subscription): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                        <input type="hidden" name="action" value="purchase">
                                        <input type="hidden" name="package_id" value="<?php echo $package['id']; ?>">
                                        <button type="submit" class="btn btn-success">Purchase</button>
                                    </form>
                                <?php else: ?>
                                    <span class="status-inactive">Already Subscribed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

</body>
</html>