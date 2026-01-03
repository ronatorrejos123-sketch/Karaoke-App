<?php

class Song {
    private $conn;
    private $table = 'songs';

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function findAll() {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findByVideoId($video_id) {
        $url = 'https://www.youtube.com/watch?v=' . $video_id;
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE youtube_url = :youtube_url");
        $stmt->execute(['youtube_url' => $url]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table} (title, artist, genre, difficulty, lyrics, timestamps, file_path, youtube_url)
             VALUES (:title, :artist, :genre, :difficulty, :lyrics, :timestamps, :file_path, :youtube_url)"
        );

        try {
            return $stmt->execute([
                'title' => $data['title'],
                'artist' => $data['artist'],
                'genre' => $data['genre'],
                'difficulty' => $data['difficulty'],
                'lyrics' => $data['lyrics'],
                'timestamps' => $data['timestamps'],
                'file_path' => $data['file_path'] ?? null,
                'youtube_url' => $data['youtube_url'] ?? null,
            ]);
        } catch (PDOException $e) {
            // In a real app, log this error
            return false;
        }
    }

    public function update($data) {
        $stmt = $this->conn->prepare(
            "UPDATE {$this->table} SET
                title = :title,
                artist = :artist,
                genre = :genre,
                difficulty = :difficulty,
                lyrics = :lyrics,
                timestamps = :timestamps
             WHERE id = :id"
        );
        try {
            return $stmt->execute([
                'title' => $data['title'],
                'artist' => $data['artist'],
                'genre' => $data['genre'],
                'difficulty' => $data['difficulty'],
                'lyrics' => $data['lyrics'],
                'timestamps' => $data['timestamps'],
                'id' => $data['id'],
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
