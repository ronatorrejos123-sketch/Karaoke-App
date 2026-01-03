<?php

class RoomParticipant {
    private $conn;
    private $table = 'room_participants';

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function addParticipant($room_id, $user_id) {
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (room_id, user_id) VALUES (:room_id, :user_id)");
        try {
            return $stmt->execute(['room_id' => $room_id, 'user_id' => $user_id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function findByRoomId($room_id) {
        $stmt = $this->conn->prepare(
            "SELECT u.id, u.username FROM users u
             JOIN {$this->table} rp ON u.id = rp.user_id
             WHERE rp.room_id = :room_id"
        );
        $stmt->execute(['room_id' => $room_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isUserInRoom($room_id, $user_id) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM {$this->table} WHERE room_id = :room_id AND user_id = :user_id");
        $stmt->execute(['room_id' => $room_id, 'user_id' => $user_id]);
        return $stmt->fetchColumn() > 0;
    }

    public function removeParticipant($room_id, $user_id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE room_id = :room_id AND user_id = :user_id");
        return $stmt->execute(['room_id' => $room_id, 'user_id' => $user_id]);
    }
}
