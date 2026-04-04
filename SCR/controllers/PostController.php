<?php
require_once dirname(__DIR__) . "/models/Post.php";

class PostController {
    private $db;
    private $post;
    private const POST_MIN_LENGTH = 5;
    private const POST_MAX_LENGTH = 500;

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
        $validation = $this->validatePostPayload($data);
        if($validation !== true) {
            return $validation;
        }

        $upload = $this->handleImageUpload($files);
        if(!$upload['ok']) {
            return $upload['error'];
        }

        $this->post->content = $this->sanitizeContent($data['content']);
        $this->post->user_id = (int) $data['user_id'];
        $this->post->sentiment = $this->normalizeSentiment($data['sentiment'] ?? 'neutral');
        $this->post->image_path = $upload['path'];

        if($this->post->create()) return true;
        return "Failed to create post.";
    }

    public function update($id, $data, $files = []) {
        $postId = (int) $id;
        if($postId <= 0) {
            return "Invalid post ID.";
        }

        $existingPost = $this->getById($postId);
        if(!$existingPost) {
            return "Post not found.";
        }

        $validation = $this->validatePostContent($data['content'] ?? '');
        if($validation !== true) {
            return $validation;
        }

        $upload = $this->handleImageUpload($files, $existingPost['image_path'] ?? null);
        if(!$upload['ok']) {
            return $upload['error'];
        }

        $this->post->post_id = $postId;
        $this->post->content = $this->sanitizeContent($data['content']);
        $this->post->image_path = $upload['path'];
        $this->post->sentiment = $this->normalizeSentiment($data['sentiment'] ?? ($existingPost['sentiment'] ?? 'neutral'));

        if($this->post->update()) return true;
        return "Failed to update post.";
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

    private function validatePostPayload($data) {
        if(!isset($data['user_id']) || (int) $data['user_id'] <= 0) {
            return "Invalid user.";
        }
        return $this->validatePostContent($data['content'] ?? '');
    }

    private function validatePostContent($content) {
        $text = trim((string) $content);
        if($text === '') {
            return "Post content cannot be empty.";
        }

        $length = $this->contentLength($text);
        if($length < self::POST_MIN_LENGTH) {
            return "Post content must be at least " . self::POST_MIN_LENGTH . " characters.";
        }
        if($length > self::POST_MAX_LENGTH) {
            return "Post content cannot exceed " . self::POST_MAX_LENGTH . " characters.";
        }

        return true;
    }

    private function sanitizeContent($content) {
        return strip_tags(trim((string) $content));
    }

    private function normalizeSentiment($sentiment) {
        $allowed = ['positive', 'negative', 'neutral'];
        $value = strtolower((string) $sentiment);
        if(!in_array($value, $allowed, true)) {
            return 'neutral';
        }
        return $value;
    }

    private function handleImageUpload($files, $existingPath = null) {
        if(empty($files['image']['name'])) {
            return ['ok' => true, 'path' => $existingPath];
        }

        if(empty($files['image']['tmp_name']) || !is_uploaded_file($files['image']['tmp_name'])) {
            return ['ok' => false, 'error' => 'Invalid image upload.'];
        }

        if(($files['image']['size'] ?? 0) > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'Image must be smaller than 5MB.'];
        }

        if(function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $files['image']['tmp_name']);
            finfo_close($finfo);
            $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if(!in_array($mimeType, $allowedMimeTypes, true)) {
                return ['ok' => false, 'error' => 'Only JPG, PNG, GIF or WEBP images are allowed.'];
            }
        }

        $projectRoot = dirname(__DIR__);
        $storageDir = $projectRoot . "/public/uploads/posts";
        $publicBasePath = "uploads/posts/";

        if(!is_dir($storageDir) && !mkdir($storageDir, 0775, true)) {
            return ['ok' => false, 'error' => 'Unable to prepare upload directory.'];
        }

        $safeFileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($files['image']['name']));
        $finalFileName = time() . "_" . $safeFileName;
        $targetFile = rtrim($storageDir, "/\\") . DIRECTORY_SEPARATOR . $finalFileName;

        if(move_uploaded_file($files['image']['tmp_name'], $targetFile)) {
            return ['ok' => true, 'path' => $publicBasePath . $finalFileName];
        }

        return ['ok' => false, 'error' => 'Failed to upload image.'];
    }

    private function contentLength($value) {
        if(function_exists('mb_strlen')) {
            return mb_strlen($value);
        }
        return strlen($value);
    }
}
?>
