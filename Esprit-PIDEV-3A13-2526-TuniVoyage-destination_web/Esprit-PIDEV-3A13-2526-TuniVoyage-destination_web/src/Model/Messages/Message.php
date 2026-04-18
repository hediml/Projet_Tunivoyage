<?php

namespace App\Model\Messages;

use App\Model\Forum\Like;
use PDO;

class Message {
    private $conn;
    private $table_name = "messages";

    public $id_message;
    public $sender_id;
    public $receiver_id;
    public $content;
    public $created_at;
    public $is_read;
    public $file_path;
    public $file_type;
    public $file_name;
    public $likes_count;
    public $shared_post_id;

    public function __construct($db) {
        $this->conn = $db;
        $this->ensureSchema();
    }

    public function readChat($user1_id, $user2_id) {
        $query = "SELECT m.*, s.username as sender_name, r.username as receiver_name,
                         sp.post_id AS shared_post_id, sp.content AS shared_post_content,
                         sp.image_path AS shared_post_image_path, sp.created_at AS shared_post_created_at,
                         su.username AS shared_post_username
                  FROM " . $this->table_name . " m 
                  JOIN users s ON m.sender_id = s.id_user 
                  JOIN users r ON m.receiver_id = r.id_user 
                  LEFT JOIN posts sp ON m.shared_post_id = sp.post_id
                  LEFT JOIN users su ON sp.user_id = su.id_user
                  WHERE (m.sender_id = ? AND m.receiver_id = ?) 
                  OR (m.sender_id = ? AND m.receiver_id = ?) 
                  ORDER BY m.created_at ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $user1_id);
        $stmt->bindParam(2, $user2_id);
        $stmt->bindParam(3, $user2_id);
        $stmt->bindParam(4, $user1_id);
        $stmt->execute();
        return $stmt;
    }

    public function readSync($user1_id, $user2_id, $last_id) {
        $query = "SELECT m.*, s.username as sender_name,
                         sp.post_id AS shared_post_id, sp.content AS shared_post_content,
                         sp.image_path AS shared_post_image_path, sp.created_at AS shared_post_created_at,
                         su.username AS shared_post_username
                  FROM " . $this->table_name . " m 
                  JOIN users s ON m.sender_id = s.id_user 
                  LEFT JOIN posts sp ON m.shared_post_id = sp.post_id
                  LEFT JOIN users su ON sp.user_id = su.id_user
                  WHERE ((m.sender_id = ? AND m.receiver_id = ?) 
                  OR (m.sender_id = ? AND m.receiver_id = ?)) 
                  AND m.id_message > ? 
                  ORDER BY m.created_at ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $user1_id);
        $stmt->bindParam(2, $user2_id);
        $stmt->bindParam(3, $user2_id);
        $stmt->bindParam(4, $user1_id);
        $stmt->bindParam(5, $last_id);
        $stmt->execute();
        return $stmt;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET sender_id=:sender_id, receiver_id=:receiver_id, content=:content,
                      file_path=:file_path, file_type=:file_type, file_name=:file_name,
                      shared_post_id=:shared_post_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":sender_id", $this->sender_id);
        $stmt->bindParam(":receiver_id", $this->receiver_id);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":file_path", $this->file_path);
        $stmt->bindParam(":file_type", $this->file_type);
        $stmt->bindParam(":file_name", $this->file_name);
        $stmt->bindParam(":shared_post_id", $this->shared_post_id);
        if($stmt->execute()) return true;
        return false;
    }

    public function getConversations($user_id) {
        $query = "SELECT 
                    u.id_user AS other_user_id,
                    u.username AS other_user_name,
                    lm.content AS last_message,
                    lm.file_path AS last_message_file_path,
                    lm.file_type AS last_message_file_type,
                    lm.shared_post_id AS last_shared_post_id,
                    lm.created_at AS last_created_at,
                    COALESCE(uc.unread_count, 0) AS unread_count
                  FROM users u
                  JOIN (
                        SELECT 
                            CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS other_user_id,
                            MAX(id_message) AS last_message_id
                        FROM " . $this->table_name . "
                        WHERE sender_id = ? OR receiver_id = ?
                        GROUP BY CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END
                  ) conv ON conv.other_user_id = u.id_user
                  LEFT JOIN " . $this->table_name . " lm ON lm.id_message = conv.last_message_id
                  LEFT JOIN (
                        SELECT sender_id AS other_user_id, COUNT(*) AS unread_count
                        FROM " . $this->table_name . "
                        WHERE receiver_id = ? AND is_read = 0
                        GROUP BY sender_id
                  ) uc ON uc.other_user_id = u.id_user
                  ORDER BY lm.created_at DESC, lm.id_message DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $user_id);
        $stmt->bindParam(2, $user_id);
        $stmt->bindParam(3, $user_id);
        $stmt->bindParam(4, $user_id);
        $stmt->bindParam(5, $user_id);
        $stmt->execute();
        return $stmt;
    }

    public function markConversationAsRead($current_user_id, $other_user_id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET is_read = 1
                  WHERE receiver_id = ? AND sender_id = ? AND is_read = 0";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $current_user_id);
        $stmt->bindParam(2, $other_user_id);
        if($stmt->execute()) return true;
        return false;
    }

    public function readAllForAdmin() {
        $query = "SELECT m.*, s.username AS sender_name, r.username AS receiver_name,
                         sp.content AS shared_post_content, su.username AS shared_post_username
                  FROM " . $this->table_name . " m
                  LEFT JOIN users s ON m.sender_id = s.id_user
                  LEFT JOIN users r ON m.receiver_id = r.id_user
                  LEFT JOIN posts sp ON m.shared_post_id = sp.post_id
                  LEFT JOIN users su ON sp.user_id = su.id_user
                  ORDER BY m.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function delete() {
        (new Like($this->conn))->deleteByMessageId((int) $this->id_message);

        $query = "DELETE FROM " . $this->table_name . " WHERE id_message = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id_message);
        if($stmt->execute()) return true;
        return false;
    }

    private function ensureSchema() {
        $this->ensureColumnExists('shared_post_id', 'INT NULL AFTER file_name');
    }

    private function ensureColumnExists($column, $definition) {
        $stmt = $this->conn->prepare(
            "SELECT 1
             FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
             LIMIT 1"
        );
        $stmt->bindValue(1, $this->table_name);
        $stmt->bindValue(2, $column);
        $stmt->execute();

        if(!$stmt->fetchColumn()) {
            $this->conn->exec("ALTER TABLE " . $this->table_name . " ADD COLUMN " . $column . " " . $definition);
        }
    }
}
?>
