<?php
require_once __DIR__ . '/../app/core/autoloader.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userController = new UserController();
$user = $userController->get($_SESSION['user_id']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::validate_token($_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        try {
            $userController->update($_SESSION['user_id'], $_POST, $_FILES);
            $success = "Profile updated successfully!";
            // Refresh user data
            $user = $userController->get($_SESSION['user_id']);
            $_SESSION['username'] = $user['username']; // Update session username
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$page_title = 'My Profile - Karaoke Web App';
include __DIR__ . '/../app/views/layouts/header.php';
?>

<div class="row">
    <div class="col-md-6 offset-md-3">
        <div class="card">
            <div class="card-header">
                <h2>Edit Profile</h2>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <div class="text-center mb-4">
                    <img src="uploads/avatars/<?php echo htmlspecialchars($user['avatar']); ?>" class="rounded-circle" width="150" height="150" alt="Current Avatar">
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <?php echo CSRF::csrf_field(); ?>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="avatar">Change Avatar</label>
                        <input type="file" class="form-control-file" id="avatar" name="avatar">
                        <small class="form-text text-muted">Leave blank to keep your current avatar. Max size: 2MB.</small>
                    </div>

                    <hr>

                    <div class="form-group">
                        <label for="password">New Password</label>
                        <input type="password" class="form-control" id="password" name="password">
                        <small class="form-text text-muted">Leave blank to keep your current password.</small>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Update Profile</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../app/views/layouts/footer.php'; ?>
