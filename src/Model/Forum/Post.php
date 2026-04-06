<?php

namespace App\Model\Forum;

use PDO;
use PDOException;

class Post {
    private $conn;
    private $table_name = "posts";

    public $post_id;
    public $content;
    public $created_at;
    public $user_id;
    public $username;
    public $image_path;
    public $sentiment;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function read() {
        $query = "SELECT p.*, u.username FROM " . $this->table_name . " p 
                  LEFT JOIN users u ON p.user_id = u.id_user 
                  ORDER BY p.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne() {
        $query = "SELECT p.*, u.username FROM " . $this->table_name . " p 
                  LEFT JOIN users u ON p.user_id = u.id_user 
                  WHERE p.post_id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->post_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if($row) {
            $this->content = $row['content'];
            $this->created_at = $row['created_at'];
            $this->user_id = $row['user_id'];
            $this->username = $row['username'] ?? null;
            $this->image_path = $row['image_path'];
            $this->sentiment = $row['sentiment'];
            return true;
        }
        return false;
    }

    public function getById($id) {
        $query = "SELECT p.*, u.username FROM " . $this->table_name . " p
                  LEFT JOIN users u ON p.user_id = u.id_user
                  WHERE p.post_id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET content=:content, user_id=:user_id, image_path=:image_path, sentiment=:sentiment";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":image_path", $this->image_path);
        $stmt->bindParam(":sentiment", $this->sentiment);
        if($stmt->execute()) return true;
        return false;
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET content=:content, image_path=:image_path, sentiment=:sentiment 
                  WHERE post_id=:post_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":image_path", $this->image_path);
        $stmt->bindParam(":sentiment", $this->sentiment);
        $stmt->bindParam(":post_id", $this->post_id);
        if($stmt->execute()) return true;
        return false;
    }

    public function delete() {
        $likeModel = new Like($this->conn);
        $likeModel->deleteByPostId((int) $this->post_id);

        $query = "DELETE FROM " . $this->table_name . " WHERE post_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->post_id);
        if($stmt->execute()) return true;
        return false;
    }

    public function deleteWithComments() {
        $likeModel = new Like($this->conn);

        try {
            $this->conn->beginTransaction();

            $commentIdsStmt = $this->conn->prepare("SELECT id_comments FROM comments WHERE post_id = ?");
            $commentIdsStmt->bindParam(1, $this->post_id);
            $commentIdsStmt->execute();
            $commentIds = array_map(
                static fn (array $row): int => (int) ($row['id_comments'] ?? 0),
                $commentIdsStmt->fetchAll(PDO::FETCH_ASSOC)
            );

            $likeModel->deleteByPostId((int) $this->post_id);
            $likeModel->deleteByCommentIds($commentIds);

            $deleteComments = $this->conn->prepare("DELETE FROM comments WHERE post_id = ?");
            $deleteComments->bindParam(1, $this->post_id);
            $deleteComments->execute();

            $deletePost = $this->conn->prepare("DELETE FROM " . $this->table_name . " WHERE post_id = ?");
            $deletePost->bindParam(1, $this->post_id);
            $deletePost->execute();

            $this->conn->commit();
            return true;
        } catch(PDOException $exception) {
            if($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return false;
        }
    }
}
?>
