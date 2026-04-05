<?php
require_once dirname(__DIR__) . "/models/User.php";
require_once dirname(__DIR__) . "/services/MailerService.php";
require_once dirname(__DIR__) . "/support/upload_helpers.php";

class AuthController {
    private $userModel;
    private $mailerService;

    public function __construct($db) {
        $this->userModel = new User($db);
        $this->mailerService = new MailerService();
    }

    public function login($email, $password) {
        if($this->userModel->login($email, $password)) {
            return [
                'success' => true,
                'user' => [
                    'id_user' => $this->userModel->id_user,
                    'username' => $this->userModel->username,
                    'email' => $this->userModel->email,
                    'role' => $this->userModel->role,
                    'PhotoProfil' => $this->userModel->photo_profil,
                    'isVerified' => $this->userModel->is_verified
                ]
            ];
        }

        return [
            'success' => false,
            'error' => $this->userModel->last_error ?: 'Invalid credentials.'
        ];
    }

    public function register($data, $files = []) {
        $username = trim((string) ($data['username'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $confirmPassword = (string) ($data['confirm_password'] ?? '');

        if($username === '') {
            return ['success' => false, 'error' => "Username is required."];
        }

        if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => "A valid email address is required."];
        }

        if($this->userModel->usernameExists($username)) {
            return ['success' => false, 'error' => "This username is already taken."];
        }

        if($this->userModel->emailExists($email)) {
            return ['success' => false, 'error' => "This email is already used."];
        }

        if(strlen($password) < 6) {
            return ['success' => false, 'error' => "Password must contain at least 6 characters."];
        }

        if($password !== $confirmPassword) {
            return ['success' => false, 'error' => "Passwords do not match."];
        }

        $photo = $this->storeProfilePhoto($data, $files);
        if(!$photo['ok']) {
            return ['success' => false, 'error' => $photo['error']];
        }

        $verificationCode = sprintf("%06d", mt_rand(1, 999999));
        $role = $this->userModel->normalizeRole('ROLE_USER', $email);
        $userId = $this->userModel->createAccount([
            'username' => $username,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'photo_profil' => $photo['path'],
            'profile_picture' => $photo['path'],
            'created_at' => date('Y-m-d H:i:s'),
            'is_verified' => 0,
            'verification_code' => $verificationCode,
            'verification_code_expires_at' => date('Y-m-d H:i:s', time() + (10 * 60))
        ]);

        if(!$userId) {
            return ['success' => false, 'error' => "Failed to create the account."];
        }

        $mailSent = $this->mailerService->sendVerificationEmail($email, $username, $verificationCode);
        return [
            'success' => true,
            'user_id' => $userId,
            'email' => $email,
            'verification_code' => $verificationCode,
            'mail_sent' => $mailSent
        ];
    }

    public function verify($email, $code) {
        return $this->userModel->verifyAccount($email, $code);
    }

    public function updateProfile($userId, $data, $files = []) {
        $user = $this->userModel->readOne($userId);
        if(!$user) {
            return ['success' => false, 'error' => "User not found."];
        }

        $username = trim((string) ($data['username'] ?? ''));
        if($username === '') {
            return ['success' => false, 'error' => "Username is required."];
        }

        if($this->userModel->usernameExists($username, $userId)) {
            return ['success' => false, 'error' => "This username is already taken."];
        }

        $payload = ['username' => $username];
        $newPassword = (string) ($data['password'] ?? '');
        if($newPassword !== '') {
            if(strlen($newPassword) < 6) {
                return ['success' => false, 'error' => "New password must contain at least 6 characters."];
            }
            $payload['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $photo = $this->storeProfilePhoto($data, $files, $user['PhotoProfil'] ?? ($user['profile_picture'] ?? null));
        if(!$photo['ok']) {
            return ['success' => false, 'error' => $photo['error']];
        }
        if($photo['path'] !== ($user['PhotoProfil'] ?? ($user['profile_picture'] ?? null))) {
            $payload['photo_profil'] = $photo['path'];
        }

        if(!$this->userModel->updateProfile($userId, $payload)) {
            return ['success' => false, 'error' => "Failed to update the profile."];
        }

        return ['success' => true, 'user' => $this->userModel->readOne($userId)];
    }

    private function storeProfilePhoto($data, $files = [], $existingPath = null) {
        $base64 = trim((string) ($data['photo_data'] ?? ''));
        if($base64 !== '') {
            return $this->storeBase64Photo($base64);
        }

        if(!empty($files['photo_file']['name'])) {
            return $this->storeUploadedPhoto($files['photo_file']);
        }

        return ['ok' => true, 'path' => $existingPath];
    }

    private function storeBase64Photo($base64) {
        if(!preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/i', $base64, $matches)) {
            return ['ok' => false, 'error' => "Unsupported profile photo format."];
        }

        $extension = strtolower($matches[1]);
        if($extension === 'jpeg') {
            $extension = 'jpg';
        }

        $raw = preg_replace('/^data:image\/[a-z0-9.+-]+;base64,/i', '', $base64);
        $decoded = base64_decode(str_replace(' ', '+', $raw), true);
        if($decoded === false) {
            return ['ok' => false, 'error' => "Invalid profile photo data."];
        }

        return $this->persistPhotoBinary($decoded, $extension);
    }

    private function storeUploadedPhoto($file) {
        if(empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['ok' => false, 'error' => "Invalid profile photo upload."];
        }

        if(($file['size'] ?? 0) > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => "Profile photo must be smaller than 5MB."];
        }

        $mimeType = null;
        if(function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];
        if($mimeType && !isset($allowed[$mimeType])) {
            return ['ok' => false, 'error' => "Only JPG, PNG or WEBP profile photos are allowed."];
        }

        $extension = $allowed[$mimeType] ?? strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if(!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $extension = 'jpg';
        }
        if($extension === 'jpeg') {
            $extension = 'jpg';
        }

        $binary = file_get_contents($file['tmp_name']);
        if($binary === false) {
            return ['ok' => false, 'error' => "Failed to read the uploaded photo."];
        }

        return $this->persistPhotoBinary($binary, $extension);
    }

    private function persistPhotoBinary($binary, $extension) {
        $storageDir = tunivoyage_upload_directory('profiles');
        if(!tunivoyage_ensure_directory($storageDir)) {
            return ['ok' => false, 'error' => "Unable to prepare the profile photo directory."];
        }

        $fileName = uniqid('profile_', true) . "." . $extension;
        $target = rtrim($storageDir, "/\\") . DIRECTORY_SEPARATOR . $fileName;
        if(file_put_contents($target, $binary) === false) {
            return ['ok' => false, 'error' => "Failed to store the profile photo."];
        }

        return ['ok' => true, 'path' => tunivoyage_upload_public_path('profiles', $fileName)];
    }
}
?>
