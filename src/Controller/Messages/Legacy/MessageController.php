<?php

namespace App\Controller\Messages\Legacy;

use App\Model\Forum\Like;
use App\Model\Messages\Message;
use App\Validation\Legacy\LegacyAttributeValidator;
use App\Validation\Legacy\Messages\MessageInput;
use PDO;

class MessageController {
    private $db;
    private $message;
    private Like $reactions;

    public function __construct($db) {
        $this->db = $db;
        $this->message = new Message($db);
        $this->reactions = new Like($db);
    }

    public function conversations($user_id) {
        $stmt = $this->message->getConversations($user_id);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function chat($user1_id, $user2_id) {
        $this->message->markConversationAsRead((int) $user1_id, (int) $user2_id);
        $stmt = $this->message->readChat($user1_id, $user2_id);
        return $this->reactions->attachMessageStats($stmt->fetchAll(PDO::FETCH_ASSOC), (int) $user1_id);
    }

    public function send($data, $files = []) {
        $input = new MessageInput(
            (int) ($data['sender_id'] ?? 0),
            (int) ($data['receiver_id'] ?? 0),
            (string) ($data['content'] ?? ''),
            !empty($files['attachment']['name']),
            (int) ($files['attachment']['size'] ?? 0),
            $data['shared_post_id'] ?? null
        );
        $validationError = LegacyAttributeValidator::firstError($input);
        if(null !== $validationError) {
            return $validationError;
        }

        if(null !== $input->sharedPostId) {
            $postStmt = $this->db->prepare("SELECT 1 FROM posts WHERE post_id = ? LIMIT 1");
            $postStmt->bindValue(1, $input->sharedPostId, PDO::PARAM_INT);
            $postStmt->execute();
            if(!$postStmt->fetchColumn()) {
                return "Publication a partager introuvable.";
            }
        }

        $attachment = $this->handleAttachmentUpload($files);
        if(!$attachment['ok']) {
            return $attachment['error'];
        }

        $this->message->sender_id = $input->senderId;
        $this->message->receiver_id = $input->receiverId;
        $this->message->content = $input->content;
        $this->message->file_path = $attachment['path'];
        $this->message->file_type = $attachment['type'];
        $this->message->file_name = $attachment['name'];
        $this->message->shared_post_id = $input->sharedPostId;

        if($this->message->create()) return true;
        return "Impossible d'envoyer le message.";
    }

    public function sync($user1_id, $user2_id, $last_id) {
        $stmt = $this->message->readSync($user1_id, $user2_id, $last_id);
        return $this->reactions->attachMessageStats($stmt->fetchAll(PDO::FETCH_ASSOC), (int) $user1_id);
    }

    public function allForAdmin() {
        $stmt = $this->message->readAllForAdmin();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete($id) {
        $this->message->id_message = (int) $id;
        if($this->message->id_message <= 0) {
            return false;
        }
        if($this->message->delete()) return true;
        return false;
    }

    public function react($messageId, $userId, $reactionType) {
        $result = $this->reactions->setMessageReaction((int) $messageId, (int) $userId, (string) $reactionType);
        if($result !== true) {
            return $result;
        }

        $stats = $this->reactions->attachMessageStats([
            ['id_message' => (int) $messageId]
        ], (int) $userId);

        return $stats[0] ?? [
            'id_message' => (int) $messageId,
            'reaction_counts' => [],
            'current_reaction' => null,
            'reactions_total' => 0,
        ];
    }

    private function handleAttachmentUpload($files) {
        if(empty($files['attachment']['name'])) {
            return ['ok' => true, 'path' => null, 'type' => null, 'name' => null];
        }

        if(empty($files['attachment']['tmp_name']) || !is_uploaded_file($files['attachment']['tmp_name'])) {
            return ['ok' => false, 'error' => 'Le televersement de la piece jointe est invalide.'];
        }

        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $mimeType = null;
        if(function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $files['attachment']['tmp_name']);
            finfo_close($finfo);
        }

        if($mimeType && !in_array($mimeType, $allowedMimeTypes, true)) {
            return ['ok' => false, 'error' => 'Seules les images JPG, PNG, GIF ou WEBP sont autorisees.'];
        }

        $storageDir = tunivoyage_upload_directory('messages');
        if(!tunivoyage_ensure_directory($storageDir)) {
            return ['ok' => false, 'error' => "Impossible de preparer le dossier d'upload."];
        }

        $originalName = basename((string) $files['attachment']['name']);
        $safeFileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
        $finalFileName = time() . "_" . $safeFileName;
        $targetFile = rtrim($storageDir, "/\\") . DIRECTORY_SEPARATOR . $finalFileName;

        if(!move_uploaded_file($files['attachment']['tmp_name'], $targetFile)) {
            return ['ok' => false, 'error' => 'Impossible de televerser la piece jointe.'];
        }

        return [
            'ok' => true,
            'path' => tunivoyage_upload_public_path('messages', $finalFileName),
            'type' => strtolower((string) ($mimeType ?: ($files['attachment']['type'] ?? 'image'))),
            'name' => $originalName
        ];
    }

}
?>
