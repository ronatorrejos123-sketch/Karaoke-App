<?php

class Score {
    private $conn;
    private $table = 'scores';

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function create($data) {
        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table} (user_id, song_id, score, performance_data)
             VALUES (:user_id, :song_id, :score, :performance_data)"
        );

        try {
            return $stmt->execute([
                'user_id' => $data['user_id'],
                'song_id' => $data['song_id'],
                'score' => $data['score'],
                'performance_data' => $data['performance_data'],
            ]);
        } catch (PDOException $e) {
            // In a real app, log this error
            return false;
        }
    }

    public function getUserStats($user_id) {
        $stmt = $this->conn->prepare(
            "SELECT
                COUNT(*) as songs_sung,
                AVG(score) as avg_score,
                MAX(score) as high_score
             FROM {$this->table}
             WHERE user_id = :user_id"
        );
        $stmt->execute(['user_id' => $user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getScoreHistory($user_id, $limit = 10) {
        $stmt = $this->conn->prepare(
            "SELECT
                score,
                DATE(created_at) as date
             FROM {$this->table}
             WHERE user_id = :user_id
             ORDER BY created_at DESC
             LIMIT :limit"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC)); // Reverse to show oldest first on the chart
    }

    public function getRecentScores($user_id, $limit = 5) {
        $stmt = $this->conn->prepare(
            "SELECT s.score, s.created_at, sg.title, sg.artist
             FROM {$this->table} s
             JOIN songs sg ON s.song_id = sg.id
             WHERE s.user_id = :user_id
             ORDER BY s.created_at DESC
             LIMIT :limit"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTopSongs($user_id, $limit = 5) {
        $stmt = $this->conn->prepare(
            "SELECT sg.id, sg.title, sg.artist, COUNT(s.song_id) as play_count
             FROM {$this->table} s
             JOIN songs sg ON s.song_id = sg.id
             WHERE s.user_id = :user_id
             GROUP BY s.song_id
             ORDER BY play_count DESC, MAX(s.created_at) DESC
             LIMIT :limit"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
