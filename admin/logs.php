<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';

secure_session_start();
require_role('superadmin');

$limit = 100;
$page = isset($_GET['page']) ? filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) : 1;
$offset = ($page - 1) * $limit;

// Get total logs count
$total_result = $mysqli->query("SELECT COUNT(*) as total FROM system_logs");
$total_row = $total_result->fetch_assoc();
$total_logs = $total_row['total'];
$total_pages = ceil($total_logs / $limit);

// Get paginated logs
$stmt = $mysqli->prepare("SELECT 
    l.*, 
    u.username 
FROM system_logs l 
LEFT JOIN users u ON l.user_id = u.id 
ORDER BY l.created_at DESC 
LIMIT ? OFFSET ?");
$stmt->bind_param('ii', $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
$logs = [];
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Logs - VPN Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .data-table th, .data-table td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        .data-table th { background-color: var(--secondary-color); color: white; }
        .level-info { color: #3498db; }
        .level-warning { color: #f39c12; }
        .level-error { color: #e74c3c; }
        .pagination { margin-top: 20px; text-align: center; }
        .pagination a, .pagination span { padding: 8px 12px; margin: 2px; border: 1px solid #ddd; text-decoration: none; }
        .pagination span { background-color: var(--primary-color); color: white; }
        .truncate { max-width: 400px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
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
            <a href="/admin/logs.php" class="active">System Logs</a>
            <a href="/admin/settings.php">Settings</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>System Logs</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="/admin/index.php?action=logout">Logout</a>
            </div>
        </header>

        <section class="content">
            <p>Total Logs: <?php echo number_format($total_logs); ?></p>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Level</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?></td>
                            <td><?php echo $log['username'] ? htmlspecialchars($log['username']) : 'System'; ?></td>
                            <td class="truncate" title="<?php echo htmlspecialchars($log['action']); ?>"><?php echo htmlspecialchars($log['action']); ?></td>
                            <td class="level-<?php echo htmlspecialchars($log['level']); ?>"><?php echo ucfirst(htmlspecialchars($log['level'])); ?></td>
                            <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>">Previous</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>">Next</a>
                <?php endif; ?>
            </div>
        </section>
    </main>

</body>
</html>