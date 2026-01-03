<?php
require_once __DIR__ . '/../app/core/autoloader.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$songController = new SongController();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::validate_token($_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        try {
            if (isset($_POST['add_song'])) {
                $songController->add($_POST, $_FILES);
                $success = "Song added successfully!";
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'delete') {
    if (!isset($_GET['csrf_token']) || !CSRF::validate_token($_GET['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        try {
            $songController->delete($_GET['id']);
            $success = "Song deleted successfully!";
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$songs = $songController->index();

$page_title = 'Manage Songs - Karaoke Web App';
include __DIR__ . '/../app/views/layouts/header.php';
?>

<h2>Song Management</h2>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Add Song Form -->
        <div class="card mb-4">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" id="addSongTab" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="manual-tab" data-toggle="tab" href="#manual" role="tab" aria-controls="manual" aria-selected="true">Add Manually</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="youtube-tab" data-toggle="tab" href="#youtube" role="tab" aria-controls="youtube" aria-selected="false">Search YouTube</a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
             <div class="tab-content" id="addSongTabContent">
                <!-- Manual Add Form -->
             <div class="tab-pane fade show active" id="manual" role="tabpanel" aria-labelledby="manual-tab">
                <form method="POST" enctype="multipart/form-data">
                    <?php echo CSRF::csrf_field(); ?>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="title">Title</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="artist">Artist</label>
                            <input type="text" class="form-control" id="artist" name="artist" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="genre">Genre</label>
                            <input type="text" class="form-control" id="genre" name="genre">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="difficulty">Difficulty</label>
                            <select id="difficulty" name="difficulty" class="form-control">
                                <option value="easy" selected>Easy</option>
                                <option value="medium">Medium</option>
                                <option value="hard">Hard</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Song Source</label>
                        <div class="custom-control custom-radio">
                            <input type="radio" id="source_file" name="source_type" value="file" class="custom-control-input" checked>
                            <label class="custom-control-label" for="source_file">File Upload (MP3/MP4)</label>
                        </div>
                        <div class="custom-control custom-radio">
                            <input type="radio" id="source_url" name="source_type" value="url" class="custom-control-input">
                            <label class="custom-control-label" for="source_url">Direct URL</label>
                        </div>
                    </div>
                    <div class="form-group" id="file_upload_field">
                        <label for="song_file">Song File</label>
                        <input type="file" class="form-control-file" id="song_file" name="song_file">
                    </div>
                    <div class="form-group" id="url_field" style="display: none;">
                        <label for="song_url">Song URL</label>
                        <input type="text" class="form-control" id="song_url" name="song_url" placeholder="http://example.com/song.mp3">
                    </div>
                    <div class="form-group">
                        <label for="lyrics">Lyrics (with timestamps)</label>
                        <textarea class="form-control" id="lyrics" name="lyrics" rows="5" placeholder="[00:10.50] Line 1&#10;[00:15.25] Line 2"></textarea>
                    </div>

                    <button type="submit" name="add_song" class="btn btn-primary">Add Song</button>
                </form>
                </div>
                <!-- YouTube Search Form -->
                <div class="tab-pane fade" id="youtube" role="tabpanel" aria-labelledby="youtube-tab">
                        <div class="input-group mb-3">
                            <input type="text" id="youtube_query" class="form-control" placeholder="Search for a song on YouTube...">
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" id="youtube_search_btn">Search</button>
                            </div>
                        </div>
                    <div id="youtube_results"></div>
                </div>
              </div>
            </div>
        </div>

        <!-- Song List -->
        <div class="card">
            <div class="card-header">
                Available Songs
            </div>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Artist</th>
                            <th>Genre</th>
                            <th>Difficulty</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($songs as $song): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($song['title']); ?></td>
                                <td><?php echo htmlspecialchars($song['artist']); ?></td>
                                <td><?php echo htmlspecialchars($song['genre']); ?></td>
                                <td><?php echo ucfirst($song['difficulty']); ?></td>
                                <td>
                                    <a href="sing.php?id=<?php echo $song['id']; ?>" class="btn btn-success btn-sm">Sing</a>
                                    <a href="edit_song.php?id=<?php echo $song['id']; ?>" class="btn btn-info btn-sm">Edit</a>
                                    <a href="songs.php?action=delete&id=<?php echo $song['id']; ?>&csrf_token=<?php echo CSRF::generate_token(); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($songs)): ?>
                            <tr>
                                <td colspan="5" class="text-center">No songs available. Add one above!</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

<script>
    // Toggle between file upload and URL input
    $('input[name="source_type"]').on('change', function() {
        if (this.value === 'file') {
            $('#file_upload_field').show();
            $('#url_field').hide();
        } else {
            $('#file_upload_field').hide();
            $('#url_field').show();
        }
    });

    // YouTube Search
    $('#youtube_search_btn').on('click', function() {
        let query = $('#youtube_query').val();
        if (query.length > 2) {
            $('#youtube_results').html('<p class="text-center">Searching...</p>');
            $.ajax({
                url: 'youtube_search.php',
                type: 'GET',
                data: { q: query },
                success: function(response) {
                    $('#youtube_results').html(response);
                },
                error: function() {
                    $('#youtube_results').html('<p class="text-center text-danger">An error occurred.</p>');
                }
            });
        }
    });

    // Add from YouTube click handler
    $(document).on('click', '.add-youtube-song', function(e) {
        e.preventDefault();
        let videoId = $(this).data('video-id');
        let title = $(this).data('title');
        let channel = $(this).data('channel');

        // Populate the manual add form
        $('#title').val(title);
        $('#artist').val(channel);

        // For simplicity, we'll set the source to URL and pre-fill the YouTube link
        // A more advanced implementation could handle this without user interaction.
        $('input[name="source_type"][value="url"]').prop('checked', true).trigger('change');
        $('#song_url').val('https://www.youtube.com/watch?v=' + videoId);

        // Switch to the manual add tab
        $('#addSongTab a[href="#manual"]').tab('show');

        // Add a hidden field for the youtube_url
        if (!$('input[name="youtube_url"]').length) {
            $('<input>').attr({
                type: 'hidden',
                name: 'youtube_url',
                value: 'https://www.youtube.com/watch?v=' + videoId
            }).appendTo('form[enctype="multipart/form-data"]');
        } else {
            $('input[name="youtube_url"]').val('https://www.youtube.com/watch?v=' + videoId);
        }

        alert('Song details have been pre-filled. Please add lyrics and save.');
    });
</script>

<?php include __DIR__ . '/../app/views/layouts/footer.php'; ?>
