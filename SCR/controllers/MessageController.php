<?php
require_once dirname(__DIR__) . "/models/Message.php";
require_once dirname(__DIR__) . "/support/upload_helpers.php";

class MessageController {
    private $db;
    private $message;

    public function __construct($db) {
        $this->db = $db;
        $this->message = new Message($db);
    }

    public function conversations($user_id) {
        $stmt = $this->message->getConversations($user_id);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function chat($user1_id, $user2_id) {
        $this->message->markConversationAsRead((int) $user1_id, (int) $user2_id);
        $stmt = $this->message->readChat($user1_id, $user2_id);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function send($data, $files = []) {
        $validation = $this->validatePayload($data, $files);
        if($validation !== true) {
            return $validation;
        }

        $attachment = $this->handleAttachmentUpload($files);
        if(!$attachment['ok']) {
            return $attachment['error'];
        }

        $this->message->sender_id = (int) $data['sender_id'];
        $this->message->receiver_id = (int) $data['receiver_id'];
        $this->message->content = strip_tags(trim((string) ($data['content'] ?? '')));
        $this->message->file_path = $attachment['path'];
        $this->message->file_type = $attachment['type'];
        $this->message->file_name = $attachment['name'];

        if($this->message->create()) return true;
        return "Failed to send message.";
    }

    public function sync($user1_id, $user2_id, $last_id) {
        $stmt = $this->message->readSync($user1_id, $user2_id, $last_id);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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

    private function validatePayload($data, $files = []) {
        if(!isset($data['sender_id']) || (int) $data['sender_id'] <= 0) {
            return "Invalid sender.";
        }

        if(!isset($data['receiver_id']) || (int) $data['receiver_id'] <= 0) {
            return "Invalid receiver.";
        }

        if((int) $data['sender_id'] === (int) $data['receiver_id']) {
            return "You cannot send a message to yourself.";
        }

        $content = trim((string) ($data['content'] ?? ''));
        $hasAttachment = !empty($files['attachment']['name']);

        if($content === '' && !$hasAttachment) {
            return "Message cannot be empty.";
        }

        if($content !== '' && $this->contentLength($content) > 1000) {
            return "Message is too long (maximum 1000 characters).";
        }

        if($hasAttachment && !empty($files['attachment']['size']) && (int) $files['attachment']['size'] > 8 * 1024 * 1024) {
            return "Attachment must be smaller than 8MB.";
        }

        return true;
    }

    private function handleAttachmentUpload($files) {
        if(empty($files['attachment']['name'])) {
            return ['ok' => true, 'path' => null, 'type' => null, 'name' => null];
        }

        if(empty($files['attachment']['tmp_name']) || !is_uploaded_file($files['attachment']['tmp_name'])) {
            return ['ok' => false, 'error' => 'Invalid attachment upload.'];
        }

        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $mimeType = null;
        if(function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $files['attachment']['tmp_name']);
            finfo_close($finfo);
        }

        if($mimeType && !in_array($mimeType, $allowedMimeTypes, true)) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, GIF or WEBP images are allowed.'];
        }

        $storageDir = tunivoyage_upload_directory('messages');
        if(!tunivoyage_ensure_directory($storageDir)) {
            return ['ok' => false, 'error' => 'Unable to prepare upload directory.'];
        }

        $originalName = basename((string) $files['attachment']['name']);
        $safeFileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
        $finalFileName = time() . "_" . $safeFileName;
        $targetFile = rtrim($storageDir, "/\\") . DIRECTORY_SEPARATOR . $finalFileName;

        if(!move_uploaded_file($files['attachment']['tmp_name'], $targetFile)) {
            return ['ok' => false, 'error' => 'Failed to upload attachment.'];
        }

        return [
            'ok' => true,
            'path' => tunivoyage_upload_public_path('messages', $finalFileName),
            'type' => strtolower((string) ($mimeType ?: ($files['attachment']['type'] ?? 'image'))),
            'name' => $originalName
        ];
    }

    private function contentLength($value) {
        if(function_exists('mb_strlen')) {
            return mb_strlen($value);
        }
        return strlen($value);
    }
}
?>
