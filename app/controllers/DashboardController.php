<?php

class DashboardController {
    private $user_model;
    private $score_model;
    private $playlist_model;

    public function __construct() {
        $this->user_model = new User();
        $this->score_model = new Score();
        $this->playlist_model = new Playlist();
    }

    public function get_user_stats($user_id) {
        $user = $this->user_model->findById($user_id);
        $stats = $this->score_model->getUserStats($user_id);
        $score_history = $this->score_model->getScoreHistory($user_id);

        return [
            'avatar' => $user['avatar'] ?? 'default.png',
            'songs_sung' => $stats['songs_sung'] ?? 0,
            'avg_score' => round($stats['avg_score'] ?? 0),
            'high_score' => $stats['high_score'] ?? 0,
            'score_history' => $score_history,
        ];
    }

    public function get_recent_activity($user_id) {
        return $this->score_model->getRecentScores($user_id, 5);
    }

    public function get_favorite_songs($user_id) {
        // For now, let's define "favorite" as the most played songs.
        // A real implementation might use a dedicated "favorites" table.
        return $this->score_model->getTopSongs($user_id, 5);
    }
}
