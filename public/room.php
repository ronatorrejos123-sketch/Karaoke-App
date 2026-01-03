<?php
require_once __DIR__ . '/../app/core/autoloader.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$room_code = isset($_GET['code']) ? $_GET['code'] : '';
if (empty($room_code)) {
    header("Location: rooms.php");
    exit;
}

$roomController = new RoomController();
$room = $roomController->findByCode($room_code);

if (!$room) {
    header("Location: rooms.php?error=invalid_code");
    exit;
}

$page_title = 'Room ' . htmlspecialchars($room_code) . ' - Karaoke Web App';
include __DIR__ . '/../app/views/layouts/header.php';
?>

<h2>Welcome to Room: <span class="text-primary"><?php echo htmlspecialchars($room_code); ?></span></h2>
        <p>Invite others to join by sharing this room code.</p>
        <hr>

        <div class="row">
            <!-- Main Karaoke Player Area -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        Karaoke Player
                    </div>
                    <div class="card-body" style="height: 400px; background-color: #000;">
                        <div id="youtube-player"></div>
                    </div>
                </div>
            </div>

            <!-- Participants & Chat -->
            <div class="col-md-4">
                <div class="card mb-3">
                    <div class="card-header">
                        Participants
                    </div>
                    <ul class="list-group list-group-flush" id="participant-list">
                        <li class="list-group-item"><?php echo htmlspecialchars($_SESSION['username']); ?> (Host)</li>
                        <!-- Participants will be added here dynamically -->
                    </ul>
                </div>
                <div class="card">
                    <div class="card-header">
                        Chat
                    </div>
                    <div class="card-body" id="chat-box" style="height: 200px; overflow-y: scroll;">
                        <!-- Chat messages will appear here -->
                    </div>
                    <div class="card-footer">
                        <form id="chat-form">
                            <div class="input-group">
                                <input type="text" id="chat-message" class="form-control" placeholder="Type a message...">
                                <div class="input-group-append">
                                    <button class="btn btn-primary" type="submit">Send</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

         <!-- Song Selection -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                       Choose a Song
                    </div>
                    <div class="card-body" style="height: 300px; overflow-y: scroll;" id="song-list">
                        <!-- Song list will be loaded here via AJAX -->
                    </div>
                </div>
            </div>
        </div>

<script src="https://www.youtube.com/iframe_api"></script>
<script>
$(document).ready(function() {
    const roomCode = '<?php echo $room_code; ?>';
    let lastMessageTimestamp = 0;
    let player;
    let isHost = <?php echo ($room['created_by'] == $_SESSION['user_id']) ? 'true' : 'false'; ?>;

    // --- YouTube Player ---
    window.onYouTubeIframeAPIReady = function() {
        player = new YT.Player('youtube-player', {
            height: '100%',
            width: '100%',
            playerVars: { 'autoplay': 0, 'controls': isHost ? 1 : 0 },
            events: {
                'onReady': onPlayerReady,
                'onStateChange': onPlayerStateChange
            }
        });
    };

    function onPlayerReady(event) {
        // The player is ready
    }

    function onPlayerStateChange(event) {
        if (isHost) {
            // Send player state to the server
            $.post('room_manager.php', {
                action: 'sync',
                room_code: roomCode,
                state: event.data,
                time: player.getCurrentTime()
            });
        }
    }

    // --- Song List ---
    function loadSongList() {
        $.get('room_manager.php', { action: 'get_songs' }, function(response) {
            let html = '<div class="list-group">';
            response.songs.forEach(function(song) {
                html += `<a href="#" class="list-group-item list-group-item-action" data-video-id="${song.youtube_url}">`;
                html += `<strong>${escapeHtml(song.title)}</strong> by ${escapeHtml(song.artist)}`;
                html += `</a>`;
            });
            html += '</div>';
            $('#song-list').html(html);
        });
    }

    $(document).on('click', '#song-list a', function(e) {
        e.preventDefault();
        if (isHost) {
            let videoId = $(this).data('video-id').split('v=')[1];
            player.loadVideoById(videoId);
            $.post('room_manager.php', {
                action: 'select_song',
                room_code: roomCode,
                video_id: videoId
            });
        }
    });

    // --- Sync & Chat ---
    function syncRoom() {
        $.get('room_manager.php', { action: 'get_state', room_code: roomCode }, function(response) {

            // Update participant list
            let participantsHtml = '';
            for (const userId in response.participants) {
                let user = response.participants[userId];
                let hostLabel = (userId == <?php echo $room['created_by']; ?>) ? ' (Host)' : '';
                participantsHtml += `<li class="list-group-item">${escapeHtml(user.username)}${hostLabel}</li>`;
            }
            $('#participant-list').html(participantsHtml);

            if (player && player.getPlayerState) {
                if (response.current_song && player.getVideoUrl().indexOf(response.current_song) === -1) {
                    player.loadVideoById(response.current_song);
                }
                if (player.getPlayerState() !== response.player_state) {
                     if (response.player_state === 1) player.playVideo();
                     else if (response.player_state === 2) player.pauseVideo();
                }
                if (Math.abs(player.getCurrentTime() - response.current_time) > 2) {
                    player.seekTo(response.current_time, true);
                }
            }
        });
        fetchChat();
    }

    // Fetch new chat messages periodically
    function fetchChat() {
        $.ajax({
            url: 'chat.php',
            type: 'GET',
            data: {
                action: 'get',
                room_code: roomCode,
                since: lastMessageTimestamp
            },
            success: function(response) {
                if (response.messages && response.messages.length > 0) {
                    response.messages.forEach(function(msg) {
                        $('#chat-box').append(
                            `<p class="mb-1"><strong>${escapeHtml(msg.username)}:</strong> ${escapeHtml(msg.message)}</p>`
                        );
                        lastMessageTimestamp = msg.timestamp;
                    });
                    // Scroll to the bottom of the chat box
                    $('#chat-box').scrollTop($('#chat-box')[0].scrollHeight);
                }
            }
        });
    }

    // Send a new message
    $('#chat-form').on('submit', function(e) {
        e.preventDefault();
        let message = $('#chat-message').val();
        if (message.trim() !== '') {
            $.ajax({
                url: 'chat.php',
                type: 'POST',
                data: {
                    action: 'send',
                    room_code: roomCode,
                    message: message
                },
                success: function() {
                    $('#chat-message').val('');
                    // Fetch chat immediately to show the sent message
                    fetchChat();
                }
            });
        }
    });

    // Helper to escape HTML to prevent XSS
    function escapeHtml(text) {
        return $('<div>').text(text).html();
    }

    // --- Leave Room ---
    $(window).on('beforeunload', function() {
        navigator.sendBeacon('leave_room.php', new URLSearchParams({ room_code: roomCode }));
    });

    // Start fetching chat messages
    setInterval(syncRoom, 2000); // Poll every 2 seconds
    fetchChat(); // Initial fetch
    loadSongList(); // Initial fetch
});
</script>

<?php include __DIR__ . '/../app/views/layouts/footer.php'; ?>
