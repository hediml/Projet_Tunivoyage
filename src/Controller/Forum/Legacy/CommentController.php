<?php

namespace App\Controller\Forum\Legacy;

use App\Model\Forum\Comment;
use App\Validation\Legacy\Forum\CommentInput;
use App\Validation\Legacy\LegacyAttributeValidator;
use PDO;

class CommentController {
    private $db;
    private $comment;

    public function __construct($db) {
        $this->db = $db;
        $this->comment = new Comment($db);
    }

    public function add($data) {
        $input = new CommentInput(
            (int) ($data['post_id'] ?? 0),
            (int) ($data['user_id'] ?? 0),
            (string) ($data['content'] ?? ''),
            $data['parent_comment_id'] ?? null
        );
        $validationError = LegacyAttributeValidator::firstError($input);
        if(null !== $validationError) {
            return $validationError;
        }

        if(null !== $input->parentCommentId) {
            $stmt = $this->db->prepare("SELECT post_id FROM comments WHERE id_comments = ? LIMIT 1");
            $stmt->bindParam(1, $input->parentCommentId);
            $stmt->execute();
            $parentComment = $stmt->fetch(PDO::FETCH_ASSOC);
            if(!$parentComment || (int) $parentComment['post_id'] !== $input->postId) {
                return "Commentaire parent invalide.";
            }
        }

        $this->comment->content = $input->content;
        $this->comment->post_id = $input->postId;
        $this->comment->user_id = $input->userId;
        $this->comment->parent_comment_id = $input->parentCommentId;

        if($this->comment->create()) return true;
        return "Impossible d'ajouter le commentaire.";
    }

    public function delete($id) {
        $this->comment->id_comments = (int) $id;
        if($this->comment->id_comments <= 0) {
            return false;
        }
        if($this->comment->delete()) return true;
        return false;
    }

}
?>
