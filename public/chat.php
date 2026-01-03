<?php
require_once __DIR__ . '/../app/core/autoloader.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Authentication required.']);
    exit;
}

$chatController = new ChatController();
$action = $_REQUEST['action'] ?? '';
$room_code = $_REQUEST['room_code'] ?? '';

if (empty($room_code)) {
    http_response_code(400);
    echo json_encode(['error' => 'Room code is required.']);
    exit;
}

switch ($action) {
    case 'get':
        $since = $_GET['since'] ?? 0;
        $response = $chatController->getMessages($room_code, $since, $_SESSION['user_id']);
        break;
    case 'send':
        $message = $_POST['message'] ?? '';
        $response = $chatController->sendMessage($room_code, $_SESSION['user_id'], $message);
        break;
    default:
        $response = ['error' => 'Invalid action.'];
        http_response_code(400);
}

if (isset($response['error'])) {
    http_response_code(isset($response['code']) ? $response['code'] : 400);
}

echo json_encode($response);
