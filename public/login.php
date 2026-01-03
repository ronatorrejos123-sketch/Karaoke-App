<?php
require_once __DIR__ . '/../app/core/autoloader.php';

$authController = new AuthController();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::validate_token($_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        $username = $_POST['username'];
        $password = $_POST['password'];

        $user = $authController->login($username, $password);

        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Invalid username or password.";
        }
    }
}

$page_title = 'Login - Karaoke Web App';
include __DIR__ . '/../app/views/layouts/header.php';
?>

<div class="login-container">
    <h2 class="text-center mb-4">Login</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="POST">
            <?php echo CSRF::csrf_field(); ?>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" class="form-control" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
        <div class="text-center mt-3">
            <p>Don't have an account? <a href="register.php">Register here</a></p>
        </div>
</div>

<?php include __DIR__ . '/../app/views/layouts/footer.php'; ?>
