<?php

namespace App\Model\Utilisateur;

use App\Model\Forum\Like;
use PDO;
use PDOException;

class LegacyUser {
    private $conn;
    private $table_name = "users";

    public $id_user;
    public $username;
    public $email;
    public $password;
    public $role;
    public $photo_profil;
    public $is_verified;
    public $verification_code;
    public $verification_code_expires_at;
    public $last_error = '';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function login($email, $password) {
        $row = $this->readByEmail($email);
        if(!$row) {
            $this->last_error = "Invalid credentials.";
            return false;
        }

        $storedPassword = (string) ($row['password'] ?? '');
        if(!$this->passwordMatches($password, $storedPassword)) {
            $this->last_error = "WRONG_PASSWORD";
            return false;
        }

        if(!$this->canAuthenticate($row)) {
            $this->last_error = "Please verify your account before logging in.";
            return false;
        }

        $normalizedRole = $this->normalizeRole((string) ($row['role'] ?? ''), (string) ($row['email'] ?? ''));
        if($normalizedRole !== (string) ($row['role'] ?? '')) {
            $this->updateRoleValue((int) $row['id_user'], $normalizedRole);
            $row['role'] = $normalizedRole;
        }

        if(!$this->isPasswordHashed($storedPassword) || password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
            $row['password'] = $this->upgradePasswordHash((int) $row['id_user'], $password);
        }

        $this->hydrateFromRow($row);
        return true;
    }

    public function readAll($excludeUserId = 0) {
        $query = "SELECT id_user, username, email, role, PhotoProfil, isVerified, created_at
                  FROM " . $this->table_name;
        $params = [];

        if((int) $excludeUserId > 0) {
            $query .= " WHERE id_user <> ?";
            $params[] = (int) $excludeUserId;
        }

        $query .= " ORDER BY username ASC";
        $stmt = $this->conn->prepare($query);
        foreach($params as $index => $value) {
            $stmt->bindValue($index + 1, $value, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt;
    }

    public function readAllRegularUsers() {
        $query = "SELECT id_user, username, email, role, PhotoProfil, isVerified, created_at
                  FROM " . $this->table_name . "
                  WHERE UPPER(COALESCE(role, 'ROLE_USER')) NOT IN ('ROLE_ADMIN', 'ADMIN')
                  ORDER BY created_at DESC, id_user DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readAllForAdminManagement() {
        $query = "SELECT id_user, username, email, password, role, PhotoProfil, isVerified, created_at
                  FROM " . $this->table_name . "
                  ORDER BY created_at DESC, id_user DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id_user = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(1, (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if(!$row) {
            return false;
        }

        $row['role'] = $this->normalizeRole((string) ($row['role'] ?? ''), (string) ($row['email'] ?? ''));
        return $row;
    }

    public function readByEmail($email) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE email = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(1, trim((string) $email));
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if(!$row) {
            return false;
        }

        $row['role'] = $this->normalizeRole((string) ($row['role'] ?? ''), (string) ($row['email'] ?? ''));
        return $row;
    }

    public function usernameExists($username, $excludeId = 0) {
        $query = "SELECT id_user FROM " . $this->table_name . " WHERE username = ?";
        if((int) $excludeId > 0) {
            $query .= " AND id_user <> ?";
        }
        $query .= " LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(1, trim((string) $username));
        if((int) $excludeId > 0) {
            $stmt->bindValue(2, (int) $excludeId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function emailExists($email, $excludeId = 0) {
        $query = "SELECT id_user FROM " . $this->table_name . " WHERE email = ?";
        if((int) $excludeId > 0) {
            $query .= " AND id_user <> ?";
        }
        $query .= " LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(1, trim((string) $email));
        if((int) $excludeId > 0) {
            $stmt->bindValue(2, (int) $excludeId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createAccount($payload) {
        $query = "INSERT INTO " . $this->table_name . "
                  SET username=:username,
                      email=:email,
                      password=:password,
                      role=:role,
                      PhotoProfil=:photo_profil,
                      profile_picture=:profile_picture,
                      created_at=:created_at,
                      isVerified=:is_verified,
                      verificationCode=:verification_code,
                      verification_code_expires_at=:verification_code_expires_at";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":username", (string) $payload['username']);
        $stmt->bindValue(":email", (string) $payload['email']);
        $stmt->bindValue(":password", (string) $payload['password']);
        $stmt->bindValue(":role", (string) $payload['role']);
        $stmt->bindValue(":photo_profil", $payload['photo_profil']);
        $stmt->bindValue(":profile_picture", $payload['profile_picture']);
        $stmt->bindValue(":created_at", (string) $payload['created_at']);
        $stmt->bindValue(":is_verified", (int) $payload['is_verified'], PDO::PARAM_INT);
        $stmt->bindValue(":verification_code", $payload['verification_code']);
        $stmt->bindValue(":verification_code_expires_at", $payload['verification_code_expires_at']);

        if(!$stmt->execute()) {
            return false;
        }

        return (int) $this->conn->lastInsertId();
    }

    public function verifyAccount($email, $code) {
        $row = $this->readByEmail($email);
        if(!$row) {
            return ['success' => false, 'error' => "Account not found."];
        }

        $expectedCode = trim((string) ($row['verificationCode'] ?? ''));
        if($expectedCode === '' || !hash_equals($expectedCode, trim((string) $code))) {
            return ['success' => false, 'error' => "Invalid verification code."];
        }

        $expiresAt = trim((string) ($row['verification_code_expires_at'] ?? ''));
        if($expiresAt !== '' && strtotime($expiresAt) !== false && strtotime($expiresAt) < time()) {
            return ['success' => false, 'error' => "Verification code has expired."];
        }

        $query = "UPDATE " . $this->table_name . "
                  SET isVerified = 1,
                      verificationCode = NULL,
                      verification_code_expires_at = NULL
                  WHERE id_user = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(1, (int) $row['id_user'], PDO::PARAM_INT);
        if(!$stmt->execute()) {
            return ['success' => false, 'error' => "Failed to verify account."];
        }

        return ['success' => true, 'user' => $this->readOne((int) $row['id_user'])];
    }

    public function generatePasswordResetCode($email) {
        $row = $this->readByEmail($email);
        if(!$row) {
            return false;
        }
        $code = sprintf("%06d", mt_rand(1, 999999));
        $query = "UPDATE " . $this->table_name . "
                  SET verificationCode = ?,
                      verification_code_expires_at = ?
                  WHERE id_user = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(1, $code);
        $stmt->bindValue(2, date('Y-m-d H:i:s', time() + (10 * 60))); // 10 minutes expiry
        $stmt->bindValue(3, (int) $row['id_user'], PDO::PARAM_INT);
        if($stmt->execute()) {
            return $code;
        }
        return false;
    }

    public function resetPassword($email, $code, $newPassword) {
        $row = $this->readByEmail($email);
        if(!$row) {
            return ['success' => false, 'error' => "Compte introuvable."];
        }

        $expectedCode = trim((string) ($row['verificationCode'] ?? ''));
        if($expectedCode === '' || !hash_equals($expectedCode, trim((string) $code))) {
            return ['success' => false, 'error' => "Code de réinitialisation invalide."];
        }

        $expiresAt = trim((string) ($row['verification_code_expires_at'] ?? ''));
        if($expiresAt !== '' && strtotime($expiresAt) !== false && strtotime($expiresAt) < time()) {
            return ['success' => false, 'error' => "Le code a expiré. Veuillez en demander un nouveau."];
        }

        $hash = password_hash((string) $newPassword, PASSWORD_DEFAULT);
        $query = "UPDATE " . $this->table_name . "
                  SET password = ?,
                      verificationCode = NULL,
                      verification_code_expires_at = NULL
                  WHERE id_user = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(1, $hash);
        $stmt->bindValue(2, (int) $row['id_user'], PDO::PARAM_INT);
        if(!$stmt->execute()) {
            return ['success' => false, 'error' => "Échec lors de la réinitialisation."];
        }
        
        return ['success' => true];
    }

    public function updateProfile($id, $payload) {
        $fields = [];
        $params = [];

        if(array_key_exists('username', $payload)) {
            $fields[] = "username = :username";
            $params[':username'] = $payload['username'];
        }

        if(array_key_exists('password', $payload) && $payload['password'] !== null) {
            $fields[] = "password = :password";
            $params[':password'] = $payload['password'];
        }

        if(array_key_exists('photo_profil', $payload)) {
            $fields[] = "PhotoProfil = :photo_profil";
            $fields[] = "profile_picture = :profile_picture";
            $params[':photo_profil'] = $payload['photo_profil'];
            $params[':profile_picture'] = $payload['photo_profil'];
        }

        if(array_key_exists('role', $payload)) {
            $fields[] = "role = :role";
            $params[':role'] = $payload['role'];
        }

        if(empty($fields)) {
            return true;
        }

        $query = "UPDATE " . $this->table_name . " SET " . implode(", ", $fields) . " WHERE id_user = :id_user";
        $stmt = $this->conn->prepare($query);
        foreach($params as $name => $value) {
            $stmt->bindValue($name, $value);
        }
        $stmt->bindValue(':id_user', (int) $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function deleteAccountById($id) {
        $userId = (int) $id;
        if($userId <= 0) {
            return false;
        }

        $stmt = $this->conn->prepare("DELETE FROM " . $this->table_name . " WHERE id_user = ?");
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function deleteRegularUserAndContent($id) {
        $userId = (int) $id;
        if($userId <= 0) {
            return ['success' => false, 'error' => "Invalid user ID."];
        }

        $user = $this->readOne($userId);
        if(!$user) {
            return ['success' => false, 'error' => "User not found."];
        }

        if($this->normalizeRole((string) ($user['role'] ?? ''), (string) ($user['email'] ?? '')) === 'ROLE_ADMIN') {
            return ['success' => false, 'error' => "Admin accounts are protected and cannot be managed from this screen."];
        }

        $likeModel = new Like($this->conn);

        try {
            $this->conn->beginTransaction();
            $likeModel->deleteForUser($userId);

            $deleteCommentsOnOwnedPosts = $this->conn->prepare(
                "DELETE FROM comments
                 WHERE post_id IN (
                    SELECT post_id FROM (
                        SELECT post_id FROM posts WHERE user_id = ?
                    ) AS owned_posts
                 )"
            );
            $deleteCommentsOnOwnedPosts->bindValue(1, $userId, PDO::PARAM_INT);
            $deleteCommentsOnOwnedPosts->execute();

            $deleteOwnComments = $this->conn->prepare("DELETE FROM comments WHERE user_id = ?");
            $deleteOwnComments->bindValue(1, $userId, PDO::PARAM_INT);
            $deleteOwnComments->execute();

            $deleteMessages = $this->conn->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?");
            $deleteMessages->bindValue(1, $userId, PDO::PARAM_INT);
            $deleteMessages->bindValue(2, $userId, PDO::PARAM_INT);
            $deleteMessages->execute();

            $deletePosts = $this->conn->prepare("DELETE FROM posts WHERE user_id = ?");
            $deletePosts->bindValue(1, $userId, PDO::PARAM_INT);
            $deletePosts->execute();

            $deleteUser = $this->conn->prepare("DELETE FROM " . $this->table_name . " WHERE id_user = ?");
            $deleteUser->bindValue(1, $userId, PDO::PARAM_INT);
            $deleteUser->execute();

            $this->conn->commit();
            return ['success' => true, 'user' => $user];
        } catch(PDOException $exception) {
            if($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return ['success' => false, 'error' => "Failed to delete user."];
        }
    }

    public function normalizeRole($role, $email = '') {
        $value = strtoupper(trim((string) $role));
        if($value === 'ROLE_ADMIN' || $value === 'ADMIN') {
            return 'ROLE_ADMIN';
        }

        $emailValue = strtolower(trim((string) $email));
        if($emailValue !== '' && (str_ends_with($emailValue, '.tunivoyage.com@gmail.com') || str_ends_with($emailValue, '.tunivoyage@gmail.com'))) {
            return 'ROLE_ADMIN';
        }

        return 'ROLE_USER';
    }

    public function getDashboardStats($userId = 0) {
        $userId = (int) $userId;
        $stats = [
            'reservations' => 0,
            'messages' => 0,
            'loyalty_points' => 0,
            'destinations' => 0
        ];

        if($this->tableExists('destination')) {
            $stats['destinations'] = $this->countRows('destination');
        }

        if($userId <= 0) {
            return $stats;
        }

        if($this->tableExists('reservation') && $this->columnExists('reservation', 'user_id')) {
            $stats['reservations'] = $this->countRows('reservation', 'user_id = :user_id', [
                ':user_id' => $userId
            ]);
        }

        if(
            $this->tableExists('messages')
            && $this->columnExists('messages', 'sender_id')
            && $this->columnExists('messages', 'receiver_id')
        ) {
            $stats['messages'] = $this->countRows(
                'messages',
                'sender_id = :user_id OR receiver_id = :user_id',
                [':user_id' => $userId]
            );
        }

        if($this->tableExists('likes') && $this->columnExists('likes', 'user_id')) {
            $stats['loyalty_points'] = $this->countRows('likes', 'user_id = :user_id', [
                ':user_id' => $userId
            ]);
        }

        return $stats;
    }

    private function hydrateFromRow($row) {
        $this->id_user = (int) ($row['id_user'] ?? 0);
        $this->username = $row['username'] ?? null;
        $this->email = $row['email'] ?? null;
        $this->password = $row['password'] ?? null;
        $this->role = $this->normalizeRole((string) ($row['role'] ?? ''), (string) ($row['email'] ?? ''));
        $this->photo_profil = $row['PhotoProfil'] ?? ($row['profile_picture'] ?? null);
        $this->is_verified = (int) ($row['isVerified'] ?? 0);
        $this->verification_code = $row['verificationCode'] ?? null;
        $this->verification_code_expires_at = $row['verification_code_expires_at'] ?? null;
    }

    private function canAuthenticate($row) {
        $isVerified = (int) ($row['isVerified'] ?? 0) === 1;
        $hasPendingCode = trim((string) ($row['verificationCode'] ?? '')) !== '';
        return $isVerified || !$hasPendingCode;
    }

    private function isPasswordHashed($value) {
        $info = password_get_info((string) $value);
        return !empty($info['algo']);
    }

    private function passwordMatches($plainPassword, $storedPassword) {
        $stored = (string) $storedPassword;
        if($stored === '') {
            return false;
        }

        if($this->isPasswordHashed($stored)) {
            return password_verify((string) $plainPassword, $stored);
        }

        return hash_equals($stored, (string) $plainPassword);
    }

    private function upgradePasswordHash($userId, $plainPassword) {
        $hash = password_hash((string) $plainPassword, PASSWORD_DEFAULT);
        $query = "UPDATE " . $this->table_name . " SET password = ? WHERE id_user = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(1, $hash);
        $stmt->bindValue(2, (int) $userId, PDO::PARAM_INT);
        $stmt->execute();
        return $hash;
    }

    private function updateRoleValue($userId, $role) {
        $query = "UPDATE " . $this->table_name . " SET role = ? WHERE id_user = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(1, (string) $role);
        $stmt->bindValue(2, (int) $userId, PDO::PARAM_INT);
        $stmt->execute();
    }

    private function countRows($table, $whereClause = '', array $params = []) {
        if(!preg_match('/^[A-Za-z0-9_]+$/', (string) $table)) {
            return 0;
        }

        $query = "SELECT COUNT(*) FROM `" . $table . "`";
        if($whereClause !== '') {
            $query .= " WHERE " . $whereClause;
        }

        $stmt = $this->conn->prepare($query);
        foreach($params as $name => $value) {
            $stmt->bindValue($name, $value, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    private function tableExists($table) {
        $query = "SELECT 1
                  FROM information_schema.tables
                  WHERE table_schema = DATABASE() AND table_name = ?
                  LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(1, (string) $table);
        $stmt->execute();
        return (bool) $stmt->fetchColumn();
    }

    private function columnExists($table, $column) {
        $query = "SELECT 1
                  FROM information_schema.columns
                  WHERE table_schema = DATABASE()
                    AND table_name = ?
                    AND column_name = ?
                  LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(1, (string) $table);
        $stmt->bindValue(2, (string) $column);
        $stmt->execute();
        return (bool) $stmt->fetchColumn();
    }
}
?>
