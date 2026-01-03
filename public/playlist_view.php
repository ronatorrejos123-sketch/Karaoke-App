<?php
require_once __DIR__ . '/../app/core/autoloader.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$playlist_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

$playlistController = new PlaylistController();
$playlist = $playlistController->get($playlist_id, $user_id);

if (!$playlist) {
    header("Location: playlists.php");
    exit;
}

$songs_in_playlist = $playlistController->getSongs($playlist_id, $user_id);
$song_model = new Song();
$all_songs = $song_model->findAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::validate_token($_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        try {
            if (isset($_POST['add_song'])) {
                $playlistController->addSong($playlist_id, $_POST['song_id'], $user_id);
            } elseif (isset($_POST['remove_song'])) {
                $playlistController->removeSong($playlist_id, $_POST['song_id'], $user_id);
            }
            $success = "Playlist updated successfully!";
            $songs_in_playlist = $playlistController->getSongs($playlist_id, $user_id); // Refresh
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}


$page_title = 'Playlist: ' . htmlspecialchars($playlist['name']);
include __DIR__ . '/../app/views/layouts/header.php';
?>

<h2>Playlist: <?php echo htmlspecialchars($playlist['name']); ?></h2>
<a href="playlists.php">&laquo; Back to all playlists</a>

<hr>

<?php if ($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
<?php if ($success) echo "<div class='alert alert-success'>$success</div>"; ?>

<div class="row">
    <!-- Songs in this Playlist -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">Songs in this Playlist</div>
            <ul class="list-group list-group-flush">
                <?php if (empty($songs_in_playlist)): ?>
                    <li class="list-group-item">This playlist is empty.</li>
                <?php else: ?>
                    <?php foreach ($songs_in_playlist as $song): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?php echo htmlspecialchars($song['title']); ?> by <?php echo htmlspecialchars($song['artist']); ?>
                            <form method="POST" style="display: inline;">
                                <?php echo CSRF::csrf_field(); ?>
                                <input type="hidden" name="song_id" value="<?php echo $song['id']; ?>">
                                <button type="submit" name="remove_song" class="btn btn-danger btn-sm">&times;</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <!-- Add Songs to Playlist -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">Add Songs from Library</div>
            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                <form method="POST">
                    <?php echo CSRF::csrf_field(); ?>
                    <div class="form-group">
                        <label for="song_id">Select a song to add:</label>
                        <select name="song_id" class="form-control">
                            <?php
                            $playlist_song_ids = array_column($songs_in_playlist, 'id');
                            foreach ($all_songs as $song):
                                if (!in_array($song['id'], $playlist_song_ids)): ?>
                                    <option value="<?php echo $song['id']; ?>">
                                        <?php echo htmlspecialchars($song['title']); ?> by <?php echo htmlspecialchars($song['artist']); ?>
                                    </option>
                            <?php
                                endif;
                            endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="add_song" class="btn btn-primary">Add Song</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../app/views/layouts/footer.php'; ?>
