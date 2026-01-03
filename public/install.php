<?php
// Simple installation script for Karaoke Web Application

error_reporting(E_ALL);
ini_set('display_errors', 1);

$db_file = __DIR__ . '/../database/schema.sql';
$config_file = __DIR__ . '/../config/config.php';
$config_template_file = __DIR__ . '/../config/config.template.php';

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$error = '';
$success = '';

// Check if the config file already exists
if (file_exists($config_file) && $step < 4) {
    $step = 4; // Skip to the end if already installed
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 1) {
        // Step 1: Database Configuration
        $db_host = $_POST['db_host'];
        $db_name = $_POST['db_name'];
        $db_user = $_POST['db_user'];
        $db_pass = $_POST['db_pass'];

        // Create the config file from the template
        if (!file_exists($config_template_file)) {
            $error = "Configuration template file not found!";
        } else {
            $template = file_get_contents($config_template_file);
            $config_content = str_replace(
                ['your_db_host', 'your_db_name', 'your_db_user', 'your_db_pass', 'your_youtube_api_key'],
                [$db_host, $db_name, $db_user, $db_pass, ''],
                $template
            );
            file_put_contents($config_file, $config_content);
            $step = 2;
        }
    } elseif ($step === 2) {
        // Step 2: Test Connection and Create Database
        require_once $config_file;
        try {
            $conn = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $conn->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`");
            $success = "Database created successfully.";
            $step = 3;
        } catch (PDOException $e) {
            $error = "Database creation failed: " . $e->getMessage();
            unlink($config_file); // Revert config creation
            $step = 1;
        }
    } elseif ($step === 3) {
        // Step 3: Import a database schema
        require_once $config_file;
        try {
            $conn = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $sql = file_get_contents($db_file);
            $conn->exec($sql);
            $success = "Database schema imported successfully.";
            $step = 4;
        } catch (PDOException $e) {
            $error = "Schema import failed: " . $e->getMessage();
            $step = 2; // Go back to the previous step
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Karaoke Web App Installation</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .installer-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <div class="installer-container">
        <h2 class="text-center mb-4">Karaoke Web App Installation</h2>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <h4>Step 1: Database Configuration</h4>
            <form method="POST">
                <div class="form-group">
                    <label for="db_host">Database Host</label>
                    <input type="text" class="form-control" id="db_host" name="db_host" value="127.0.0.1" required>
                </div>
                <div class="form-group">
                    <label for="db_name">Database Name</label>
                    <input type="text" class="form-control" id="db_name" name="db_name" value="karaoke_db" required>
                </div>
                <div class="form-group">
                    <label for="db_user">Database User</label>
                    <input type="text" class="form-control" id="db_user" name="db_user" required>
                </div>
                <div class="form-group">
                    <label for="db_pass">Database Password</label>
                    <input type="password" class="form-control" id="db_pass" name="db_pass">
                </div>
                <button type="submit" class="btn btn-primary">Next</button>
            </form>
        <?php elseif ($step === 2): ?>
            <h4>Step 2: Create Database</h4>
            <p>The installer will now create the database.</p>
            <form method="POST">
                <button type="submit" class="btn btn-primary">Create Database</button>
            </form>
        <?php elseif ($step === 3): ?>
            <h4>Step 3: Import Schema</h4>
            <p>The installer will now import the database schema.</p>
            <form method="POST">
                <button type="submit" class="btn btn-primary">Import Schema</button>
            </form>
        <?php elseif ($step === 4): ?>
            <h4>Installation Complete!</h4>
            <div class="alert alert-success">
                Your Karaoke Web Application has been installed successfully.
            </div>
            <div class="alert alert-warning">
                <strong>Security Warning:</strong> Please delete this <code>install.php</code> file from your server.
            </div>
            <a href="index.php" class="btn btn-primary">Go to Home</a>
        <?php endif; ?>
    </div>
</body>
</html>
