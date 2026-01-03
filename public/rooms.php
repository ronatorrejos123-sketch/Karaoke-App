<?php
require_once __DIR__ . '/../app/core/autoloader.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$roomController = new RoomController();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_room'])) {
        $room_code = $roomController->create($_SESSION['user_id']);
        if ($room_code) {
            header("Location: room.php?code=" . $room_code);
            exit;
        } else {
            $error = "Could not create a room. Please try again.";
        }
    } elseif (isset($_POST['join_room'])) {
        $room_code = $_POST['room_code'];
        $room = $roomController->findByCode($room_code);
        if ($room) {
            $roomController->addParticipant($room['id'], $_SESSION['user_id']);
            header("Location: room.php?code=" . $room_code);
            exit;
        } else {
            $error = "Invalid room code.";
        }
    }
}

$page_title = 'Rooms - Karaoke Web App';
include __DIR__ . '/../app/views/layouts/header.php';
?>

<div class="row">
            <!-- Join a Room -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        Join a Group Session
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="form-group">
                                <label for="room_code">Enter Room Code</label>
                                <input type="text" class="form-control" id="room_code" name="room_code" required>
                            </div>
                            <button type="submit" name="join_room" class="btn btn-primary">Join Room</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Create a Room -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        Start a New Session
                    </div>
                    <div class="card-body">
                        <p>Ready to sing? Create a room and invite your friends or start a solo session!</p>
                        <form method="POST">
                            <button type="submit" name="create_room" class="btn btn-success">Create a New Room</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        How it works
                    </div>
                    <div class="card-body">
                        <p><strong>Group Mode:</strong> Create a room, share the unique code with friends, and sing together in real-time!</p>
                        <p><strong>Solo Mode:</strong> Create a room and start singing by yourself to practice and climb the leaderboards.</p>
                    </div>
                </div>
            </div>
        </div>

<?php include __DIR__ . '/../app/views/layouts/footer.php'; ?>
