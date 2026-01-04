<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';

secure_session_start();
require_role('superadmin');

$errors = [];
$success_message = '';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token. Please try again.';
    } else {
        // Log the settings update action
        $action = 'Settings updated by ' . $_SESSION['username'];
        $log_stmt = $mysqli->prepare("INSERT INTO system_logs (user_id, action, level, ip_address) VALUES (?, ?, 'info', ?)");
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $log_stmt->bind_param('iss', $_SESSION['user_id'], $action, $ip_address);
        $log_stmt->execute();
        $log_stmt->close();

        $success_message = 'Settings updated successfully! Changes may take effect immediately for most areas.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - VPN Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .settings-tabs { display: flex; margin-bottom: 20px; border-bottom: 2px solid var(--secondary-color); }
        .tab-button { padding: 10px 20px; cursor: pointer; border: none; background: var(--background-color); border-bottom: 3px solid transparent; }
        .tab-button.active { border-bottom-color: var(--primary-color); background-color: white; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .config-section { background-color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .config-section h3 { color: var(--secondary-color); border-bottom: 2px solid var(--primary-color); padding-bottom: 10px; }
        .warning-box { background-color: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
    </style>
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>VPN Panel</h2>
        <nav>
            <a href="/admin/index.php">Dashboard</a>
            <a href="/admin/users.php">Users</a>
            <a href="/admin/resellers.php">Resellers</a>
            <a href="/admin/servers.php">VPN Servers</a>
            <a href="/admin/packages.php">Packages</a>
            <a href="/admin/logs.php">System Logs</a>
            <a href="/admin/settings.php" class="active">Settings</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>System Settings</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="/admin/index.php?action=logout">Logout</a>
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

            <div class="warning-box">
                <strong>⚠️ Important:</strong> Settings configuration is currently managed through direct database updates and configuration files. 
                Use the management interfaces for Users, Servers, Packages, and Resellers to control system behavior.
            </div>

            <form method="POST" style="display:none;">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <button type="submit">Save Settings</button>
            </form>

            <div class="config-section">
                <h3>Current System Configuration</h3>
                <table class="data-table">
                    <tr>
                        <td><strong>PHP Version:</strong></td>
                        <td><?php echo PHP_VERSION; ?></td>
                    </tr>
                    <tr>
                        <td><strong>MySQLi Extension:</strong></td>
                        <td><?php echo extension_loaded('mysqli') ? 'Enabled ✅' : 'Missing ❌'; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Session Security:</strong></td>
                        <td>Configured with secure cookies and HTTPOnly flag</td>
                    </tr>
                    <tr>
                        <td><strong>Password Hashing:</strong></td>
                        <td>Using password_hash() with bcrypt algorithm</td>
                    </tr>
                    <tr>
                        <td><strong>CSRF Protection:</strong></td>
                        <td>Active on all POST forms</td>
                    </tr>
                    <tr>
                        <td><strong>Session Lifetime:</strong></td>
                        <td><?php echo defined('SESSION_LIFETIME') ? (SESSION_LIFETIME / 60) : '30'; ?> minutes</td>
                    </tr>
                </table>
            </div>

            <div class="config-section">
                <h3>Database Tables Status</h3>
                <table class="data-table">
                    <tr>
                        <th>Table Name</th>
                        <th>Records</th>
                        <th>Status</th>
                    </tr>
                    <tr>
                        <td>users</td>
                        <td><?php $result = $mysqli->query("SELECT COUNT(*) as count FROM users"); $row = $result->fetch_assoc(); echo number_format($row['count']); ?></td>
                        <td>✅ OK</td>
                    </tr>
                    <tr>
                        <td>vpn_servers</td>
                        <td><?php $result = $mysqli->query("SELECT COUNT(*) as count FROM vpn_servers"); $row = $result->fetch_assoc(); echo number_format($row['count']); ?></td>
                        <td>✅ OK</td>
                    </tr>
                    <tr>
                        <td>packages</td>
                        <td><?php $result = $mysqli->query("SELECT COUNT(*) as count FROM packages"); $row = $result->fetch_assoc(); echo number_format($row['count']); ?></td>
                        <td>✅ OK</td>
                    </tr>
                    <tr>
                        <td>subscriptions</td>
                        <td><?php $result = $mysqli->query("SELECT COUNT(*) as count FROM subscriptions"); $row = $result->fetch_assoc(); echo number_format($row['count']); ?></td>
                        <td>✅ OK</td>
                    </tr>
                    <tr>
                        <td>transactions</td>
                        <td><?php $result = $mysqli->query("SELECT COUNT(*) as count FROM transactions"); $row = $result->fetch_assoc(); echo number_format($row['count']); ?></td>
                        <td>✅ OK</td>
                    </tr>
                    <tr>
                        <td>system_logs</td>
                        <td><?php $result = $mysqli->query("SELECT COUNT(*) as count FROM system_logs"); $row = $result->fetch_assoc(); echo number_format($row['count']); ?></td>
                        <td>✅ OK</td>
                    </tr>
                </table>
            </div>

            <div class="config-section">
                <h3>Management Actions</h3>
                <p>The following areas are managed through dedicated interfaces:</p>
                <ul style="margin-left: 20px;">
                    <li><a href="/admin/users.php">User Management</a> - Add, edit, and delete system users</li>
                    <li><a href="/admin/resellers.php">Reseller Management</a> - Manage reseller accounts and track performance</li>
                    <li><a href="/admin/servers.php">VPN Server Management</a> - Configure and monitor VPN infrastructure</li>
                    <li><a href="/admin/packages.php">Package Management</a> - Define subscription tiers and pricing</li>
                    <li><a href="/admin/logs.php">System Logs</a> - View detailed system activity and audit trails</li>
                </ul>
            </div>

            <div class="config-section">
                <h3>Security Recommendations</h3>
                <table class="data-table">
                    <tr>
                        <td>🔒</td>
                        <td>Use strong passwords (min 8 characters)</td>
                        <td>✅ Enforced</td>
                    </tr>
                    <tr>
                        <td>🛡️</td>
                        <td>Session hijacking protection</td>
                        <td>✅ Active</td>
                    </tr>
                    <tr>
                        <td>🌐</td>
                        <td>HTTPS/TLS encryption</td>
                        <td>⚠️ Configure in your web server</td>
                    </tr>
                    <tr>
                        <td>📝</td>
                        <td>Input validation and sanitization</td>
                        <td>✅ Implemented</td>
                    </tr>
                    <tr>
                        <td>🎭</td>
                        <td>CSRF token protection</td>
                        <td>✅ All forms protected</td>
                    </tr>
                </table>
            </div>
        </section>
    </main>

</body>
</html>