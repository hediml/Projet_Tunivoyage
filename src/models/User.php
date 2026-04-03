<?php

class User {
    private $conn;
    private $table_name = "user";

    // Properties
    public $UserID;
    public $Username;
    public $Email;
    public $CreatedAt;
    public $PhotoProfil;
    public $mot_de_passe;
    public $role;
    public $verificationCode;
    public $isVerified;
    public $verification_code_expires_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function emailExists() {
        $query = "SELECT UserID, Username, mot_de_passe, role, isVerified, PhotoProfil FROM " . $this->table_name . " WHERE Email = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->Email);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->UserID = $row['UserID'];
            $this->Username = $row['Username'];
            $this->mot_de_passe = $row['mot_de_passe'];
            $this->role = $row['role'];
            $this->isVerified = $row['isVerified'];
            $this->PhotoProfil = $row['PhotoProfil'];
            return true;
        }
        return false;
    }

    public function usernameExists() {
        $query = "SELECT UserID FROM " . $this->table_name . " WHERE Username = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->Username);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET 
                  UserID = :UserID, 
                  Username = :Username, 
                  Email = :Email, 
                  mot_de_passe = :mot_de_passe,
                  PhotoProfil = :PhotoProfil,
                  role = :role,
                  verificationCode = :verificationCode,
                  isVerified = :isVerified,
                  CreatedAt = :CreatedAt,
                  verification_code_expires_at = :verification_code_expires_at";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':UserID', $this->UserID);
        $stmt->bindParam(':Username', $this->Username);
        $stmt->bindParam(':Email', $this->Email);
        $stmt->bindParam(':mot_de_passe', $this->mot_de_passe);
        $stmt->bindParam(':PhotoProfil', $this->PhotoProfil);
        $stmt->bindParam(':role', $this->role);
        $stmt->bindParam(':verificationCode', $this->verificationCode);
        $stmt->bindParam(':isVerified', $this->isVerified, PDO::PARAM_INT);
        $stmt->bindParam(':CreatedAt', $this->CreatedAt);
        $stmt->bindParam(':verification_code_expires_at', $this->verification_code_expires_at);

        return $stmt->execute();
    }

    public function verifyCode($email, $code) {
        $query = "SELECT UserID, verification_code_expires_at FROM " . $this->table_name . " WHERE Email = ? AND verificationCode = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $email);
        $stmt->bindParam(2, $code);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $expires_at = strtotime($row['verification_code_expires_at']);
            if(time() <= $expires_at) {
                $update_query = "UPDATE " . $this->table_name . " SET isVerified = 1, verificationCode = NULL WHERE Email = ?";
                $stmt2 = $this->conn->prepare($update_query);
                $stmt2->bindParam(1, $email);
                return $stmt2->execute();
            } else {
                return "expired";
            }
        }
        return false;
    }

    public function getAllUsers() {
        $query = "SELECT UserID, Username, Email, CreatedAt, PhotoProfil, role, isVerified FROM " . $this->table_name . " WHERE role = 'ROLE_USER' ORDER BY CreatedAt DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function deleteUser($userId) {
        $query = "DELETE FROM " . $this->table_name . " WHERE UserID = ? AND role = 'ROLE_USER'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $userId);
        return $stmt->execute();
    }

    public function getUserById($userId) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE UserID = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $userId);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateUser($userId, $data) {
        $update_fields = [];
        $params = [];
        
        foreach($data as $key => $value) {
            // Don't allow email update as per requirement
            if($key === 'Email') continue;
            
            if($key === 'mot_de_passe') {
                $update_fields[] = "mot_de_passe = :mot_de_passe";
                $params[':mot_de_passe'] = password_hash($value, PASSWORD_DEFAULT);
            } else {
                $update_fields[] = "$key = :$key";
                $params[':'.$key] = $value;
            }
        }
        
        if(empty($update_fields)) return true;
        
        $query = "UPDATE " . $this->table_name . " SET " . implode(', ', $update_fields) . " WHERE UserID = :userId";
        $params[':userId'] = $userId;
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute($params);
    }
}
