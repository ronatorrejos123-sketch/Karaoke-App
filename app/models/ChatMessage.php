<?php

class ChatMessage {
    private $conn;
    private $table = 'chat_messages';

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function create($room_id, $user_id, $message) {
        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table} (room_id, user_id, message)
             VALUES (:room_id, :user_id, :message)"
        );
        try {
            return $stmt->execute([
                'room_id' => $room_id,
                'user_id' => $user_id,
                'message' => $message
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function findByRoomId($room_id, $since = 0) {
        $query = "SELECT cm.id, u.username, cm.message, UNIX_TIMESTAMP(cm.created_at) as timestamp
                  FROM {$this->table} cm
                  JOIN users u ON cm.user_id = u.id
                  WHERE cm.room_id = :room_id";

        if ($since > 0) {
            $query .= " AND UNIX_TIMESTAMP(cm.created_at) > :since";
        }

        $query .= " ORDER BY cm.created_at ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':room_id', $room_id, PDO::PARAM_INT);
        if ($since > 0) {
            $stmt->bindParam(':since', $since, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
