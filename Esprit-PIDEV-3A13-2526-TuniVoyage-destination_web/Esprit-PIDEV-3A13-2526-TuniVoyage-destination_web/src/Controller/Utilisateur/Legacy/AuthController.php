<?php

namespace App\Controller\Utilisateur\Legacy;

use App\Model\Utilisateur\LegacyUser;
use App\Service\Utilisateur\MailerService;
use App\Validation\Legacy\LegacyAttributeValidator;
use App\Validation\Legacy\Utilisateur\LoginInput;
use App\Validation\Legacy\Utilisateur\ProfileUpdateInput;
use App\Validation\Legacy\Utilisateur\RegisterInput;
use App\Validation\Legacy\Utilisateur\VerifyInput;

class AuthController {
    private $userModel;
    private $mailerService;

    public function __construct($db) {
        $this->userModel = new LegacyUser($db);
        $this->mailerService = new MailerService();
    }

    public function login($email, $password) {
        $input = new LoginInput((string) $email, (string) $password);
        $validationError = LegacyAttributeValidator::firstError($input);
        if(null !== $validationError) {
            return ['success' => false, 'error' => $validationError];
        }

        if($this->userModel->login($input->email, $input->password)) {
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
            'error' => $this->userModel->last_error ?: 'Identifiants invalides.'
        ];
    }

    public function register($data, $files = []) {
        $input = new RegisterInput(
            (string) ($data['username'] ?? ''),
            (string) ($data['email'] ?? ''),
            (string) ($data['password'] ?? ''),
            (string) ($data['confirm_password'] ?? '')
        );
        $validationError = LegacyAttributeValidator::firstError($input);
        if(null !== $validationError) {
            return ['success' => false, 'error' => $validationError];
        }

        if($this->userModel->usernameExists($input->username)) {
            return ['success' => false, 'error' => "Ce nom utilisateur est deja utilise."];
        }

        if($this->userModel->emailExists($input->email)) {
            return ['success' => false, 'error' => "Cet email est deja utilise."];
        }

        $photo = $this->storeProfilePhoto($data, $files);
        if(!$photo['ok']) {
            return ['success' => false, 'error' => $photo['error']];
        }

        $storedPhotoPath = $photo['path'] ?? null;

        $verificationCode = sprintf("%06d", mt_rand(1, 999999));
        $role = $this->userModel->normalizeRole('ROLE_USER', $input->email);
        $userId = $this->userModel->createAccount([
            'username' => $input->username,
            'email' => $input->email,
            'password' => password_hash($input->password, PASSWORD_DEFAULT),
            'role' => $role,
            'photo_profil' => $photo['path'],
            'profile_picture' => $photo['path'],
            'created_at' => date('Y-m-d H:i:s'),
            'is_verified' => 0,
            'verification_code' => $verificationCode,
            'verification_code_expires_at' => date('Y-m-d H:i:s', time() + (10 * 60))
        ]);

        if(!$userId) {
            $this->cleanupProfilePhoto($storedPhotoPath);
            return ['success' => false, 'error' => "Impossible de creer le compte."];
        }

        $mailSent = $this->mailerService->sendVerificationEmail($input->email, $input->username, $verificationCode);
        if(!$mailSent) {
            $this->userModel->deleteAccountById($userId);
            $this->cleanupProfilePhoto($storedPhotoPath);

            $mailerError = trim((string) $this->mailerService->getLastError());
            if($mailerError !== '') {
                error_log('Registration mail failure for ' . $input->email . ': ' . $mailerError);
            }

            return [
                'success' => false,
                'error' => "Impossible d'envoyer l'email de verification. Verifiez la configuration Gmail puis reessayez."
            ];
        }

        return [
            'success' => true,
            'user_id' => $userId,
            'email' => $input->email,
            'mail_sent' => $mailSent
        ];
    }

    public function verify($email, $code) {
        $input = new VerifyInput((string) $email, (string) $code);
        $validationError = LegacyAttributeValidator::firstError($input);
        if(null !== $validationError) {
            return ['success' => false, 'error' => $validationError];
        }

        return $this->userModel->verifyAccount($input->email, $input->code);
    }

    public function forgotPassword($email) {
        $email = trim((string) $email);
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => "Email invalide."];
        }

        $user = $this->userModel->readByEmail($email);
        if(!$user) {
            return ['success' => false, 'error' => "Compte introuvable."];
        }

        $code = $this->userModel->generatePasswordResetCode($email);
        if(!$code) {
            return ['success' => false, 'error' => "Impossible de générer le code de réinitialisation."];
        }

        $mailSent = $this->mailerService->sendPasswordResetEmail($user['email'], $user['username'], $code);
        if(!$mailSent) {
            return ['success' => false, 'error' => "Impossible d'envoyer l'email. Vérifiez votre configuration."];
        }

        return ['success' => true];
    }

    public function resetPassword($data) {
        $email = trim((string) ($data['email'] ?? ''));
        $code = trim((string) ($data['code'] ?? ''));
        $newPassword = (string) ($data['new_password'] ?? '');
        $confirmPassword = (string) ($data['confirm_password'] ?? '');

        if($email === '' || $code === '' || $newPassword === '') {
            return ['success' => false, 'error' => "Tous les champs sont requis."];
        }

        if($newPassword !== $confirmPassword) {
            return ['success' => false, 'error' => "Les mots de passe ne correspondent pas."];
        }

        if(strlen($newPassword) < 6) {
            return ['success' => false, 'error' => "Le mot de passe doit contenir au moins 6 caractères."];
        }

        return $this->userModel->resetPassword($email, $code, $newPassword);
    }

    public function updateProfile($userId, $data, $files = []) {
        $user = $this->userModel->readOne($userId);
        if(!$user) {
            return ['success' => false, 'error' => "Utilisateur introuvable."];
        }

        $input = new ProfileUpdateInput(
            (string) ($data['username'] ?? ''),
            (string) ($data['password'] ?? '')
        );
        $validationError = LegacyAttributeValidator::firstError($input);
        if(null !== $validationError) {
            return ['success' => false, 'error' => $validationError];
        }

        if($this->userModel->usernameExists($input->username, $userId)) {
            return ['success' => false, 'error' => "Ce nom utilisateur est deja utilise."];
        }

        $payload = ['username' => $input->username];
        if($input->password !== '') {
            $payload['password'] = password_hash($input->password, PASSWORD_DEFAULT);
        }

        $photo = $this->storeProfilePhoto($data, $files, $user['PhotoProfil'] ?? ($user['profile_picture'] ?? null));
        if(!$photo['ok']) {
            return ['success' => false, 'error' => $photo['error']];
        }
        if($photo['path'] !== ($user['PhotoProfil'] ?? ($user['profile_picture'] ?? null))) {
            $payload['photo_profil'] = $photo['path'];
        }

        if(!$this->userModel->updateProfile($userId, $payload)) {
            return ['success' => false, 'error' => "Impossible de mettre a jour le profil."];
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
            return ['ok' => false, 'error' => "Le format de la photo de profil n'est pas pris en charge."];
        }

        $extension = strtolower($matches[1]);
        if($extension === 'jpeg') {
            $extension = 'jpg';
        }

        $raw = preg_replace('/^data:image\/[a-z0-9.+-]+;base64,/i', '', $base64);
        $decoded = base64_decode(str_replace(' ', '+', $raw), true);
        if($decoded === false) {
            return ['ok' => false, 'error' => "Les donnees de la photo de profil sont invalides."];
        }
        if(strlen($decoded) > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => "La photo de profil ne doit pas depasser 5 Mo."];
        }

        return $this->persistPhotoBinary($decoded, $extension);
    }

    private function storeUploadedPhoto($file) {
        if(empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['ok' => false, 'error' => "Le televersement de la photo de profil est invalide."];
        }

        if(($file['size'] ?? 0) > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => "La photo de profil ne doit pas depasser 5 Mo."];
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
            return ['ok' => false, 'error' => "Seules les photos JPG, PNG ou WEBP sont autorisees."];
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
            return ['ok' => false, 'error' => "Impossible de lire la photo televersee."];
        }

        return $this->persistPhotoBinary($binary, $extension);
    }

    private function persistPhotoBinary($binary, $extension) {
        $storageDir = tunivoyage_upload_directory('profiles');
        if(!tunivoyage_ensure_directory($storageDir)) {
            return ['ok' => false, 'error' => "Impossible de preparer le dossier des photos de profil."];
        }

        $fileName = uniqid('profile_', true) . "." . $extension;
        $target = rtrim($storageDir, "/\\") . DIRECTORY_SEPARATOR . $fileName;
        if(file_put_contents($target, $binary) === false) {
            return ['ok' => false, 'error' => "Impossible d'enregistrer la photo de profil."];
        }

        return ['ok' => true, 'path' => tunivoyage_upload_public_path('profiles', $fileName)];
    }

    private function cleanupProfilePhoto($path) {
        $relativePath = tunivoyage_extract_upload_relative_path((string) $path, 'profiles');
        if($relativePath === '') {
            return;
        }

        $normalized = str_replace('\\', '/', $relativePath);
        if(strpos($normalized, 'tunivoyage_uploads/profiles/') !== 0) {
            return;
        }

        $absolutePath = tunivoyage_upload_root() . '/' . substr($normalized, strlen('tunivoyage_uploads/'));
        if(is_file($absolutePath)) {
            @unlink($absolutePath);
        }
    }
}
?>
