<?php
require_once __DIR__ . '/../app/core/autoloader.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$song_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$songController = new SongController();
$song = $songController->get($song_id);

if (!$song) {
    header("Location: songs.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::validate_token($_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        try {
            $songController->update($song_id, $_POST);
            $success = "Song updated successfully!";
            $song = $songController->get($song_id); // Refresh data
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$page_title = 'Edit Song: ' . htmlspecialchars($song['title']);
include __DIR__ . '/../app/views/layouts/header.php';
?>

<h2>Edit Song: <?php echo htmlspecialchars($song['title']); ?></h2>
<a href="songs.php">&laquo; Back to Song List</a>

<hr>

<?php if ($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
<?php if ($success) echo "<div class='alert alert-success'>$success</div>"; ?>

<form method="POST">
    <?php echo CSRF::csrf_field(); ?>
    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="title">Title</label>
            <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($song['title']); ?>" required>
        </div>
        <div class="form-group col-md-6">
            <label for="artist">Artist</label>
            <input type="text" class="form-control" id="artist" name="artist" value="<?php echo htmlspecialchars($song['artist']); ?>" required>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="genre">Genre</label>
            <input type="text" class="form-control" id="genre" name="genre" value="<?php echo htmlspecialchars($song['genre']); ?>">
        </div>
        <div class="form-group col-md-6">
            <label for="difficulty">Difficulty</label>
            <select id="difficulty" name="difficulty" class="form-control">
                <option value="easy" <?php if ($song['difficulty'] == 'easy') echo 'selected'; ?>>Easy</option>
                <option value="medium" <?php if ($song['difficulty'] == 'medium') echo 'selected'; ?>>Medium</option>
                <option value="hard" <?php if ($song['difficulty'] == 'hard') echo 'selected'; ?>>Hard</option>
            </select>
        </div>
    </div>
    <div class="form-group">
        <label for="lyrics">Lyrics (with timestamps)</label>
        <textarea class="form-control" id="lyrics" name="lyrics" rows="10"><?php
            $lyrics_lines = explode("\n", htmlspecialchars($song['lyrics']));
            $timestamps = json_decode($song['timestamps'], true);
            $output = '';
            foreach ($lyrics_lines as $i => $line) {
                if (isset($timestamps[$i])) {
                    $time = $timestamps[$i];
                    $minutes = floor($time / 60);
                    $seconds = $time - ($minutes * 60);
                    $output .= sprintf("[%02d:%05.2f] %s\n", $minutes, $seconds, $line);
                }
            }
            echo $output;
        ?></textarea>
    </div>

    <button type="submit" class="btn btn-primary">Save Changes</button>
</form>

<?php include __DIR__ . '/../app/views/layouts/footer.php'; ?>
