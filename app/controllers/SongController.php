<?php

class SongController {
    private $song_model;

    public function __construct() {
        $this->song_model = new Song();
    }

    public function index() {
        return $this->song_model->findAll();
    }

    public function get($id) {
        return $this->song_model->findById($id);
    }

    public function add($data, $files) {
        // Validation logic here

        $file_path = null;
        if ($data['source_type'] === 'file' && isset($files['song_file']) && $files['song_file']['error'] === UPLOAD_ERR_OK) {

            // Security enhancements for file uploads
            $allowed_types = ['audio/mpeg', 'video/mp4'];
            $max_size = 50 * 1024 * 1024; // 50 MB

            if (!in_array($files['song_file']['type'], $allowed_types)) {
                throw new Exception("Invalid file type. Only MP3 and MP4 are allowed.");
            }

            if ($files['song_file']['size'] > $max_size) {
                throw new Exception("File is too large. Maximum size is 50 MB.");
            }

            $upload_dir = __DIR__ . '/../../public/uploads/songs/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true); // Use more secure permissions
            }

            $file_extension = pathinfo($files['song_file']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . $file_extension;
            $file_path = 'uploads/songs/' . $file_name;

            if (!move_uploaded_file($files['song_file']['tmp_name'], $upload_dir . $file_name)) {
                throw new Exception("Failed to move uploaded file.");
            }

        } elseif ($data['source_type'] === 'url') {
            // Validate URL format
            if (!filter_var($data['song_url'], FILTER_VALIDATE_URL)) {
                throw new Exception("Invalid URL format.");
            }
            $file_path = $data['song_url'];
        }

        $lyrics_data = $this->parseLyrics($data['lyrics']);

        if (!$this->song_model->create([
            'title' => $data['title'],
            'artist' => $data['artist'],
            'genre' => $data['genre'],
            'difficulty' => $data['difficulty'],
            'lyrics' => $lyrics_data['lyrics'],
            'timestamps' => $lyrics_data['timestamps'],
            'file_path' => $file_path,
            'youtube_url' => $data['youtube_url'] ?? null,
        ])) {
            throw new Exception("Failed to add song to database.");
        }
    }

    public function update($id, $data) {
        $lyrics_data = $this->parseLyrics($data['lyrics']);
        $update_data = [
            'id' => $id,
            'title' => $data['title'],
            'artist' => $data['artist'],
            'genre' => $data['genre'],
            'difficulty' => $data['difficulty'],
            'lyrics' => $lyrics_data['lyrics'],
            'timestamps' => $lyrics_data['timestamps'],
        ];

        if (!$this->song_model->update($update_data)) {
            throw new Exception("Failed to update song.");
        }
    }

    public function delete($id) {
        if (!$this->song_model->delete($id)) {
            throw new Exception("Failed to delete song.");
        }
    }

    private function parseLyrics($lyrics_text) {
        $lyrics = [];
        $timestamps = [];
        $lines = explode("\n", str_replace("\r", "", $lyrics_text));

        foreach ($lines as $line) {
            if (preg_match('/\[(\d{2}):(\d{2})\.(\d{2,3})\](.*)/', $line, $matches)) {
                $minutes = (int)$matches[1];
                $seconds = (int)$matches[2];
                $ms = (int)$matches[3];
                $time = ($minutes * 60) + $seconds + ($ms / 1000);

                $timestamps[] = $time;
                $lyrics[] = trim($matches[4]);
            }
        }

        return [
            'lyrics' => implode("\n", $lyrics),
            'timestamps' => json_encode($timestamps),
        ];
    }
}
