<?php

namespace App\Model\Forum;

use PDO;
use PDOException;

class Comment {
    private $conn;
    private $table_name = "comments";

    public $id_comments;
    public $post_id;
    public $user_id;
    public $content;
    public $created_at;
    public $parent_comment_id;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function readByPostId($post_id) {
        $query = "SELECT c.*, u.username FROM " . $this->table_name . " c 
                  LEFT JOIN users u ON c.user_id = u.id_user 
                  WHERE c.post_id = ? 
                  ORDER BY c.created_at ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $post_id);
        $stmt->execute();
        return $stmt;
    }

    public function readAllForAdmin() {
        $query = "SELECT c.*, u.username, p.content AS post_content 
                  FROM " . $this->table_name . " c
                  LEFT JOIN users u ON c.user_id = u.id_user
                  LEFT JOIN posts p ON c.post_id = p.post_id
                  ORDER BY c.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET post_id=:post_id, user_id=:user_id, content=:content, parent_comment_id=:parent_comment_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":post_id", $this->post_id);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":parent_comment_id", $this->parent_comment_id);
        if($stmt->execute()) return true;
        return false;
    }

    public function delete() {
        $likeModel = new Like($this->conn);

        try {
            $this->conn->beginTransaction();
            $likeModel->deleteByCommentId((int) $this->id_comments);

            // Keep reply threads visible by promoting direct children when parent is deleted.
            $reparent = "UPDATE " . $this->table_name . " SET parent_comment_id = NULL WHERE parent_comment_id = ?";
            $reparentStmt = $this->conn->prepare($reparent);
            $reparentStmt->bindParam(1, $this->id_comments);
            $reparentStmt->execute();

            $query = "DELETE FROM " . $this->table_name . " WHERE id_comments = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(1, $this->id_comments);
            $deleted = $stmt->execute();

            $this->conn->commit();
            return $deleted;
        } catch(PDOException $exception) {
            if($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return false;
        }
    }
}
?>
