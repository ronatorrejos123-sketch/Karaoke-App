<?php

class Playlist {
    private $conn;
    private $table = 'playlists';

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function create($user_id, $name) {
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (user_id, name) VALUES (:user_id, :name)");
        try {
            return $stmt->execute(['user_id' => $user_id, 'name' => $name]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function findAllByUser($user_id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE user_id = :user_id ORDER BY created_at DESC");
        $stmt->execute(['user_id' => $user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById($playlist_id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->execute(['id' => $playlist_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function addSong($playlist_id, $song_id) {
        $stmt = $this->conn->prepare("INSERT INTO playlist_songs (playlist_id, song_id) VALUES (:playlist_id, :song_id)");
        try {
            return $stmt->execute(['playlist_id' => $playlist_id, 'song_id' => $song_id]);
        } catch (PDOException $e) {
            // This will fail if the song is already in the playlist due to the primary key constraint
            return false;
        }
    }

    public function removeSong($playlist_id, $song_id) {
        $stmt = $this->conn->prepare("DELETE FROM playlist_songs WHERE playlist_id = :playlist_id AND song_id = :song_id");
        return $stmt->execute(['playlist_id' => $playlist_id, 'song_id' => $song_id]);
    }

    public function getSongs($playlist_id) {
        $stmt = $this->conn->prepare(
            "SELECT s.* FROM songs s
             JOIN playlist_songs ps ON s.id = ps.song_id
             WHERE ps.playlist_id = :playlist_id"
        );
        $stmt->execute(['playlist_id' => $playlist_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
