<?php

class ScoreController {
    private $score_model;

    public function __construct() {
        $this->score_model = new Score();
    }

    public function save($user_id, $song_id, $score, $performance_data) {
        return $this->score_model->create([
            'user_id' => $user_id,
            'song_id' => $song_id,
            'score' => $score,
            'performance_data' => $performance_data
        ]);
    }
}
