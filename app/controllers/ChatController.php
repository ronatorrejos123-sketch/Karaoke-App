<?php

class ChatController {
    private $chat_message_model;
    private $room_model;
    private $participant_model;

    public function __construct() {
        $this->chat_message_model = new ChatMessage();
        $this->room_model = new Room();
        $this->participant_model = new RoomParticipant();
    }

    public function getMessages($room_code, $since, $user_id) {
        $room = $this->room_model->findByCode($room_code);
        if (!$room || !$this->participant_model->isUserInRoom($room['id'], $user_id)) {
            return ['error' => 'Unauthorized or invalid room.', 'code' => 403];
        }
        return ['messages' => $this->chat_message_model->findByRoomId($room['id'], $since)];
    }

    public function sendMessage($room_code, $user_id, $message) {
        $room = $this->room_model->findByCode($room_code);
        if (!$room || !$this->participant_model->isUserInRoom($room['id'], $user_id)) {
            return ['error' => 'Unauthorized or invalid room.', 'code' => 403];
        }
        if ($this->chat_message_model->create($room['id'], $user_id, $message)) {
            return ['success' => true];
        }
        return ['error' => 'Failed to send message.'];
    }
}
