<?php

class UserController {
    private $user_model;

    public function __construct() {
        $this->user_model = new User();
    }

    public function get($id) {
        return $this->user_model->findById($id);
    }

    public function update($id, $data, $files) {
        if (!empty($data['password']) && $data['password'] !== $data['confirm_password']) {
            throw new Exception("Passwords do not match.");
        }

        $update_data = [
            'id' => $id,
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'] ?? null,
        ];

        // Handle avatar upload
        if (isset($files['avatar']) && $files['avatar']['error'] === UPLOAD_ERR_OK) {
            $avatar_path = $this->uploadAvatar($files['avatar']);
            if ($avatar_path) {
                $update_data['avatar'] = $avatar_path;
            } else {
                throw new Exception("Failed to upload avatar. Please check file type and size.");
            }
        }

        if (!$this->user_model->update($update_data)) {
            throw new Exception("Failed to update profile.");
        }
    }

    private function uploadAvatar($file) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2 MB

        if (!in_array($file['type'], $allowed_types) || $file['size'] > $max_size) {
            return false;
        }

        $upload_dir = __DIR__ . '/../../public/uploads/avatars/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . '.' . $file_extension;

        if (move_uploaded_file($file['tmp_name'], $upload_dir . $file_name)) {
            return $file_name;
        }

        return false;
    }
}
