<?php

class RoomController {
    private $room_model;
    private $participant_model;

    public function __construct() {
        $this->room_model = new Room();
        $this->participant_model = new RoomParticipant();
    }

    public function create($user_id) {
        $room_code = $this->generateRoomCode();
        $room_id = $this->room_model->create($room_code, $user_id);
        if ($room_id) {
            $this->participant_model->addParticipant($room_id, $user_id);
            return $room_code;
        }
        return false;
    }

    public function addParticipant($room_id, $user_id) {
        return $this->participant_model->addParticipant($room_id, $user_id);
    }

    public function findByCode($room_code) {
        return $this->room_model->findByCode($room_code);
    }

    private function generateRoomCode($length = 6) {
        $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }
}
