<?php
require_once __DIR__ . '/../app/core/autoloader.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$playlistController = new PlaylistController();
$playlists = $playlistController->index($_SESSION['user_id']);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_playlist'])) {
    if (!CSRF::validate_token($_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        try {
            $playlistController->create($_SESSION['user_id'], $_POST['playlist_name']);
            $success = "Playlist created successfully!";
            $playlists = $playlistController->index($_SESSION['user_id']); // Refresh list
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$page_title = 'My Playlists';
include __DIR__ . '/../app/views/layouts/header.php';
?>

<h2>My Playlists</h2>

<?php if ($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
<?php if ($success) echo "<div class='alert alert-success'>$success</div>"; ?>

<div class="row">
    <!-- Create Playlist Form -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">Create a New Playlist</div>
            <div class="card-body">
                <form method="POST">
                    <?php echo CSRF::csrf_field(); ?>
                    <div class="form-group">
                        <label for="playlist_name">Playlist Name</label>
                        <input type="text" class="form-control" id="playlist_name" name="playlist_name" required>
                    </div>
                    <button type="submit" name="create_playlist" class="btn btn-primary">Create</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Playlist List -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">Your Playlists</div>
            <div class="list-group list-group-flush">
                <?php if (empty($playlists)): ?>
                    <div class="list-group-item">You don't have any playlists yet.</div>
                <?php else: ?>
                    <?php foreach ($playlists as $playlist): ?>
                        <a href="playlist_view.php?id=<?php echo $playlist['id']; ?>" class="list-group-item list-group-item-action">
                            <?php echo htmlspecialchars($playlist['name']); ?>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../app/views/layouts/footer.php'; ?>
