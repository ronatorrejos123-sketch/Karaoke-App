<?php

class AuthController {
    private $user_model;

    public function __construct() {
        $this->user_model = new User();
    }

    public function register($username, $email, $password) {
        if ($this->user_model->findByUsername($username)) {
            throw new Exception("Username already exists.");
        }
        if ($this->user_model->findByEmail($email)) {
            throw new Exception("Email already exists.");
        }
        if (!$this->user_model->create($username, $email, $password)) {
            throw new Exception("An error occurred. Please try again.");
        }
    }

    public function login($username, $password) {
        $user = $this->user_model->findByUsername($username);
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }
}
