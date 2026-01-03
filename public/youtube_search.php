<?php
require_once __DIR__ . '/../app/core/autoloader.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo "You must be logged in to perform this action.";
    exit;
}

if (!defined('YOUTUBE_API_KEY') || YOUTUBE_API_KEY === 'your_youtube_api_key' || YOUTUBE_API_KEY === '') {
    echo "<div class='alert alert-danger'>YouTube API key is not configured.</div>";
    exit;
}

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($query)) {
    echo "<p>Please enter a search term.</p>";
    exit;
}

$api_url = "https://www.googleapis.com/youtube/v3/search?" . http_build_query([
    'part' => 'snippet',
    'q' => $query . " karaoke", // Bias search towards karaoke versions
    'type' => 'video',
    'videoEmbeddable' => 'true',
    'maxResults' => 10,
    'key' => YOUTUBE_API_KEY
]);

// Use cURL to make the API request
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200) {
    $error_data = json_decode($response);
    echo "<div class='alert alert-danger'>API Error: " . htmlspecialchars($error_data->error->message ?? 'Unknown error') . "</div>";
    exit;
}

$results = json_decode($response);

if (empty($results->items)) {
    echo "<p>No results found.</p>";
    exit;
}

// Generate HTML for the results
$html = '<div class="list-group">';
foreach ($results->items as $item) {
    $video_id = $item->id->videoId;
    $title = htmlspecialchars($item->snippet->title);
    $channel = htmlspecialchars($item->snippet->channelTitle);
    $thumbnail = htmlspecialchars($item->snippet->thumbnails->default->url);

    $html .= '<div class="list-group-item list-group-item-action flex-column align-items-start">';
    $html .= '  <div class="d-flex w-100 justify-content-between">';
    $html .= '      <img src="' . $thumbnail . '" class="mr-3" alt="Thumbnail">';
    $html .= '      <div class="flex-grow-1">';
    $html .= '          <h5 class="mb-1">' . $title . '</h5>';
    $html .= '          <p class="mb-1">' . $channel . '</p>';
    $html .= '      </div>';
    $html .= '      <button class="btn btn-primary btn-sm add-youtube-song" ';
    $html .= '              data-video-id="' . $video_id . '" ';
    $html .= '              data-title="' . $title . '" ';
    $html .= '              data-channel="' . $channel . '">Add</button>';
    $html .= '  </div>';
    $html .= '</div>';
}
$html .= '</div>';

echo $html;
