<?php
require_once dirname(__DIR__) . "/models/User.php";
require_once dirname(__DIR__) . "/services/MailerService.php";

class AdminUserController {
    private $userModel;
    private $mailerService;

    public function __construct($db) {
        $this->userModel = new User($db);
        $this->mailerService = new MailerService();
    }

    public function listUsers() {
        $stmt = $this->userModel->readAllRegularUsers();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteUser($id) {
        $result = $this->userModel->deleteRegularUserAndContent($id);
        if($result['success'] && !empty($result['user']['email'])) {
            $this->mailerService->sendDeletionNotification(
                (string) $result['user']['email'],
                (string) ($result['user']['username'] ?? 'User')
            );
        }
        return $result;
    }
}
?>
