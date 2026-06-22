<?php
/**
 * User Model
 * Includes secure password hash policies and parameterized database calls
 */

require_once __DIR__ . '/../config/database.php';

class User {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Create a new secure user
     */
    public function register($username, $email, $password, $freefire_id, $whatsapp) {
        // Enforce secure hashing
        $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $sql = "INSERT INTO users (username, email, password, freefire_id, whatsapp, balance, role, created_at) 
                VALUES (:username, :email, :password, :freefire_id, :whatsapp, 0.00, 'player', NOW())";

        $stmt = $this->db->prepare($sql);
        
        try {
            return $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password' => $hashed_password,
                ':freefire_id' => $freefire_id,
                ':whatsapp' => $whatsapp
            ]);
        } catch (PDOException $e) {
            error_log("User registration error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Find a user by email for secure authentication
     */
    public function findByEmail($email) {
        $sql = "SELECT * FROM users WHERE email = :email LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }

    /**
     * Find a user by their user ID
     */
    public function findById($id) {
        $sql = "SELECT id, username, email, freefire_id, whatsapp, balance, role, created_at FROM users WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Fetch user list for admin reports
     */
    public function getAllUsers() {
        $sql = "SELECT id, username, email, freefire_id, whatsapp, balance, role, created_at FROM users ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
