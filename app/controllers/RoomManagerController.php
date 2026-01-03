<?php

class RoomManagerController {
    private $room_model;
    private $room_state_model;
    private $song_model;
    private $participant_model;

    public function __construct() {
        $this->room_model = new Room();
        $this->room_state_model = new RoomState();
        $this->song_model = new Song();
        $this->participant_model = new RoomParticipant();
    }

    public function getSongs() {
        return ['songs' => $this->song_model->findAll()];
    }

    public function getState($room_code, $user_id) {
        $room = $this->room_model->findByCode($room_code);
        if (!$room || !$this->participant_model->isUserInRoom($room['id'], $user_id)) {
            return ['error' => 'Unauthorized or invalid room.', 'code' => 403];
        }
        $state = $this->room_state_model->getStateByRoomId($room['id']);
        if (!$state) {
            // Create initial state
            $this->room_state_model->updateState($room['id'], []);
            $state = $this->room_state_model->getStateByRoomId($room['id']);
        }
        $state['participants'] = $this->participant_model->findByRoomId($room['id']);
        return $state;
    }

    public function selectSong($room_code, $video_id, $user_id) {
        $room = $this->room_model->findByCode($room_code);
        if (!$room || !$this->participant_model->isUserInRoom($room['id'], $user_id) || $room['created_by'] != $user_id) {
            return ['error' => 'Unauthorized.', 'code' => 403];
        }
        $song = $this->song_model->findByVideoId($video_id);
        if (!$song) {
            return ['error' => 'Invalid song.'];
        }
        $this->room_state_model->updateState($room['id'], [
            'current_song_id' => $song['id'],
            'player_state' => 1,
            'current_time' => 0
        ]);
        return ['success' => true];
    }

    public function sync($room_code, $state, $time, $user_id) {
        $room = $this->room_model->findByCode($room_code);
        if (!$room || !$this->participant_model->isUserInRoom($room['id'], $user_id) || $room['created_by'] != $user_id) {
            return ['error' => 'Unauthorized.', 'code' => 403];
        }
        $this->room_state_model->updateState($room['id'], [
            'player_state' => $state,
            'current_time' => $time
        ]);
        return ['success' => true];
    }

    public function leave($room_code, $user_id) {
        $room = $this->room_model->findByCode($room_code);
        if ($room) {
            $this->participant_model->removeParticipant($room['id'], $user_id);
        }
        return ['success' => true];
    }
}
