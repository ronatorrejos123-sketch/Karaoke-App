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
        $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING);
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $role = filter_input(INPUT_POST, 'role', FILTER_SANITIZE_STRING);
        $reseller_id = filter_input(INPUT_POST, 'reseller_id', FILTER_VALIDATE_INT);

        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'add') {
                $password = $_POST['password'] ?? '';
                if (strlen($password) < 8) {
                    $errors[] = 'Password must be at least 8 characters long.';
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $mysqli->prepare("INSERT INTO users (username, password, email, role, reseller_id) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param('ssssi', $username, $hashed_password, $email, $role, $reseller_id);
                    if ($stmt->execute()) {
                        $success_message = 'User added successfully!';
                    } else {
                        $errors[] = 'Failed to add user: ' . $mysqli->error;
                    }
                    $stmt->close();
                }
            } elseif ($_POST['action'] === 'edit' && isset($_POST['id'])) {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                $stmt = $mysqli->prepare("UPDATE users SET username=?, email=?, role=?, reseller_id=? WHERE id=?");
                $stmt->bind_param('sssii', $username, $email, $role, $reseller_id, $id);
                if ($stmt->execute()) {
                    $success_message = 'User updated successfully!';
                } else {
                    $errors[] = 'Failed to update user: ' . $mysqli->error;
                }
                $stmt->close();

                // Update password if provided
                if (!empty($_POST['password'])) {
                    $password = $_POST['password'];
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $mysqli->prepare("UPDATE users SET password=? WHERE id=?");
                    $stmt->bind_param('si', $hashed_password, $id);
                    $stmt->execute();
                    $stmt->close();
                }
            } elseif ($_POST['action'] === 'delete' && isset($_POST['id'])) {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                $stmt = $mysqli->prepare("DELETE FROM users WHERE id=?");
                $stmt->bind_param('i', $id);
                if ($stmt->execute()) {
                    $success_message = 'User deleted successfully!';
                } else {
                    $errors[] = 'Failed to delete user: ' . $mysqli->error;
                }
                $stmt->close();
            }
        }
    }
}

// Get all users with their resellers
$result = $mysqli->query("SELECT u.*, r.username as reseller_name FROM users u LEFT JOIN users r ON u.reseller_id = r.id ORDER BY u.role ASC, u.username ASC");
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

// Get all resellers for dropdown
$result = $mysqli->query("SELECT id, username FROM users WHERE role = 'reseller' ORDER BY username ASC");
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
    <title>Manage Users - VPN Panel</title>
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
        .role-superadmin { color: #9b59b6; font-weight: bold; }
        .role-reseller { color: #3498db; font-weight: bold; }
        .role-user { color: #2ecc71; font-weight: bold; }
        input[type="password"].form-control { width: 100%; }
    </style>
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>VPN Panel</h2>
        <nav>
            <a href="/admin/index.php">Dashboard</a>
            <a href="/admin/users.php" class="active">Users</a>
            <a href="/admin/resellers.php">Resellers</a>
            <a href="/admin/servers.php">VPN Servers</a>
            <a href="/admin/packages.php">Packages</a>
            <a href="/admin/logs.php">System Logs</a>
            <a href="/admin/settings.php">Settings</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>User Management</h1>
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

            <button class="btn btn-add" onclick="document.getElementById('addModal').style.display='block'">Add New User</button>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Reseller</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td class="role-<?php echo htmlspecialchars($user['role']); ?>"><?php echo ucfirst(htmlspecialchars($user['role'])); ?></td>
                            <td><?php echo $user['reseller_name'] ? htmlspecialchars($user['reseller_name']) : 'None'; ?></td>
                            <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-edit" onclick="editUser(<?php echo $user['id']; ?>)" data-id="<?php echo $user['id']; ?>" data-username="<?php echo htmlspecialchars($user['username']); ?>" data-email="<?php echo htmlspecialchars($user['email']); ?>" data-role="<?php echo htmlspecialchars($user['role']); ?>" data-reseller="<?php echo $user['reseller_id'] ?? ''; ?>">Edit</button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user? This will also delete all related data!');">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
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
            <h2>Add User</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required minlength="8">
                </div>
                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        <option value="user">User</option>
                        <option value="reseller">Reseller</option>
                        <option value="superadmin">Super Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="reseller_id">Assign to Reseller (optional)</label>
                    <select id="reseller_id" name="reseller_id">
                        <option value="">None (N/A for reseller roles)</option>
                        <?php foreach ($resellers as $reseller): ?>
                            <option value="<?php echo $reseller['id']; ?>"><?php echo htmlspecialchars($reseller['username']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-add">Add User</button>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="document.getElementById('editModal').style.display='none'">&times;</span>
            <h2>Edit User</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_id" name="id">
                <div class="form-group">
                    <label for="edit_username">Username</label>
                    <input type="text" id="edit_username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="edit_email">Email</label>
                    <input type="email" id="edit_email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="edit_password">New Password (Leave blank to keep current)</label>
                    <input type="password" id="edit_password" name="password" minlength="8">
                </div>
                <div class="form-group">
                    <label for="edit_role">Role</label>
                    <select id="edit_role" name="role" required>
                        <option value="user">User</option>
                        <option value="reseller">Reseller</option>
                        <option value="superadmin">Super Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_reseller_id">Assign to Reseller (optional)</label>
                    <select id="edit_reseller_id" name="reseller_id">
                        <option value="">None (N/A for reseller roles)</option>
                        <?php foreach ($resellers as $reseller): ?>
                            <option value="<?php echo $reseller['id']; ?>"><?php echo htmlspecialchars($reseller['username']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-edit">Update User</button>
            </form>
        </div>
    </div>

    <script>
        function editUser(id) {
            const btn = document.querySelector(`[data-id='${id}']`);
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_username').value = btn.dataset.username;
            document.getElementById('edit_email').value = btn.dataset.email;
            document.getElementById('edit_role').value = btn.dataset.role;
            document.getElementById('edit_reseller_id').value = btn.dataset.reseller || '';
            document.getElementById('editModal').style.display='block';
        }
    </script>
</body>
</html>