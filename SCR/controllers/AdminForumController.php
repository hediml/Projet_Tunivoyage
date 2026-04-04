<?php
require_once __DIR__ . "/PostController.php";
require_once __DIR__ . "/CommentController.php";
require_once dirname(__DIR__) . "/models/Comment.php";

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
