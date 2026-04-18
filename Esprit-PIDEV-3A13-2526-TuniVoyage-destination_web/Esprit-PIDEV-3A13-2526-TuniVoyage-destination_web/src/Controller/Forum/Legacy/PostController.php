<?php

namespace App\Controller\Forum\Legacy;

use App\Model\Forum\Post;
use App\Validation\Legacy\Forum\CreatePostInput;
use App\Validation\Legacy\Forum\UpdatePostInput;
use App\Validation\Legacy\LegacyAttributeValidator;
use PDO;

class PostController {
    private $db;
    private $post;

    public function __construct($db) {
        $this->db = $db;
        $this->post = new Post($db);
    }

    public function index() {
        $stmt = $this->post->read();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $postId = (int) $id;
        if($postId <= 0) {
            return null;
        }
        return $this->post->getById($postId);
    }

    public function create($data, $files) {
        $input = new CreatePostInput(
            (int) ($data['user_id'] ?? 0),
            (string) ($data['content'] ?? ''),
            (string) ($data['sentiment'] ?? 'neutral')
        );
        $validationError = LegacyAttributeValidator::firstError($input);
        if(null !== $validationError) {
            return $validationError;
        }

        $upload = $this->handleImageUpload($files);
        if(!$upload['ok']) {
            return $upload['error'];
        }

        $this->post->content = $input->content;
        $this->post->user_id = $input->userId;
        $this->post->sentiment = $input->sentiment;
        $this->post->image_path = $upload['path'];

        if($this->post->create()) return true;
        return "Impossible de creer la publication.";
    }

    public function update($id, $data, $files = []) {
        $postId = (int) $id;
        if($postId <= 0) {
            return "Identifiant de publication invalide.";
        }

        $existingPost = $this->getById($postId);
        if(!$existingPost) {
            return "Publication introuvable.";
        }

        $input = new UpdatePostInput(
            (string) ($data['content'] ?? ''),
            (string) ($data['sentiment'] ?? ($existingPost['sentiment'] ?? 'neutral'))
        );
        $validationError = LegacyAttributeValidator::firstError($input);
        if(null !== $validationError) {
            return $validationError;
        }

        $removeExistingImage = !empty($data['remove_image']);
        $upload = $this->handleImageUpload($files, $existingPost['image_path'] ?? null, $removeExistingImage);
        if(!$upload['ok']) {
            return $upload['error'];
        }

        $this->post->post_id = $postId;
        $this->post->content = $input->content;
        $this->post->image_path = $upload['path'];
        $this->post->sentiment = $input->sentiment;

        if($this->post->update()) return true;
        return "Impossible de mettre a jour la publication.";
    }

    public function delete($id, $withComments = false) {
        $this->post->post_id = (int) $id;
        if($this->post->post_id <= 0) {
            return false;
        }

        if($withComments) {
            return $this->post->deleteWithComments();
        }

        if($this->post->delete()) return true;
        return false;
    }

    private function handleImageUpload($files, $existingPath = null, $removeExistingImage = false) {
        if($removeExistingImage) {
            $this->deleteManagedUpload($existingPath);
            $existingPath = null;
        }

        if(empty($files['image']['name'])) {
            return ['ok' => true, 'path' => $existingPath];
        }

        if(empty($files['image']['tmp_name']) || !is_uploaded_file($files['image']['tmp_name'])) {
            return ['ok' => false, 'error' => "Le televersement de l'image est invalide."];
        }

        if(($files['image']['size'] ?? 0) > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => "L'image ne doit pas depasser 5 Mo."];
        }

        if(function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $files['image']['tmp_name']);
            finfo_close($finfo);
            $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if(!in_array($mimeType, $allowedMimeTypes, true)) {
                return ['ok' => false, 'error' => 'Seules les images JPG, PNG, GIF ou WEBP sont autorisees.'];
            }
        }

        $storageDir = tunivoyage_upload_directory('posts');

        if(!tunivoyage_ensure_directory($storageDir)) {
            return ['ok' => false, 'error' => "Impossible de preparer le dossier d'upload."];
        }

        $safeFileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($files['image']['name']));
        $finalFileName = time() . "_" . $safeFileName;
        $targetFile = rtrim($storageDir, "/\\") . DIRECTORY_SEPARATOR . $finalFileName;

        if(move_uploaded_file($files['image']['tmp_name'], $targetFile)) {
            $this->deleteManagedUpload($existingPath);
            return ['ok' => true, 'path' => tunivoyage_upload_public_path('posts', $finalFileName)];
        }

        return ['ok' => false, 'error' => "Impossible de televerser l'image."];
    }

    private function deleteManagedUpload($path) {
        $relativePath = tunivoyage_extract_upload_relative_path($path);
        if($relativePath === '' || strpos($relativePath, 'tunivoyage_uploads/') !== 0) {
            return;
        }

        $withinRoot = ltrim(substr($relativePath, strlen('tunivoyage_uploads/')), '/');
        if($withinRoot === '') {
            return;
        }

        $absolutePath = rtrim(tunivoyage_upload_root(), "/\\") . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $withinRoot);
        if(is_file($absolutePath)) {
            @unlink($absolutePath);
        }
    }

}
?>
