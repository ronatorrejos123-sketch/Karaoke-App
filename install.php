<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
<?php
$errors = [];
$success_message = '';

// 1. Check PHP Version
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    $errors[] = 'PHP version 7.4.0 or higher is required. You are running ' . PHP_VERSION . '.';
}

// 2. Check for MySQLi extension
if (!extension_loaded('mysqli')) {
    $errors[] = 'The MySQLi extension is not enabled. Please enable it in your php.ini file.';
}

// 3. Check if the root directory is writable for config.php
if (!is_writable(__DIR__)) {
    $errors[] = 'The root directory (' . __DIR__ . ') is not writable. Please adjust permissions to allow config.php and .htaccess creation.';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install']) && empty($errors)) {
    // --- 1. Sanitize and retrieve POST data ---
    $db_host = filter_input(INPUT_POST, 'db_host', FILTER_SANITIZE_STRING);
    $db_name = filter_input(INPUT_POST, 'db_name', FILTER_SANITIZE_STRING);
    $db_user = filter_input(INPUT_POST, 'db_user', FILTER_SANITIZE_STRING);
    $db_pass = filter_input(INPUT_POST, 'db_pass', FILTER_SANITIZE_STRING);
    $admin_user = filter_input(INPUT_POST, 'admin_user', FILTER_SANITIZE_STRING);
    $admin_pass = filter_input(INPUT_POST, 'admin_pass', FILTER_SANITIZE_STRING);

    // --- 2. Validate input ---
    if (empty($db_host) || empty($db_name) || empty($db_user) || empty($admin_user) || empty($admin_pass)) {
        $errors[] = "All fields are required.";
    }

    if (strlen($admin_pass) < 8) {
        $errors[] = "Admin password must be at least 8 characters long.";
    }

    if (empty($errors)) {
        // --- 3. Connect to MySQL and create database ---
        // Use @ to suppress warnings, we'll handle errors manually
        @$mysqli = new mysqli($db_host, $db_user, $db_pass);

        if ($mysqli->connect_error) {
            $errors[] = "Database connection failed: " . $mysqli->connect_error;
        } else {
            // Create Database
            $create_db_sql = "CREATE DATABASE IF NOT EXISTS `" . $mysqli->real_escape_string($db_name) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";
            if (!$mysqli->query($create_db_sql)) {
                $errors[] = "Error creating database: " . $mysqli->error;
            } else {
                // Select the new database
                $mysqli->select_db($db_name);

                // --- 4. Define and create tables ---
                $sql_schema = "
                CREATE TABLE IF NOT EXISTS `users` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `username` VARCHAR(50) NOT NULL UNIQUE,
                    `password` VARCHAR(255) NOT NULL,
                    `email` VARCHAR(100) NOT NULL UNIQUE,
                    `role` ENUM('superadmin', 'reseller', 'user') NOT NULL,
                    `reseller_id` INT UNSIGNED NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (`reseller_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS `vpn_servers` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `name` VARCHAR(100) NOT NULL,
                    `ip_address` VARCHAR(45) NOT NULL UNIQUE,
                    `country` VARCHAR(50) NOT NULL,
                    `capacity` INT UNSIGNED NOT NULL DEFAULT 100,
                    `current_load` INT UNSIGNED NOT NULL DEFAULT 0,
                    `status` ENUM('online', 'offline', 'maintenance') NOT NULL DEFAULT 'online',
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS `packages` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `name` VARCHAR(100) NOT NULL,
                    `price` DECIMAL(10, 2) NOT NULL,
                    `duration_days` INT UNSIGNED NOT NULL,
                    `bandwidth_gb` INT UNSIGNED NOT NULL,
                    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
                    `created_by` INT UNSIGNED NOT NULL,
                    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS `subscriptions` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT UNSIGNED NOT NULL,
                    `package_id` INT UNSIGNED NOT NULL,
                    `start_date` DATE NOT NULL,
                    `end_date` DATE NOT NULL,
                    `bandwidth_used_gb` DECIMAL(10, 3) NOT NULL DEFAULT 0.0,
                    `status` ENUM('active', 'expired', 'cancelled') NOT NULL DEFAULT 'active',
                    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
                    FOREIGN KEY (`package_id`) REFERENCES `packages`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS `transactions` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT UNSIGNED NOT NULL,
                    `subscription_id` INT UNSIGNED NULL,
                    `amount` DECIMAL(10, 2) NOT NULL,
                    `gateway` VARCHAR(50) NOT NULL,
                    `transaction_id` VARCHAR(255) NOT NULL UNIQUE,
                    `status` ENUM('pending', 'completed', 'failed') NOT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
                    FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS `system_logs` (
                    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT UNSIGNED NULL,
                    `action` VARCHAR(255) NOT NULL,
                    `level` ENUM('info', 'warning', 'error') NOT NULL,
                    `ip_address` VARCHAR(45),
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                ";

                if (!$mysqli->multi_query($sql_schema)) {
                    $errors[] = "Error creating tables: " . $mysqli->error;
                } else {
                    // Important: Clear results from multi_query
                    while ($mysqli->next_result()) {
                        if ($res = $mysqli->store_result()) {
                            $res->free();
                        }
                    }

                    // --- 5. Create Super Admin user ---
                    $hashed_password = password_hash($admin_pass, PASSWORD_DEFAULT);
                    // Create a placeholder email; the user can change it later.
                    $admin_email = 'admin@' . preg_replace('/[^a-zA-Z0-9.-]/', '', $db_host) . '.local';

                    $stmt = $mysqli->prepare("INSERT INTO `users` (`username`, `password`, `email`, `role`) VALUES (?, ?, ?, 'superadmin')");

                    if ($stmt) {
                        $stmt->bind_param("sss", $admin_user, $hashed_password, $admin_email);
                        if ($stmt->execute()) {
                            // This is a multi-step success, final message will be set after config generation
                            $success_message = "Database, tables, and admin user created successfully!";

                            // --- 6. Generate config.php ---
                            $config_content = "<?php
// Database Configuration
define('DB_HOST', '" . addslashes($db_host) . "');
define('DB_NAME', '" . addslashes($db_name) . "');
define('DB_USER', '" . addslashes($db_user) . "');
define('DB_PASS', '" . addslashes($db_pass) . "');

// Site Configuration
define('SITE_URL', '" . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . "://" . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . "');
define('SESSION_LIFETIME', 1800); // 30 minutes
?>";

                            if (!file_put_contents('config.php', $config_content)) {
                                $errors[] = "Could not write to config.php. Please check file permissions.";
                            } else {
                                // --- 7. Generate .htaccess ---
                                $htaccess_content = "
# Deny access to sensitive files
<Files 'config.php'>
    Order allow,deny
    Deny from all
</Files>
<Files 'install.php'>
    Order allow,deny
    Deny from all
</Files>

# SEO Friendly URLs & Routing
RewriteEngine On
RewriteBase " . rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . "/
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
# Add routing rules here in the future
# RewriteRule ^(.*)$ index.php?route=$1 [L,QSA]

# Security Headers
Header set X-Content-Type-Options 'nosniff'
Header set X-Frame-Options 'SAMEORIGIN'
Header set X-XSS-Protection '1; mode=block'
";
                                if (!file_put_contents('.htaccess', $htaccess_content)) {
                                    $errors[] = "Could not write to .htaccess. Please check file permissions.";
                                } else {
                                    $success_message = "Installation complete! Your config.php and .htaccess files have been created. <strong>For security, please delete install.php immediately.</strong>";
                                    // Hide the form on success
                                    $installation_complete = true;
                                }
                            }

                        } else {
                            $errors[] = "Failed to create Super Admin account: " . $stmt->error;
                        }
                        $stmt->close();
                    } else {
                        $errors[] = "Failed to prepare admin user statement: " . $mysqli->error;
                    }
                }
            }
            $mysqli->close();
        }
    }
}
?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VPN Management Panel - Installation</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.6;
            background-color: #f4f7f9;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .message {
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
            border: 1px solid transparent;
        }
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }
        h1 {
            color: #2c3e50;
            text-align: center;
            border-bottom: 2px solid #e0e0e0;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        form {
            display: grid;
            grid-gap: 20px;
        }
        label {
            font-weight: bold;
            color: #555;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box; /* Important */
            transition: border-color 0.2s;
        }
        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: #3498db;
            outline: none;
        }
        button {
            background-color: #3498db;
            color: white;
            padding: 15px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        button:hover {
            background-color: #2980b9;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        fieldset {
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        legend {
            font-weight: bold;
            color: #3498db;
            padding: 0 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Installation</h1>

        <?php if (!empty($success_message) && empty($errors)): ?>
            <div class="message success">
                <?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="message error">
                <strong>Environment Check Failed!</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
                <p>Please resolve the issues above and refresh the page to continue.</p>
            </div>
        <?php elseif (empty($installation_complete)): ?>
            <form action="install.php" method="post">
            <fieldset>
                <legend>Database Configuration</legend>
                <div class="form-group">
                    <label for="db_host">Database Host</label>
                    <input type="text" id="db_host" name="db_host" value="localhost" required>
                </div>
                <div class="form-group">
                    <label for="db_name">Database Name</label>
                    <input type="text" id="db_name" name="db_name" required>
                </div>
                <div class="form-group">
                    <label for="db_user">Database User</label>
                    <input type="text" id="db_user" name="db_user" required>
                </div>
                <div class="form-group">
                    <label for="db_pass">Database Password</label>
                    <input type="password" id="db_pass" name="db_pass">
                </div>
            </fieldset>

            <fieldset>
                <legend>Super Admin Account</legend>
                <div class="form-group">
                    <label for="admin_user">Admin Username</label>
                    <input type="text" id="admin_user" name="admin_user" required>
                </div>
                <div class="form-group">
                    <label for="admin_pass">Admin Password</label>
                    <input type="password" id="admin_pass" name="admin_pass" required>
                </div>
            </fieldset>

            <button type="submit" name="install">Install Now</button>
        </form>
        <?php endif; ?>
    </div>
</body>
</html>
