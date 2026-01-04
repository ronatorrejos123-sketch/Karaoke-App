<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';

secure_session_start();
require_role('reseller');

$errors = [];
$success_message = '';
$reseller_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    if (isset($_POST['action']) && $_POST['action'] === 'create_subscription') {
        $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $package_id = filter_input(INPUT_POST, 'package_id', FILTER_VALIDATE_INT);
        $start_date = filter_input(INPUT_POST, 'start_date', FILTER_SANITIZE_STRING);
        
        // Verify user belongs to reseller
        $check_stmt = $mysqli->prepare("SELECT id FROM users WHERE id=? AND reseller_id=?");
        $check_stmt->bind_param('ii', $user_id, $reseller_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->fetch_assoc()) {
            // Get package details
            $pkg_stmt = $mysqli->prepare("SELECT duration_days FROM packages WHERE id=?");
            $pkg_stmt->bind_param('i', $package_id);
            $pkg_stmt->execute();
            $pkg_result = $pkg_stmt->get_result();
            
            if ($package = $pkg_result->fetch_assoc()) {
                $end_date = date('Y-m-d', strtotime($start_date . ' + ' . $package['duration_days'] . ' days'));
                
                $stmt = $mysqli->prepare("INSERT INTO subscriptions (user_id, package_id, start_date, end_date) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('iiss', $user_id, $package_id, $start_date, $end_date);
                
                if ($stmt->execute()) {
                    log_action('Reseller created subscription for user ID: ' . $user_id, 'info', $reseller_id);
                    $success_message = 'Subscription created successfully!';
                    
                    // Create a transaction record
                    $subscription_id = $mysqli->insert_id;
                    $txn_stmt = $mysqli->prepare("INSERT INTO transactions (user_id, subscription_id, amount, gateway, transaction_id, status) VALUES (?, ?, 0, 'reseller', ?, 'completed')");
                    $txn_id = 'RS' . time() . '-' . $subscription_id;
                    $txn_stmt->bind_param('iis', $user_id, $subscription_id, $txn_id);
                    $txn_stmt->execute();
                    $txn_stmt->close();
                } else {
                    $errors[] = 'Failed to create subscription: ' . $mysqli->error;
                }
                $stmt->close();
            }
            $pkg_stmt->close();
        } else {
            $errors[] = 'You can only create subscriptions for your users.';
        }
        $check_stmt->close();
    }
}

// Get reseller's users for dropdown
$users_result = $mysqli->query("SELECT id, username FROM users WHERE reseller_id=$reseller_id AND role='user' ORDER BY username");
$users = [];
while ($row = $users_result->fetch_assoc()) {
    $users[] = $row;
}

// Get available packages
$packages_result = $mysqli->query("SELECT id, name, duration_days, bandwidth_gb FROM packages WHERE is_active=1 ORDER BY name");
$packages = [];
while ($row = $packages_result->fetch_assoc()) {
    $packages[] = $row;
}

// Get reseller subscriptions
$subs_stmt = $mysqli->prepare("SELECT s.*, u.username, p.name as package_name, p.bandwidth_gb, p.price 
                              FROM subscriptions s 
                              JOIN users u ON s.user_id = u.id 
                              JOIN packages p ON s.package_id = p.id 
                              WHERE u.reseller_id = ? 
                              ORDER BY s.created_at DESC");
$subs_stmt->bind_param('i', $reseller_id);
$subs_stmt->execute();
$subs_result = $subs_stmt->get_result();
$subscriptions = [];
while ($row = $subs_result->fetch_assoc()) {
    $subscriptions[] = $row;
}
$subs_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subscriptions - Reseller Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>Reseller Panel</h2>
        <nav>
            <a href="/reseller/index.php">Dashboard</a>
            <a href="/reseller/users.php">Manage Users</a>
            <a href="/reseller/packages.php">Packages</a>
            <a href="/reseller/subscriptions.php" class="active">Subscriptions</a>
            <a href="/reseller/transactions.php">Transactions</a>
            <a href="/reseller/servers.php">VPN Servers</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>User Subscriptions</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="/reseller/index.php?action=logout">Logout</a>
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

            <button class="btn btn-add" onclick="document.getElementById('addModal').style.display='block'">Create New Subscription</button>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Package</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Data Used</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscriptions as $sub): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($sub['username']); ?></td>
                            <td><?php echo htmlspecialchars($sub['package_name']); ?> (<?php echo $sub['bandwidth_gb']; ?>GB)</td>
                            <td><?php echo date('M j, Y', strtotime($sub['start_date'])); ?></td>
                            <td><?php echo date('M j, Y', strtotime($sub['end_date'])); ?></td>
                            <td><?php echo number_format($sub['bandwidth_used_gb'], 2); ?> GB</td>
                            <td class="status-<?php echo htmlspecialchars($sub['status']); ?>"><?php echo ucfirst(htmlspecialchars($sub['status'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

    <!-- Add Subscription Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="document.getElementById('addModal').style.display='none'">&times;</span>
            <h2>Create Subscription</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="create_subscription">
                
                <div class="form-group">
                    <label for="user_id">Select User</label>
                    <select id="user_id" name="user_id" required>
                        <option value="">-- Choose User --</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['username']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="package_id">Select Package</label>
                    <select id="package_id" name="package_id" required>
                        <option value="">-- Choose Package --</option>
                        <?php foreach ($packages as $pkg): ?>
                            <option value="<?php echo $pkg['id']; ?>">
                                <?php echo htmlspecialchars($pkg['name']); ?> - <?php echo $pkg['duration_days']; ?> days (<?php echo $pkg['bandwidth_gb']; ?>GB)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="start_date">Start Date</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <button type="submit" class="btn btn-success">Create Subscription</button>
            </form>
        </div>
    </div>

</body>
</html>