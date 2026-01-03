<?php
require_once __DIR__ . '/../app/core/autoloader.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Authentication required.']);
    exit;
}

$room_code = $_POST['room_code'] ?? '';
if (empty($room_code)) {
    http_response_code(400);
    echo json_encode(['error' => 'Room code is required.']);
    exit;
}

$roomManagerController = new RoomManagerController();
$response = $roomManagerController->leave($room_code, $_SESSION['user_id']);

if (isset($response['error'])) {
    http_response_code(isset($response['code']) ? $response['code'] : 400);
}

echo json_encode($response);
