<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';

secure_session_start();
require_role('superadmin');

$errors = [];
$success_message = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token. Please try again.';
    } else {
        if (isset($_POST['action'])) {
            $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
            $ip_address = filter_input(INPUT_POST, 'ip_address', FILTER_SANITIZE_STRING);
            $country = filter_input(INPUT_POST, 'country', FILTER_SANITIZE_STRING);
            $capacity = filter_input(INPUT_POST, 'capacity', FILTER_VALIDATE_INT);
            $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);

            if ($_POST['action'] === 'add') {
                // Add new server
                $stmt = $mysqli->prepare("INSERT INTO vpn_servers (name, ip_address, country, capacity, status) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param('sssis', $name, $ip_address, $country, $capacity, $status);
                if ($stmt->execute()) {
                    log_action("Added VPN server: $name ($ip_address)", 'info');
                    $success_message = 'VPN Server added successfully!';
                } else {
                    $errors[] = 'Failed to add VPN Server: ' . $mysqli->error;
                }
                $stmt->close();
            } elseif ($_POST['action'] === 'edit' && isset($_POST['id'])) {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                $stmt = $mysqli->prepare("UPDATE vpn_servers SET name=?, ip_address=?, country=?, capacity=?, status=? WHERE id=?");
                $stmt->bind_param('sssisi', $name, $ip_address, $country, $capacity, $status, $id);
                if ($stmt->execute()) {
                    log_action("Updated VPN server: $name (ID: $id)", 'info');
                    $success_message = 'VPN Server updated successfully!';
                } else {
                    $errors[] = 'Failed to update VPN Server: ' . $mysqli->error;
                }
                $stmt->close();
            } elseif ($_POST['action'] === 'delete' && isset($_POST['id'])) {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                $stmt = $mysqli->prepare("DELETE FROM vpn_servers WHERE id=?");
                $stmt->bind_param('i', $id);
                if ($stmt->execute()) {
                    log_action("Deleted VPN server ID: $id", 'info');
                    $success_message = 'VPN Server deleted successfully!';
                } else {
                    $errors[] = 'Failed to delete VPN Server: ' . $mysqli->error;
                }
                $stmt->close();
            }
        }
    }
}

// Get all VPN servers
$result = $mysqli->query("SELECT * FROM vpn_servers ORDER BY name ASC");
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
    <title>Manage VPN Servers - VPN Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--success-bg-color); padding: 20px; border-radius: 8px; border: 1px solid var(--success-border-color); }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .data-table th, .data-table td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        .data-table th { background-color: var(--secondary-color); color: white; }
        .btn { padding: 8px 12px; margin: 2px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        .btn-edit { background-color: #3498db; color: white; }
        .btn-delete { background-color: #e74c3c; color: white; }
        .btn-add { background-color: #2ecc71; color: white; margin-bottom: 20px; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4); }
        .modal-content { background-color: white; margin: 5% auto; padding: 20px; border-radius: 8px; width: 40%; min-width: 300px; }
        .close { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close:hover { color: black; }
        form { display: grid; gap: 15px; }
        .status-online { color: #2ecc71; font-weight: bold; }
        .status-offline { color: #e74c3c; font-weight: bold; }
        .status-maintenance { color: #f39c12; font-weight: bold; }
    </style>
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>VPN Panel</h2>
        <nav>
            <a href="/admin/index.php">Dashboard</a>
            <a href="/admin/users.php">Users</a>
            <a href="/admin/resellers.php">Resellers</a>
            <a href="/admin/servers.php" class="active">VPN Servers</a>
            <a href="/admin/packages.php">Packages</a>
            <a href="/admin/logs.php">System Logs</a>
            <a href="/admin/settings.php">Settings</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>VPN Server Management</h1>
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

            <button class="btn btn-add" onclick="document.getElementById('addModal').style.display='block'">Add New VPN Server</button>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>IP Address</th>
                        <th>Country</th>
                        <th>Capacity</th>
                        <th>Current Load</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($servers as $server): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($server['name']); ?></td>
                            <td><?php echo htmlspecialchars($server['ip_address']); ?></td>
                            <td><?php echo htmlspecialchars($server['country']); ?></td>
                            <td><?php echo htmlspecialchars($server['capacity']); ?></td>
                            <td><?php echo htmlspecialchars($server['current_load']); ?></td>
                            <td class="status-<?php echo htmlspecialchars($server['status']); ?>"><?php echo ucfirst(htmlspecialchars($server['status'])); ?></td>
                            <td><?php echo date('M j, Y', strtotime($server['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-edit" onclick="editServer(<?php echo $server['id']; ?>)" data-id="<?php echo $server['id']; ?>" data-name="<?php echo htmlspecialchars($server['name']); ?>" data-ip="<?php echo htmlspecialchars($server['ip_address']); ?>" data-country="<?php echo htmlspecialchars($server['country']); ?>" data-capacity="<?php echo $server['capacity']; ?>" data-status="<?php echo htmlspecialchars($server['status']); ?>">Edit</button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this server?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $server['id']; ?>">
                                    <button type="submit" class="btn btn-delete">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="document.getElementById('addModal').style.display='none'">&times;</span>
            <h2>Add VPN Server</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label for="name">Server Name</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="ip_address">IP Address</label>
                    <input type="text" id="ip_address" name="ip_address" required>
                </div>
                <div class="form-group">
                    <label for="country">Country</label>
                    <input type="text" id="country" name="country" required>
                </div>
                <div class="form-group">
                    <label for="capacity">Capacity</label>
                    <input type="number" id="capacity" name="capacity" required min="1">
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="online">Online</option>
                        <option value="offline">Offline</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-add">Add Server</button>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="document.getElementById('editModal').style.display='none'">&times;</span>
            <h2>Edit VPN Server</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_id" name="id">
                <div class="form-group">
                    <label for="edit_name">Server Name</label>
                    <input type="text" id="edit_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="edit_ip_address">IP Address</label>
                    <input type="text" id="edit_ip_address" name="ip_address" required>
                </div>
                <div class="form-group">
                    <label for="edit_country">Country</label>
                    <input type="text" id="edit_country" name="country" required>
                </div>
                <div class="form-group">
                    <label for="edit_capacity">Capacity</label>
                    <input type="number" id="edit_capacity" name="capacity" required min="1">
                </div>
                <div class="form-group">
                    <label for="edit_status">Status</label>
                    <select id="edit_status" name="status" required>
                        <option value="online">Online</option>
                        <option value="offline">Offline</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-edit">Update Server</button>
            </form>
        </div>
    </div>

    <script>
        function editServer(id) {
            const btn = document.querySelector(`[data-id='${id}']`);
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = btn.dataset.name;
            document.getElementById('edit_ip_address').value = btn.dataset.ip;
            document.getElementById('edit_country').value = btn.dataset.country;
            document.getElementById('edit_capacity').value = btn.dataset.capacity;
            document.getElementById('edit_status').value = btn.dataset.status;
            document.getElementById('editModal').style.display='block';
        }
    </script>
</body>
</html>