<?php
require_once __DIR__ . '/../app/core/autoloader.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Authentication required.']);
    exit;
}

$roomManagerController = new RoomManagerController();
$action = $_REQUEST['action'] ?? '';
$room_code = $_REQUEST['room_code'] ?? '';

if (empty($room_code) && $action !== 'get_songs') {
    http_response_code(400);
    echo json_encode(['error' => 'Room code is required.']);
    exit;
}

switch ($action) {
    case 'get_songs':
        $response = $roomManagerController->getSongs();
        break;
    case 'get_state':
        $response = $roomManagerController->getState($room_code, $_SESSION['user_id']);
        break;
    case 'select_song':
        $video_id = $_POST['video_id'] ?? null;
        $response = $roomManagerController->selectSong($room_code, $video_id, $_SESSION['user_id']);
        break;
    case 'sync':
        $state = $_POST['state'] ?? 2;
        $time = $_POST['time'] ?? 0;
        $response = $roomManagerController->sync($room_code, $state, $time, $_SESSION['user_id']);
        break;
    default:
        $response = ['error' => 'Invalid action.'];
        http_response_code(400);
}

if (isset($response['error'])) {
    http_response_code(isset($response['code']) ? $response['code'] : 400);
}

echo json_encode($response);
