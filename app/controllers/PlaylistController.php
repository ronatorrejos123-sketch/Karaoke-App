<?php

class PlaylistController {
    private $playlist_model;

    public function __construct() {
        $this->playlist_model = new Playlist();
    }

    public function index($user_id) {
        return $this->playlist_model->findAllByUser($user_id);
    }

    public function get($playlist_id, $user_id) {
        // Ensure the user owns this playlist
        $playlist = $this->playlist_model->findById($playlist_id);
        if ($playlist && $playlist['user_id'] == $user_id) {
            return $playlist;
        }
        return null;
    }

    public function create($user_id, $name) {
        if (empty(trim($name))) {
            throw new Exception("Playlist name cannot be empty.");
        }
        if (!$this->playlist_model->create($user_id, $name)) {
            throw new Exception("Failed to create playlist.");
        }
    }

    public function addSong($playlist_id, $song_id, $user_id) {
        if (!$this->get($playlist_id, $user_id)) { // Auth check
            throw new Exception("Unauthorized action.");
        }
        if (!$this->playlist_model->addSong($playlist_id, $song_id)) {
            throw new Exception("Song is already in the playlist or could not be added.");
        }
    }

    public function removeSong($playlist_id, $song_id, $user_id) {
        if (!$this->get($playlist_id, $user_id)) { // Auth check
            throw new Exception("Unauthorized action.");
        }
        if (!$this->playlist_model->removeSong($playlist_id, $song_id)) {
            throw new Exception("Failed to remove song.");
        }
    }

    public function getSongs($playlist_id, $user_id) {
        if ($this->get($playlist_id, $user_id)) { // Auth check
            return $this->playlist_model->getSongs($playlist_id);
        }
        return null;
    }
}
