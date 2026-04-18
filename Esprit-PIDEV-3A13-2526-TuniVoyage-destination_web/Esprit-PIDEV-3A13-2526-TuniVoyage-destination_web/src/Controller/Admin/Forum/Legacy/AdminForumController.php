<?php

namespace App\Controller\Admin\Forum\Legacy;

use App\Controller\Forum\Legacy\CommentController;
use App\Controller\Forum\Legacy\PostController;
use App\Model\Forum\Comment;
use PDO;

class AdminForumController {
    private $db;
    private $postController;
    private $commentController;
    private $commentModel;

    public function __construct($db) {
        $this->db = $db;
        $this->postController = new PostController($db);
        $this->commentController = new CommentController($db);
        $this->commentModel = new Comment($db);
    }

    public function listPosts() {
        return $this->postController->index();
    }

    public function getPost($id) {
        return $this->postController->getById($id);
    }

    public function updatePost($id, $data, $files = []) {
        return $this->postController->update($id, $data, $files);
    }

    public function deletePost($id) {
        return $this->postController->delete($id, true);
    }

    public function listComments() {
        $stmt = $this->commentModel->readAllForAdmin();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteComment($id) {
        return $this->commentController->delete($id);
    }
}
?>
