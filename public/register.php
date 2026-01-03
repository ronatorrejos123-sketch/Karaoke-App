<?php
require_once __DIR__ . '/../app/core/autoloader.php';

$authController = new AuthController();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::validate_token($_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        $username = $_POST['username'];
        $email = $_POST['email'];
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            try {
                $authController->register($username, $email, $password);
                header("Location: login.php");
                exit;
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }
    }
}

$page_title = 'Register - Karaoke Web App';
include __DIR__ . '/../app/views/layouts/header.php';
?>

<div class="register-container">
    <h2 class="text-center mb-4">Create Account</h2>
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
                <label for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Register</button>
        </form>
        <div class="text-center mt-3">
            <p>Already have an account? <a href="login.php">Login here</a></p>
        </div>
</div>

<?php include __DIR__ . '/../app/views/layouts/footer.php'; ?>
