<?php

namespace App\Controller\Admin\Utilisateur\Legacy;

use App\Model\Utilisateur\LegacyUser;
use App\Service\Utilisateur\MailerService;
use PDO;

class AdminUserController {
    private $userModel;
    private $mailerService;

    public function __construct($db) {
        $this->userModel = new LegacyUser($db);
        $this->mailerService = new MailerService();
    }

    public function listUsers($currentAdminId = 0) {
        $stmt = $this->userModel->readAllForAdminManagement();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach($users as &$user) {
            $isAdmin = $this->userModel->normalizeRole(
                (string) ($user['role'] ?? ''),
                (string) ($user['email'] ?? '')
            ) === 'ROLE_ADMIN';

            $user['is_admin'] = $isAdmin;
            $user['is_current_admin'] = $isAdmin && (int) ($user['id_user'] ?? 0) === (int) $currentAdminId;
            $user['role_label'] = $isAdmin ? 'ADMIN' : 'CLIENT';
        }
        unset($user);

        return $users;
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
