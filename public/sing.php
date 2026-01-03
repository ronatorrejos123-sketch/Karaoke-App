<?php
require_once __DIR__ . '/../app/core/autoloader.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$song_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($song_id <= 0) {
    header("Location: songs.php");
    exit;
}

$songController = new SongController();
$song = $songController->get($song_id);

if (!$song) {
    // Handle song not found
    header("Location: songs.php");
    exit;
}

$lyrics_lines = explode("\n", $song['lyrics']);
$timestamps = json_decode($song['timestamps'], true);

$page_title = 'Sing: ' . htmlspecialchars($song['title']) . ' - Karaoke Web App';
include __DIR__ . '/../app/views/layouts/header.php';
?>
<style>
    body { background-color: #111; color: #fff; }
    .karaoke-container { text-align: center; margin-top: 20px; }
    #lyrics-container { font-size: 2.5em; font-weight: bold; text-shadow: 2px 2px 4px #000; }
    .lyrics-line { opacity: 0.3; transition: opacity 0.3s; }
    .lyrics-line.active { opacity: 1; color: #ffc107; }
    #player-container { margin-top: 20px; }
    #score-container { font-size: 2em; color: #28a745; }
</style>

<div class="container karaoke-container">
    <h3 class="mb-3"><?php echo htmlspecialchars($song['title']); ?> by <?php echo htmlspecialchars($song['artist']); ?></h3>
    <div id="sing-instructions" class="alert alert-info">
        Press the <strong>spacebar</strong> to sing along with the lyrics. The longer you hold it, the more points you score!
    </div>

        <div id="lyrics-container" class="my-4">
            <?php foreach ($lyrics_lines as $index => $line): ?>
                <p class="lyrics-line" id="line-<?php echo $index; ?>"><?php echo htmlspecialchars($line); ?></p>
            <?php endforeach; ?>
        </div>

        <div id="player-container">
            <?php if ($song['youtube_url']): ?>
                <div id="youtube-player"></div>
            <?php elseif ($song['file_path']): ?>
                <audio id="audio-player" controls src="<?php echo htmlspecialchars($song['file_path']); ?>"></audio>
            <?php else: ?>
                <p class="text-danger">No audio source found for this song.</p>
            <?php endif; ?>
        </div>

        <div id="score-container" class="mt-3">
            Score: <span id="current-score">0</span>
        </div>

        <button id="finish-btn" class="btn btn-primary mt-3" style="display: none;">Finish & Save Score</button>
    </div>

    <script>
        $(document).ready(function() {
            const songId = <?php echo $song_id; ?>;
            const timestamps = <?php echo json_encode($timestamps); ?>;
            const lyricsLines = <?php echo json_encode($lyrics_lines); ?>;
            let player;
            let playerType = '<?php echo $song['youtube_url'] ? 'youtube' : 'audio'; ?>';
            let totalScore = 0;
            let lineScores = Array(lyricsLines.length).fill(0);
            let activeLine = -1;

            // Enhanced scoring based on timing accuracy
            function startTimingSystem() {
                const maxLineScore = 100;
                const timingThreshold = 1.5; // seconds before/after timestamp to be considered "on time"

                // This simulates a user action, e.g., holding a key down to "sing"
                let isSinging = false;
                $(window).on('keydown', function(e) {
                    if (e.key === ' ') { // Use spacebar to sing
                        isSinging = true;
                    }
                }).on('keyup', function(e) {
                    if (e.key === ' ') {
                        isSinging = false;
                    }
                });

                setInterval(function() {
                    if (activeLine === -1 || !isSinging) return;

                    let currentTime = player.getCurrentTime();
                    let activeTimestamp = timestamps[activeLine];
                    let nextTimestamp = (activeLine + 1 < timestamps.length) ? timestamps[activeLine + 1] : player.getDuration();

                    // Check if the user is "singing" within the current line's time frame
                    if (currentTime >= activeTimestamp && currentTime < nextTimestamp) {
                        let timeIntoLine = currentTime - activeTimestamp;
                        let lineDuration = nextTimestamp - activeTimestamp;

                        // Award points based on how much of the line's duration the user "sang"
                        // This is a simple approximation of continuous singing.
                        if (lineScores[activeLine] < maxLineScore) {
                            let scoreToAdd = (100 / (lineDuration * 10)); // Distribute score over the line duration
                            lineScores[activeLine] = Math.min(maxLineScore, lineScores[activeLine] + scoreToAdd);
                            totalScore += scoreToAdd;
                            $('#current-score').text(Math.round(totalScore));
                        }
                    }
                }, 100);

                // Add a visual cue for when the user is "singing"
                setInterval(function() {
                    if (isSinging) {
                        $('#lyrics-container').css('border', '2px solid #28a745');
                    } else {
                        $('#lyrics-container').css('border', 'none');
                    }
                }, 50);
            }

            function updateLyrics() {
                let currentTime = player.getCurrentTime();
                let currentLine = -1;

                for (let i = 0; i < timestamps.length; i++) {
                    if (currentTime >= timestamps[i]) {
                        currentLine = i;
                    }
                }

                if (currentLine !== activeLine) {
                    if (activeLine !== -1) {
                        $('#line-' + activeLine).removeClass('active');
                    }
                    if (currentLine !== -1) {
                        $('#line-' + currentLine).addClass('active');
                    }
                    activeLine = currentLine;
                }
            }

            if (playerType === 'youtube') {
                var tag = document.createElement('script');
                tag.src = "https://www.youtube.com/iframe_api";
                var firstScriptTag = document.getElementsByTagName('script')[0];
                firstScriptTag.parentNode.insertBefore(tag, firstScriptTag);

                window.onYouTubeIframeAPIReady = function() {
                    player = new YT.Player('youtube-player', {
                        height: '390',
                        width: '640',
                        videoId: '<?php echo basename(parse_url($song['youtube_url'], PHP_URL_PATH)); ?>',
                        events: {
                            'onReady': onPlayerReady,
                            'onStateChange': onPlayerStateChange
                        }
                    });
                };
            } else { // Audio player
                player = {
                    playVideo: function() { $('#audio-player')[0].play(); },
                    pauseVideo: function() { $('#audio-player')[0].pause(); },
                    getPlayerState: function() { return $('#audio-player')[0].paused ? 2 : 1; },
                    getCurrentTime: function() { return $('#audio-player')[0].currentTime; }
                };
                $('#audio-player').on('play', function() { onPlayerStateChange({ data: 1 }); });
                $('#audio-player').on('pause', function() { onPlayerStateChange({ data: 2 }); });
                $('#audio-player').on('ended', function() { onPlayerStateChange({ data: 0 }); });
            }

            function onPlayerReady(event) {
                // You can add logic here for when the player is ready
            }

            function onPlayerStateChange(event) {
                if (event.data == YT.PlayerState.PLAYING) {
                    setInterval(updateLyrics, 100);
                    startTimingSystem();
                    $('#sing-instructions').fadeOut();
                }
                if (event.data == YT.PlayerState.ENDED) {
                    $('#finish-btn').show();
                }
            }

            $('#finish-btn').on('click', function() {
                // AJAX call to save the score
                $.ajax({
                    url: 'save_score.php',
                    type: 'POST',
                    data: {
                        song_id: songId,
                        score: totalScore,
                        performance_data: JSON.stringify(lineScores)
                    },
                    success: function(response) {
                        alert("Score saved!");
                        window.location.href = 'dashboard.php';
                    },
                    error: function() {
                        alert("Failed to save score.");
                    }
                });
            });
        });
    </script>

<?php include __DIR__ . '/../app/views/layouts/footer.php'; ?>
