<?php
require_once __DIR__ . '/../app/core/autoloader.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'You must be logged in to save a score.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$song_id = isset($_POST['song_id']) ? (int)$_POST['song_id'] : 0;
$score = isset($_POST['score']) ? (int)$_POST['score'] : 0;
$performance_data = isset($_POST['performance_data']) ? $_POST['performance_data'] : '[]';

if ($song_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid song ID.']);
    exit;
}

$scoreController = new ScoreController();
$result = $scoreController->save($user_id, $song_id, $score, $performance_data);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Score saved successfully.']);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save score.']);
}
