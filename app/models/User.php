<?php

class User {
    private $conn;
    private $table = 'users';

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function findByUsername($username) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE username = :username");
        $stmt->execute(['username' => $username]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findByEmail($email) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE email = :email");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($username, $email, $password) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (username, email, password) VALUES (:username, :email, :password)");

        try {
            return $stmt->execute([
                'username' => $username,
                'email' => $email,
                'password' => $hashed_password
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function update($data) {
        $query = "UPDATE {$this->table} SET username = :username, email = :email";
        $params = [
            'username' => $data['username'],
            'email' => $data['email'],
            'id' => $data['id']
        ];

        if (!empty($data['password'])) {
            $params['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            $query .= ", password = :password";
        }

        if (isset($data['avatar'])) {
            $params['avatar'] = $data['avatar'];
            $query .= ", avatar = :avatar";
        }

        $query .= " WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        try {
            return $stmt->execute($params);
        } catch (PDOException $e) {
            return false;
        }
    }
}
