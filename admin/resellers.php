<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';

secure_session_start();
require_role('superadmin');

$errors = [];
$success_message = '';

// Handle reseller-specific operations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'toggle_status' && isset($_POST['id'])) {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $stmt = $mysqli->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ? AND role = 'reseller'");
            $stmt->bind_param('i', $id);
            if ($stmt->execute()) {
                $success_message = 'Reseller status updated successfully!';
            } else {
                $errors[] = 'Failed to update reseller status: ' . $mysqli->error;
            }
            $stmt->close();
        }
    }
}

// Get all resellers with their stats
$result = $mysqli->query("SELECT 
    u.id, u.username, u.email, u.created_at, u.is_active,
    (SELECT COUNT(*) FROM users WHERE reseller_id = u.id) as total_users,
    (SELECT COUNT(*) FROM subscriptions s JOIN users su ON s.user_id = su.id WHERE su.reseller_id = u.id) as total_subscriptions,
    (SELECT COALESCE(SUM(amount), 0) FROM transactions t JOIN users tu ON t.user_id = tu.id WHERE tu.reseller_id = u.id AND t.status = 'completed') as total_revenue
FROM users u 
WHERE u.role = 'reseller' 
ORDER BY u.username ASC");

$resellers = [];
while ($row = $result->fetch_assoc()) {
    $resellers[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Resellers - VPN Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--success-bg-color); padding: 20px; border-radius: 8px; border: 1px solid var(--success-border-color); }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .data-table th, .data-table td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        .data-table th { background-color: var(--secondary-color); color: white; }
        .btn { padding: 8px 12px; margin: 2px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        .btn-edit { background-color: #3498db; color: white; }
        .btn-toggle { background-color: #f39c12; color: white; }
        .status-active { color: #2ecc71; font-weight: bold; }
        .status-inactive { color: #e74c3c; font-weight: bold; }
    </style>
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>VPN Panel</h2>
        <nav>
            <a href="/admin/index.php">Dashboard</a>
            <a href="/admin/users.php">Users</a>
            <a href="/admin/resellers.php" class="active">Resellers</a>
            <a href="/admin/servers.php">VPN Servers</a>
            <a href="/admin/packages.php">Packages</a>
            <a href="/admin/logs.php">System Logs</a>
            <a href="/admin/settings.php">Settings</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>Reseller Management</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="/admin/index.php?action=logout">Logout</a>
            </div>
        </header>

        <section class="content">
            <?php if (!empty($success_message)): ?>
                <div class="message success">
                    <p><?php echo htmlspecialchars($success_message); ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="message error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <p><a href="/admin/users.php" class="btn btn-edit">Add/Edit Reseller Users</a></p>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Users</th>
                        <th>Subscriptions</th>
                        <th>Total Revenue</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resellers as $reseller): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($reseller['username']); ?></td>
                            <td><?php echo htmlspecialchars($reseller['email']); ?></td>
                            <td><?php echo $reseller['total_users']; ?></td>
                            <td><?php echo $reseller['total_subscriptions']; ?></td>
                            <td>$<?php echo number_format($reseller['total_revenue'], 2); ?></td>
                            <td class="status-<?php echo $reseller['is_active'] ? 'active' : 'inactive'; ?>"><?php echo $reseller['is_active'] ? 'Active' : 'Inactive'; ?></td>
                            <td><?php echo date('M j, Y', strtotime($reseller['created_at'])); ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?php echo $reseller['id']; ?>">
                                    <button type="submit" class="btn btn-toggle" onclick="return confirm('Are you sure you want to toggle this reseller status?');">
                                        <?php echo $reseller['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

</body>
</html>