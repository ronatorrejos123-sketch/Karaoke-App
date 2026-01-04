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
            $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
            $duration_days = filter_input(INPUT_POST, 'duration_days', FILTER_VALIDATE_INT);
            $bandwidth_gb = filter_input(INPUT_POST, 'bandwidth_gb', FILTER_VALIDATE_INT);
            $is_active = isset($_POST['is_active']) ? 1 : 0;

            if ($_POST['action'] === 'add') {
            // Add new package
            $stmt = $mysqli->prepare("INSERT INTO packages (name, price, duration_days, bandwidth_gb, is_active, created_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('sdiiii', $name, $price, $duration_days, $bandwidth_gb, $is_active, $_SESSION['user_id']);
            if ($stmt->execute()) {
                log_action("Added package: $name", 'info');
                $success_message = 'Package added successfully!';
            } else {
                $errors[] = 'Failed to add package: ' . $mysqli->error;
            }
            $stmt->close();
            } elseif ($_POST['action'] === 'edit' && isset($_POST['id'])) {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $stmt = $mysqli->prepare("UPDATE packages SET name=?, price=?, duration_days=?, bandwidth_gb=?, is_active=? WHERE id=?");
            $stmt->bind_param('sdiiii', $name, $price, $duration_days, $bandwidth_gb, $is_active, $id);
            if ($stmt->execute()) {
                log_action("Updated package: $name (ID: $id)", 'info');
                $success_message = 'Package updated successfully!';
            } else {
                $errors[] = 'Failed to update package: ' . $mysqli->error;
            }
            $stmt->close();
            } elseif ($_POST['action'] === 'delete' && isset($_POST['id'])) {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $stmt = $mysqli->prepare("DELETE FROM packages WHERE id=?");
            $stmt->bind_param('i', $id);
            if ($stmt->execute()) {
                log_action("Deleted package ID: $id", 'info');
                $success_message = 'Package deleted successfully!';
            } else {
                $errors[] = 'Failed to delete package: ' . $mysqli->error;
            }
            $stmt->close();
            }
        }
    }
}

// Get all packages with creator info
$result = $mysqli->query("SELECT p.*, u.username as creator_name FROM packages p JOIN users u ON p.created_by = u.id ORDER BY p.is_active DESC, p.name ASC");
$packages = [];
while ($row = $result->fetch_assoc()) {
    $packages[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Packages - VPN Panel</title>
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
        .status-active { color: #2ecc71; font-weight: bold; }
        .status-inactive { color: #95a5a6; font-weight: bold; }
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
            <a href="/admin/packages.php" class="active">Packages</a>
            <a href="/admin/logs.php">System Logs</a>
            <a href="/admin/settings.php">Settings</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>Package Management</h1>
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

            <button class="btn btn-add" onclick="document.getElementById('addModal').style.display='block'">Add New Package</button>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Price ($)</th>
                        <th>Duration (Days)</th>
                        <th>Bandwidth (GB)</th>
                        <th>Active</th>
                        <th>Created By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($packages as $package): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($package['name']); ?></td>
                            <td>$<?php echo number_format($package['price'], 2); ?></td>
                            <td><?php echo htmlspecialchars($package['duration_days']); ?> days</td>
                            <td><?php echo htmlspecialchars($package['bandwidth_gb']); ?> GB</td>
                            <td class="status-<?php echo $package['is_active'] ? 'active' : 'inactive'; ?>"><?php echo $package['is_active'] ? 'Yes' : 'No'; ?></td>
                            <td><?php echo htmlspecialchars($package['creator_name']); ?></td>
                            <td>
                                <button class="btn btn-edit" onclick="editPackage(<?php echo $package['id']; ?>)" data-id="<?php echo $package['id']; ?>" data-name="<?php echo htmlspecialchars($package['name']); ?>" data-price="<?php echo $package['price']; ?>" data-duration="<?php echo $package['duration_days']; ?>" data-bandwidth="<?php echo $package['bandwidth_gb']; ?>" data-active="<?php echo $package['is_active']; ?>">Edit</button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this package?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $package['id']; ?>">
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
            <h2>Add Package</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label for="name">Package Name</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="price">Price ($)</label>
                    <input type="number" id="price" name="price" step="0.01" required min="0">
                </div>
                <div class="form-group">
                    <label for="duration_days">Duration (Days)</label>
                    <input type="number" id="duration_days" name="duration_days" required min="1">
                </div>
                <div class="form-group">
                    <label for="bandwidth_gb">Bandwidth (GB)</label>
                    <input type="number" id="bandwidth_gb" name="bandwidth_gb" required min="1">
                </div>
                <div class="form-group">
                    <label for="is_active">Active</label>
                    <input type="checkbox" id="is_active" name="is_active" value="1" checked>
                </div>
                <button type="submit" class="btn btn-add">Add Package</button>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="document.getElementById('editModal').style.display='none'">&times;</span>
            <h2>Edit Package</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_id" name="id">
                <div class="form-group">
                    <label for="edit_name">Package Name</label>
                    <input type="text" id="edit_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="edit_price">Price ($)</label>
                    <input type="number" id="edit_price" name="price" step="0.01" required min="0">
                </div>
                <div class="form-group">
                    <label for="edit_duration_days">Duration (Days)</label>
                    <input type="number" id="edit_duration_days" name="duration_days" required min="1">
                </div>
                <div class="form-group">
                    <label for="edit_bandwidth_gb">Bandwidth (GB)</label>
                    <input type="number" id="edit_bandwidth_gb" name="bandwidth_gb" required min="1">
                </div>
                <div class="form-group">
                    <label for="edit_is_active">Active</label>
                    <input type="checkbox" id="edit_is_active" name="is_active" value="1">
                </div>
                <button type="submit" class="btn btn-edit">Update Package</button>
            </form>
        </div>
    </div>

    <script>
        function editPackage(id) {
            const btn = document.querySelector(`[data-id='${id}']`);
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = btn.dataset.name;
            document.getElementById('edit_price').value = btn.dataset.price;
            document.getElementById('edit_duration_days').value = btn.dataset.duration;
            document.getElementById('edit_bandwidth_gb').value = btn.dataset.bandwidth;
            document.getElementById('edit_is_active').checked = parseInt(btn.dataset.active) === 1;
            document.getElementById('editModal').style.display='block';
        }
    </script>
</body>
</html>