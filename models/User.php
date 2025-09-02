<?php
class User {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function getUserById($user_id) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function updateUserProfile($user_id, $data) {
        $stmt = $this->pdo->prepare("UPDATE users 
                                   SET first_name = ?, last_name = ?, email = ?, 
                                       phone = ?, address = ?, updated_at = NOW() 
                                   WHERE id = ?");
        return $stmt->execute([
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            $data['phone'],
            $data['address'],
            $user_id
        ]);
    }
    
    public function getUserByEmail($email) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function createUser($data) {
        $stmt = $this->pdo->prepare("INSERT INTO users 
                                   (first_name, last_name, email, password, phone, address, created_at) 
                                   VALUES (?, ?, ?, ?, ?, ?, NOW())");
        return $stmt->execute([
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            password_hash($data['password'], PASSWORD_DEFAULT),
            $data['phone'],
            $data['address']
        ]);
    }
}
?>