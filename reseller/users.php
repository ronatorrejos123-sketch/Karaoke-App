<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';

secure_session_start();
require_role('reseller');

$errors = [];
$success_message = '';
$reseller_id = $_SESSION['user_id'];

// Handle CRUD operations for user's customers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token. Please try again.';
    } else {
        $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING);
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);

        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'add') {
                $password = $_POST['password'] ?? '';
                if (strlen($password) < 8) {
                    $errors[] = 'Password must be at least 8 characters long.';
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $mysqli->prepare("INSERT INTO users (username, password, email, role, reseller_id) VALUES (?, ?, ?, 'user', ?)");
                    $stmt->bind_param('sssi', $username, $hashed_password, $email, $reseller_id);
                    if ($stmt->execute()) {
                        log_action('Reseller created new user: ' . $username, 'info', $reseller_id);
                        $success_message = 'User added successfully!';
                    } else {
                        $errors[] = 'Failed to add user: ' . $mysqli->error;
                    }
                    $stmt->close();
                }
            } elseif ($_POST['action'] === 'edit' && isset($_POST['id'])) {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                // Verify this user belongs to the reseller
                $check_stmt = $mysqli->prepare("SELECT id FROM users WHERE id=? AND reseller_id=? AND role='user'");
                $check_stmt->bind_param('ii', $id, $reseller_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->fetch_assoc()) {
                    $stmt = $mysqli->prepare("UPDATE users SET username=?, email=? WHERE id=?");
                    $stmt->bind_param('ssi', $username, $email, $id);
                    if ($stmt->execute()) {
                        log_action('Reseller updated user: ' . $username, 'info', $reseller_id);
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
                } else {
                    $errors[] = 'You can only edit your own users.';
                }
                $check_stmt->close();
            } elseif ($_POST['action'] === 'delete' && isset($_POST['id'])) {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                // Verify this user belongs to the reseller
                $check_stmt = $mysqli->prepare("SELECT username FROM users WHERE id=? AND reseller_id=? AND role='user'");
                $check_stmt->bind_param('ii', $id, $reseller_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($user = $check_result->fetch_assoc()) {
                    $stmt = $mysqli->prepare("DELETE FROM users WHERE id=?");
                    $stmt->bind_param('i', $id);
                    if ($stmt->execute()) {
                        log_action('Reseller deleted user: ' . $user['username'], 'info', $reseller_id);
                        $success_message = 'User deleted successfully!';
                    } else {
                        $errors[] = 'Failed to delete user: ' . $mysqli->error;
                    }
                    $stmt->close();
                } else {
                    $errors[] = 'You can only delete your own users.';
                }
                $check_stmt->close();
            }
        }
    }
}

// Get reseller's users
$stmt = $mysqli->prepare("SELECT u.*, 
    (SELECT COUNT(*) FROM subscriptions s WHERE s.user_id = u.id) as subscription_count
    FROM users u 
    WHERE u.reseller_id = ? AND u.role = 'user' 
    ORDER BY u.username ASC");
$stmt->bind_param('i', $reseller_id);
$stmt->execute();
$result = $stmt->get_result();
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Reseller Panel</title>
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
    </style>
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>Reseller Panel</h2>
        <nav>
            <a href="/reseller/index.php">Dashboard</a>
            <a href="/reseller/users.php" class="active">Manage Users</a>
            <a href="/reseller/packages.php">Packages</a>
            <a href="/reseller/subscriptions.php">Subscriptions</a>
            <a href="/reseller/transactions.php">Transactions</a>
            <a href="/reseller/servers.php">VPN Servers</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>My Users</h1>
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

            <button class="btn btn-add" onclick="document.getElementById('addModal').style.display='block'">Add New User</button>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Subscriptions</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo $user['subscription_count']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-edit" onclick="editUser(<?php echo $user['id']; ?>)" data-id="<?php echo $user['id']; ?>" data-username="<?php echo htmlspecialchars($user['username']); ?>" data-email="<?php echo htmlspecialchars($user['email']); ?>">Edit</button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user? This will delete all their data!');">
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
            document.getElementById('editModal').style.display='block';
        }
    </script>
</body>
</html>