<?php
require_once "controllers/MessageController.php";

class AdminMessageController {
    private $messageController;

    public function __construct($db) {
        $this->messageController = new MessageController($db);
    }

    public function listMessages() {
        return $this->messageController->allForAdmin();
    }

    public function deleteMessage($id) {
        return $this->messageController->delete($id);
    }
}
?>
