<?php

class Room {
    private $conn;
    private $table = 'rooms';

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function create($room_code, $user_id) {
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (room_code, created_by) VALUES (:room_code, :created_by)");
        try {
            if ($stmt->execute(['room_code' => $room_code, 'created_by' => $user_id])) {
                return $this->conn->lastInsertId();
            }
            return false;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function findByCode($room_code) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE room_code = :room_code");
        $stmt->execute(['room_code' => $room_code]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
