<?php
require_once dirname(__DIR__) . "/models/Comment.php";

class CommentController {
    private $db;
    private $comment;

    public function __construct($db) {
        $this->db = $db;
        $this->comment = new Comment($db);
    }

    public function add($data) {
        $validation = $this->validatePayload($data);
        if($validation !== true) {
            return $validation;
        }

        $this->comment->content = strip_tags(trim((string) $data['content']));
        $this->comment->post_id = (int) $data['post_id'];
        $this->comment->user_id = (int) $data['user_id'];
        $this->comment->parent_comment_id = isset($data['parent_comment_id']) && $data['parent_comment_id'] !== ''
            ? (int) $data['parent_comment_id']
            : null;

        if($this->comment->create()) return true;
        return "Failed to add comment.";
    }

    public function delete($id) {
        $this->comment->id_comments = (int) $id;
        if($this->comment->id_comments <= 0) {
            return false;
        }
        if($this->comment->delete()) return true;
        return false;
    }

    private function validatePayload($data) {
        $postId = (int) ($data['post_id'] ?? 0);
        if($postId <= 0) {
            return "Invalid post.";
        }

        if(!isset($data['user_id']) || (int) $data['user_id'] <= 0) {
            return "Invalid user.";
        }

        $content = trim((string) ($data['content'] ?? ''));
        if($content === '') {
            return "Comment cannot be empty.";
        }

        if($this->contentLength($content) > 1000) {
            return "Comment is too long (maximum 1000 characters).";
        }

        if(isset($data['parent_comment_id']) && $data['parent_comment_id'] !== '') {
            $parentId = (int) $data['parent_comment_id'];
            if($parentId <= 0) {
                return "Invalid parent comment.";
            }

            $stmt = $this->db->prepare("SELECT post_id FROM comments WHERE id_comments = ? LIMIT 1");
            $stmt->bindParam(1, $parentId);
            $stmt->execute();
            $parentComment = $stmt->fetch(PDO::FETCH_ASSOC);
            if(!$parentComment || (int) $parentComment['post_id'] !== $postId) {
                return "Invalid parent comment.";
            }
        }

        return true;
    }

    private function contentLength($value) {
        if(function_exists('mb_strlen')) {
            return mb_strlen($value);
        }
        return strlen($value);
    }
}
?>
