<?php

class RoomState {
    private $conn;
    private $table = 'room_states';

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function getStateByRoomId($room_id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE room_id = :room_id");
        $stmt->execute(['room_id' => $room_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateState($room_id, $data) {
        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table} (room_id, current_song_id, player_state, current_time)
             VALUES (:room_id, :current_song_id, :player_state, :current_time)
             ON DUPLICATE KEY UPDATE
                current_song_id = VALUES(current_song_id),
                player_state = VALUES(player_state),
                current_time = VALUES(current_time)"
        );

        try {
            return $stmt->execute([
                'room_id' => $room_id,
                'current_song_id' => $data['current_song_id'] ?? null,
                'player_state' => $data['player_state'] ?? 2,
                'current_time' => $data['current_time'] ?? 0,
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }
}
