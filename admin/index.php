<?php
require_once __DIR__ . '/../includes/auth.php';

secure_session_start();
require_role('superadmin');

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    logout();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard - VPN Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <h2>VPN Panel</h2>
        <nav>
            <a href="/admin/index.php" class="active">Dashboard</a>
            <a href="#">Resellers</a>
            <a href="#">Servers</a>
            <a href="#">Packages</a>
            <a href="#">Users</a>
            <a href="#">Settings</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <h1>Dashboard</h1>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="?action=logout">Logout</a>
            </div>
        </header>

        <section class="content">
            <!-- Main dashboard content will go here -->
            <h2>System Overview</h2>
            <p>Welcome to the Super Admin dashboard. Here you can manage the entire VPN system.</p>
        </section>
    </main>

</body>
</html>
