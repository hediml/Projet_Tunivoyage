<?php
use App\Controller\Admin\Forum\Legacy\AdminForumController;
use App\Controller\Admin\Messages\Legacy\AdminMessageController;
use App\Controller\Admin\Utilisateur\Legacy\AdminUserController;
use App\Controller\Forum\Legacy\CommentController;
use App\Controller\Forum\Legacy\LikeController;
use App\Controller\Forum\Legacy\PostController;
use App\Controller\Messages\Legacy\MessageController;
use App\Controller\Utilisateur\Legacy\AuthController;
use App\Model\Forum\Comment;
use App\Model\Forum\Like;
use App\Model\Forum\Post;
use App\Model\Utilisateur\LegacyUser;
use Symfony\Component\Dotenv\Dotenv;

$sessionDir = __DIR__ . '/var/sessions/native';
if(!is_dir($sessionDir)) {
    @mkdir($sessionDir, 0777, true);
}
if(is_dir($sessionDir)) {
    session_save_path($sessionDir);
}
session_start();

require_once __DIR__ . '/vendor/autoload.php';

if (
    class_exists(Dotenv::class)
    && is_file(__DIR__ . '/.env')
    && !isset($_SERVER['APP_ENV'])
    && !isset($_ENV['APP_ENV'])
) {
    (new Dotenv())->bootEnv(__DIR__ . '/.env');
}

define('VIEW_ROOT', __DIR__ . '/src/View');

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/src/Support/upload_helpers.php";

$db = (new Database())->getConnection();

function appBasePath() {
    static $basePath = null;
    if($basePath !== null) {
        return $basePath;
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $dir = str_replace('\\', '/', dirname($scriptName));
    if($dir === '/' || $dir === '\\' || $dir === '.') {
        $basePath = '';
        return $basePath;
    }

    $basePath = rtrim($dir, '/');
    return $basePath;
}

function appUrl($path = '') {
    $basePath = appBasePath();
    $normalized = ltrim((string) $path, '/');
    if($normalized === '') {
        return ($basePath === '' ? '/' : $basePath . '/');
    }
    return ($basePath === '' ? '' : $basePath) . '/' . $normalized;
}

function detectActionFromRequest() {
    $actionFromQuery = trim((string) ($_GET['action'] ?? ''));
    if($actionFromQuery !== '') {
        return $actionFromQuery;
    }

    $requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $normalizedPath = rtrim(str_replace('\\', '/', (string) $requestPath), '/');
    if($normalizedPath === '') {
        $normalizedPath = '/';
    }

    $basePath = appBasePath();
    if($basePath !== '' && strpos($normalizedPath, $basePath) === 0) {
        $normalizedPath = substr($normalizedPath, strlen($basePath));
        if($normalizedPath === '' || $normalizedPath === false) {
            $normalizedPath = '/';
        }
    }

    switch($normalizedPath) {
        case '/':
        case '/index.php':
            return 'home';
        case '/home':
            return 'home';
        case '/forum':
            return 'posts';
        case '/login':
            return 'login';
        case '/register':
            return 'register';
        case '/verify':
            return 'verify';
        case '/profile':
            return 'profile';
        case '/messages':
            return 'messages';
        case '/chat':
            return 'chat';
        case '/logout':
            return 'logout';
        case '/admin':
            return 'admin_dashboard';
        case '/admin/users':
            return 'admin_users';
        case '/face-login':
            return 'face_login';
        case '/face-login/success':
            return 'face_login_success';
        case '/delete-account':
            return 'delete_account';
        default:
            return 'home';
    }
}

$action = detectActionFromRequest();

function isAuthenticated() {
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
}

function isDevEnvironment() {
    $value = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? getenv('APP_ENV');
    return strtolower((string) $value) === 'dev';
}

function normalizeRoleValue($role) {
    $value = strtoupper(trim((string) $role));
    if($value === 'ROLE_ADMIN' || $value === 'ADMIN') {
        return 'ROLE_ADMIN';
    }
    return 'ROLE_USER';
}

function defaultPathForRole($role) {
    return normalizeRoleValue($role) === 'ROLE_ADMIN' ? appUrl('admin/') : appUrl('index.php?action=home');
}

function syncAuthenticatedSession(array $user) {
    $_SESSION['user_id'] = (int) ($user['id_user'] ?? 0);
    $_SESSION['username'] = (string) ($user['username'] ?? 'User');
    $_SESSION['role'] = normalizeRoleValue($user['role'] ?? 'ROLE_USER');
    $_SESSION['email'] = $user['email'] ?? null;
    $_SESSION['photo_profil'] = $user['PhotoProfil'] ?? ($user['profile_picture'] ?? null);
    $_SESSION['is_verified'] = (int) ($user['isVerified'] ?? 0);
}

function mediaUrl($path) {
    $value = trim((string) $path);
    if($value === '') {
        return '';
    }

    $normalizedMediaPath = tunivoyage_extract_upload_relative_path($value);
    if($normalizedMediaPath === '') {
        return '';
    }

    if(preg_match('#^https?://#i', $normalizedMediaPath) || strpos($normalizedMediaPath, '/') === 0) {
        return $normalizedMediaPath;
    }

    return appUrl($normalizedMediaPath);
}

function profilePhotoUrl($path) {
    $value = trim((string) $path);
    if($value === '') {
        return '';
    }

    $normalizedMediaPath = tunivoyage_extract_upload_relative_path($value, 'profiles');
    if($normalizedMediaPath === '') {
        return '';
    }

    if(preg_match('#^https?://#i', $normalizedMediaPath) || strpos($normalizedMediaPath, '/') === 0) {
        return $normalizedMediaPath;
    }

    return appUrl($normalizedMediaPath);
}

function sanitizeReturnPath($value, $defaultPath = 'index.php?action=posts') {
    $target = trim((string) $value);
    if($target === '' || preg_match('/[\r\n]/', $target)) {
        return $defaultPath;
    }

    $allowedPrefixes = [
        appUrl('destinations'),
        appUrl('boutique'),
        appUrl('reclamations'),
        appUrl('mes-reservations'),
        appUrl('calendrier-voyages'),
        appUrl('client/reservation'),
        appUrl('admin/destination'),
        appUrl('admin/boutique'),
        appUrl('admin/reclamations'),
        appUrl('admin/reservation'),
        appUrl('admin/type-destination'),
        appUrl('forum/'),
        appUrl('messages/'),
        appUrl('login/'),
        appUrl('register/'),
        appUrl('verify/'),
        appUrl('profile/'),
        appUrl('index.php'),
        '/forum/',
        '/messages/',
        '/boutique',
        '/reclamations',
        '/login/',
        '/register/',
        '/verify/',
        '/profile/',
        '/destinations',
        '/admin/boutique',
        '/admin/reclamations',
        '/mes-reservations',
        '/calendrier-voyages',
        '/client/reservation',
        '/admin/destination',
        '/admin/reservation',
        '/admin/type-destination',
        'index.php?action='
    ];

    foreach($allowedPrefixes as $prefix) {
        if(strpos($target, $prefix) === 0) {
            return $target;
        }
    }

    return $defaultPath;
}

function isAdminRole() {
    return normalizeRoleValue($_SESSION['role'] ?? '') === 'ROLE_ADMIN';
}

function requireAuth($jsonResponse = false) {
    if(isAuthenticated()) {
        return;
    }

    if($jsonResponse) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'Authentication required.'
        ]);
        exit();
    }

    $_SESSION['error'] = "Please log in to continue.";
    $next = $_SERVER['REQUEST_URI'] ?? appUrl('forum/');
    header("Location: " . appUrl('login/?next=' . urlencode($next)));
    exit();
}

function requireAdminRole() {
    requireAuth();

    if(isAdminRole()) {
        return;
    }

    http_response_code(403);
    include VIEW_ROOT . "/layout/header.php";
    echo '<div class="card"><h2>403 - Access denied</h2><p>This section is restricted to ROLE_ADMIN users.</p></div>';
    include VIEW_ROOT . "/layout/footer.php";
    exit();
}

if(isset($_SESSION['user_id']) && (!isset($_SESSION['role']) || !isset($_SESSION['email']) || !isset($_SESSION['username']))) {
    $userModel = new LegacyUser($db);
    $user = $userModel->readOne($_SESSION['user_id']);
    if($user) {
        syncAuthenticatedSession($user);
    } else {
        session_unset();
        session_destroy();
        session_start();
    }
}

switch($action) {
    case 'face_login':
        if(!isAuthenticated()) {
            header("Location: " . appUrl('login/'));
            exit();
        }
        // Already face-verified — skip to dashboard
        if(!empty($_SESSION['face_verified'])) {
            header("Location: " . defaultPathForRole($_SESSION['role'] ?? 'ROLE_USER'));
            exit();
        }
        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/security/face_login.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'face_login_success':
        if(!isAuthenticated()) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            exit();
        }
        if($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit();
        }
        $body = (string) file_get_contents('php://input');
        $data = json_decode($body, true);
        $resemblance = (int) ($data['resemblance'] ?? 0);
        if($resemblance >= 90) {
            $_SESSION['face_verified'] = true;
            $targetUrl = $_SESSION['face_login_target'] ?? defaultPathForRole($_SESSION['role'] ?? 'ROLE_USER');
            unset($_SESSION['face_login_target']);
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'redirectUrl' => $targetUrl]);
        } else {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Resemblance too low']);
        }
        exit();

    case 'home':
        requireAuth();
        $userModel = new LegacyUser($db);
        $dashboardStats = $userModel->getDashboardStats((int) ($_SESSION['user_id'] ?? 0));
        $bodyClass = 'legacy-home-view';
        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/home/index.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'login':
        if(isAuthenticated()) {
            header("Location: " . defaultPathForRole($_SESSION['role'] ?? 'ROLE_USER'));
            exit();
        }

        $next = $_GET['next'] ?? ($_POST['next'] ?? appUrl('index.php?action=home'));
        $nextNormalized = ltrim((string) $next, '/');
        $appIndexPath = ltrim(appUrl('index.php'), '/');
        if(strpos($nextNormalized, 'index.php') === 0) {
            $next = $nextNormalized;
        } elseif($appIndexPath !== '' && strpos($nextNormalized, $appIndexPath) === 0) {
            $next = '/' . $nextNormalized;
        } elseif(strpos($nextNormalized, 'hedi_web/index.php') === 0) {
            $next = '/' . $nextNormalized;
        } elseif(strpos($nextNormalized, 'forum/') === 0 || $nextNormalized === 'forum') {
            $next = appUrl('forum/');
        } elseif(strpos($nextNormalized, 'messages/') === 0 || $nextNormalized === 'messages') {
            $next = appUrl('messages/');
        } elseif(strpos($nextNormalized, 'login/') === 0 || $nextNormalized === 'login') {
            $next = appUrl('login/');
        } elseif(strpos($nextNormalized, 'register/') === 0 || $nextNormalized === 'register') {
            $next = appUrl('register/');
        } else {
            $next = appUrl('index.php?action=home');
        }

        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            if($email === '' || $password === '') {
                $_SESSION['error'] = "Email and password are required.";
                header("Location: " . appUrl('login/?next=' . urlencode($next)));
                exit();
            }

            $authCtrl = new AuthController($db);
            $loginResult = $authCtrl->login($email, $password);
            if($loginResult['success']) {
                syncAuthenticatedSession($loginResult['user']);
                $_SESSION['message'] = "Welcome, " . ($_SESSION['username'] ?? 'User') . ".";
                $defaultNext = defaultPathForRole($_SESSION['role'] ?? 'ROLE_USER');
                $target = sanitizeReturnPath($next, $defaultNext);
                if($target === appUrl('login/')) {
                    $target = $defaultNext;
                }
                
                // Store the intended destination and redirect to face verification
                $_SESSION['face_login_target'] = $target;
                header("Location: /face-login");
                exit();
            }

            if(($loginResult['error'] ?? '') === 'WRONG_PASSWORD') {
                $_SESSION['error'] = "Mot de passe incorrect.";
                $_SESSION['failed_email'] = $email; // Remember email for the forgot password button
            } else {
                $_SESSION['error'] = $loginResult['error'] ?? "Invalid credentials.";
                unset($_SESSION['failed_email']);
            }
            
            header("Location: " . appUrl('login/?next=' . urlencode($next)));
            exit();
        }

        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/utilisateur/login.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'register':
        if(isAuthenticated()) {
            header("Location: " . defaultPathForRole($_SESSION['role'] ?? 'ROLE_USER'));
            exit();
        }

        $registerData = [
            'username' => trim((string) ($_POST['username'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? ''))
        ];
        $registerError = '';

        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            $authCtrl = new AuthController($db);
            $registerResult = $authCtrl->register($_POST, $_FILES);
            if($registerResult['success']) {
                $_SESSION['verify_email'] = $registerResult['email'];
                $_SESSION['message'] = "Compte cree. Verifiez votre boite mail pour recuperer le code.";
                header("Location: " . appUrl('index.php?action=verify'));
                exit();
            }

            $registerError = $registerResult['error'] ?? "Failed to create the account.";
        }

        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/utilisateur/register.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'verify':
        if(isAuthenticated()) {
            header("Location: " . defaultPathForRole($_SESSION['role'] ?? 'ROLE_USER'));
            exit();
        }

        $verifyEmail = trim((string) ($_SESSION['verify_email'] ?? ($_GET['email'] ?? '')));
        if($verifyEmail === '') {
            $_SESSION['error'] = "Please create an account before verification.";
            header("Location: " . appUrl('index.php?action=register'));
            exit();
        }

        $verifyError = '';
        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            $authCtrl = new AuthController($db);
            $verifyResult = $authCtrl->verify($verifyEmail, $_POST['code'] ?? '');
            if($verifyResult['success']) {
                unset($_SESSION['verify_email']);
                $_SESSION['message'] = "Your account is now verified. Please log in.";
                header("Location: " . appUrl('login/'));
                exit();
            }

            $verifyError = $verifyResult['error'] ?? "Verification failed.";
        }

        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/utilisateur/verify.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'forgot_password_request':
        if(isAuthenticated()) {
            header("Location: " . defaultPathForRole($_SESSION['role'] ?? 'ROLE_USER'));
            exit();
        }
        $email = $_SESSION['failed_email'] ?? '';
        if ($email === '') {
            header("Location: " . appUrl('login/'));
            exit();
        }
        $authCtrl = new AuthController($db);
        $res = $authCtrl->forgotPassword($email);
        if($res['success']) {
            $_SESSION['message'] = "Un code de réinitialisation a été envoyé à votre adresse email.";
            $_SESSION['reset_email'] = $email;
            header("Location: " . appUrl('index.php?action=reset_password'));
            exit();
        } else {
            $_SESSION['error'] = $res['error'] ?? "Erreur lors de l'envoi de l'email.";
            header("Location: " . appUrl('login/'));
            exit();
        }

    case 'reset_password':
        if(isAuthenticated()) {
            header("Location: " . defaultPathForRole($_SESSION['role'] ?? 'ROLE_USER'));
            exit();
        }
        $resetEmail = trim((string) ($_SESSION['reset_email'] ?? ($_GET['email'] ?? '')));
        if($resetEmail === '') {
            $_SESSION['error'] = "Veuillez d'abord demander une réinitialisation de mot de passe.";
            header("Location: " . appUrl('login/'));
            exit();
        }

        $resetError = '';
        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = $_POST;
            $data['email'] = $resetEmail;
            $authCtrl = new AuthController($db);
            $res = $authCtrl->resetPassword($data);
            if($res['success']) {
                unset($_SESSION['reset_email']);
                unset($_SESSION['failed_email']);
                $_SESSION['message'] = "Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.";
                header("Location: " . appUrl('login/'));
                exit();
            }
            $resetError = $res['error'] ?? "Échec de la réinitialisation.";
        }

        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/utilisateur/reset_password.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'profile':
        requireAuth();
        $authCtrl = new AuthController($db);
        $userModel = new LegacyUser($db);
        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            $profileResult = $authCtrl->updateProfile((int) ($_SESSION['user_id'] ?? 0), $_POST, $_FILES);
            $_SESSION[$profileResult['success'] ? 'message' : 'error'] = $profileResult['success']
                ? "Profile updated successfully."
                : ($profileResult['error'] ?? "Failed to update the profile.");

            if($profileResult['success'] && !empty($profileResult['user'])) {
                syncAuthenticatedSession($profileResult['user']);
            }

            header("Location: " . appUrl('index.php?action=profile'));
            exit();
        }

        $currentUser = $userModel->readOne((int) ($_SESSION['user_id'] ?? 0));
        if(!$currentUser) {
            session_unset();
            session_destroy();
            session_start();
            $_SESSION['error'] = "Please log in again.";
            header("Location: " . appUrl('login/'));
            exit();
        }

        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/utilisateur/profile.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'posts':
        requireAuth();
        $ctrl = new PostController($db);
        $likeModel = new Like($db);
        $posts = $likeModel->attachPostStats($ctrl->index(), (int) ($_SESSION['user_id'] ?? 0));
        $commentModel = new Comment($db);
        $shareUsers = (new LegacyUser($db))->readAll((int) ($_SESSION['user_id'] ?? 0))->fetchAll(PDO::FETCH_ASSOC);
        $commentsByPost = [];
        foreach($posts as $postItem) {
            $postId = (int) ($postItem['post_id'] ?? 0);
            if($postId <= 0) {
                continue;
            }
            $commentsByPost[$postId] = $likeModel->attachCommentStats(
                $commentModel->readByPostId($postId)->fetchAll(PDO::FETCH_ASSOC),
                (int) ($_SESSION['user_id'] ?? 0)
            );
        }
        $bodyClass = 'legacy-forum-view';
        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/forum/index.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'posts_reaction_toggle':
        requireAuth();
        if($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . appUrl('forum/'));
            exit();
        }

        $postId = (int) ($_POST['post_id'] ?? 0);
        $reactionType = (string) ($_POST['reaction'] ?? Like::REACTION_LIKE);
        $defaultReturn = $postId > 0 ? appUrl('index.php?action=posts_view&id=' . $postId) : appUrl('forum/');
        $returnTo = sanitizeReturnPath($_POST['return_to'] ?? '', $defaultReturn);
        $likeCtrl = new LikeController($db);
        $res = $likeCtrl->reactToPost($postId, (int) ($_SESSION['user_id'] ?? 0), $reactionType);
        if($res !== true) {
            $_SESSION['error'] = $res;
        }
        header("Location: " . $returnTo);
        exit();

    case 'posts_create':
        requireAuth();
        $ctrl = new PostController($db);
        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = $_POST;
            $data['user_id'] = $_SESSION['user_id'] ?? 0;
            $res = $ctrl->create($data, $_FILES);
            if($res === true) {
                $_SESSION['message'] = "Post created successfully.";
                header("Location: index.php?action=posts");
                exit();
            }

            $_SESSION['error'] = $res;
            header("Location: index.php?action=posts_create");
            exit();
        }

        $bodyClass = 'legacy-forum-view';
        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/forum/create.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'posts_edit':
        requireAuth();
        $postId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        if($postId <= 0) {
            $_SESSION['error'] = "Invalid post ID.";
            header("Location: " . appUrl('forum/'));
            exit();
        }

        $ctrl = new PostController($db);
        $post = $ctrl->getById($postId);
        if(!$post) {
            $_SESSION['error'] = "Post not found.";
            header("Location: " . appUrl('forum/'));
            exit();
        }

        if((int) ($_SESSION['user_id'] ?? 0) !== (int) $post['user_id'] && !isAdminRole()) {
            $_SESSION['error'] = "You are not allowed to edit this post.";
            header("Location: " . appUrl('forum/'));
            exit();
        }

        $defaultReturn = appUrl('index.php?action=posts_view&id=' . $postId);
        $returnTo = sanitizeReturnPath($_GET['return_to'] ?? $_POST['return_to'] ?? '', $defaultReturn);

        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            $res = $ctrl->update($postId, $_POST, $_FILES);
            $_SESSION[$res === true ? 'message' : 'error'] = $res === true
                ? "Post updated successfully."
                : $res;
            header("Location: " . ($res === true ? $returnTo : appUrl('index.php?action=posts_edit&id=' . $postId . '&return_to=' . rawurlencode($returnTo))));
            exit();
        }

        $bodyClass = 'legacy-forum-view';
        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/forum/edit.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'posts_delete':
        requireAuth();
        $postId = (int) ($_GET['id'] ?? 0);
        if($postId <= 0) {
            $_SESSION['error'] = "Invalid post ID.";
            header("Location: " . appUrl('forum/'));
            exit();
        }

        $ctrl = new PostController($db);
        $post = $ctrl->getById($postId);
        if(!$post) {
            $_SESSION['error'] = "Post not found.";
            header("Location: " . appUrl('forum/'));
            exit();
        }

        if((int) ($_SESSION['user_id'] ?? 0) !== (int) $post['user_id'] && !isAdminRole()) {
            $_SESSION['error'] = "You are not allowed to delete this post.";
            header("Location: " . appUrl('forum/'));
            exit();
        }

        $deleted = $ctrl->delete($postId, true);
        $_SESSION[$deleted ? 'message' : 'error'] = $deleted
            ? "Post deleted successfully."
            : "Failed to delete post.";
        header("Location: " . appUrl('forum/'));
        exit();

    case 'posts_view':
        $postId = (int) ($_GET['id'] ?? 0);
        if($postId <= 0) {
            $_SESSION['error'] = "Invalid post ID.";
            header("Location: " . appUrl('forum/'));
            exit();
        }

        $ctrl = new PostController($db);
        $likeModel = new Like($db);
        $post = $ctrl->getById($postId);
        if(!$post) {
            $_SESSION['error'] = "Post not found.";
            header("Location: " . appUrl('forum/'));
            exit();
        }
        $post = $likeModel->attachPostStats([$post], (int) ($_SESSION['user_id'] ?? 0))[0];

        $commentModel = new Comment($db);
        $stmt = $commentModel->readByPostId($postId);
        $comments = $likeModel->attachCommentStats($stmt->fetchAll(PDO::FETCH_ASSOC), (int) ($_SESSION['user_id'] ?? 0));
        $shareUsers = isAuthenticated()
            ? (new LegacyUser($db))->readAll((int) ($_SESSION['user_id'] ?? 0))->fetchAll(PDO::FETCH_ASSOC)
            : [];
        $bodyClass = 'legacy-forum-view';

        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/forum/view.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'posts_like_toggle':
        requireAuth();
        if($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . appUrl('forum/'));
            exit();
        }

        $postId = (int) ($_POST['post_id'] ?? 0);
        $reactionType = (string) ($_POST['reaction'] ?? Like::REACTION_LIKE);
        $defaultReturn = $postId > 0 ? appUrl('index.php?action=posts_view&id=' . $postId) : appUrl('forum/');
        $returnTo = sanitizeReturnPath($_POST['return_to'] ?? '', $defaultReturn);
        $likeCtrl = new LikeController($db);
        $res = $likeCtrl->reactToPost($postId, (int) ($_SESSION['user_id'] ?? 0), $reactionType);
        if($res !== true) {
            $_SESSION['error'] = $res;
        }
        header("Location: " . $returnTo);
        exit();

    case 'comments_like_toggle':
        requireAuth();
        if($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . appUrl('forum/'));
            exit();
        }

        $commentId = (int) ($_POST['comment_id'] ?? 0);
        $postId = (int) ($_POST['post_id'] ?? 0);
        $reactionType = (string) ($_POST['reaction'] ?? Like::REACTION_LIKE);
        $defaultReturn = $postId > 0 ? appUrl('index.php?action=posts_view&id=' . $postId) : appUrl('forum/');
        $returnTo = sanitizeReturnPath($_POST['return_to'] ?? '', $defaultReturn);
        $likeCtrl = new LikeController($db);
        $res = $likeCtrl->reactToComment($commentId, (int) ($_SESSION['user_id'] ?? 0), $reactionType);
        if($res !== true) {
            $_SESSION['error'] = $res;
        }
        header("Location: " . $returnTo);
        exit();

    case 'comments_reaction_toggle':
        requireAuth();
        if($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . appUrl('forum/'));
            exit();
        }

        $commentId = (int) ($_POST['comment_id'] ?? 0);
        $postId = (int) ($_POST['post_id'] ?? 0);
        $reactionType = (string) ($_POST['reaction'] ?? Like::REACTION_LIKE);
        $defaultReturn = $postId > 0 ? appUrl('index.php?action=posts_view&id=' . $postId) : appUrl('forum/');
        $returnTo = sanitizeReturnPath($_POST['return_to'] ?? '', $defaultReturn);
        $likeCtrl = new LikeController($db);
        $res = $likeCtrl->reactToComment($commentId, (int) ($_SESSION['user_id'] ?? 0), $reactionType);
        if($res !== true) {
            $_SESSION['error'] = $res;
        }
        header("Location: " . $returnTo);
        exit();

    case 'comments_add':
        requireAuth();
        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            $cCtrl = new CommentController($db);
            $data = $_POST;
            $data['user_id'] = $_SESSION['user_id'] ?? 0;
            $res = $cCtrl->add($data);
            $postId = (int) ($_POST['post_id'] ?? 0);
            $defaultReturn = "index.php?action=posts_view&id=" . $postId;
            $returnTo = sanitizeReturnPath($_POST['return_to'] ?? '', $defaultReturn);
            if($res !== true) {
                $_SESSION['error'] = $res;
            }
            header("Location: " . $returnTo);
            exit();
        }
        header("Location: index.php?action=posts");
        exit();

    case 'comments_delete':
        requireAuth();
        $commentId = (int) ($_GET['id'] ?? 0);
        $postId = (int) ($_GET['post_id'] ?? 0);
        if($commentId <= 0 || $postId <= 0) {
            $_SESSION['error'] = "Invalid comment ID.";
            header("Location: index.php?action=posts");
            exit();
        }

        $stmt = $db->prepare("SELECT user_id FROM comments WHERE id_comments = ?");
        $stmt->bindParam(1, $commentId);
        $stmt->execute();
        $commentOwner = $stmt->fetch(PDO::FETCH_ASSOC);
        if(!$commentOwner) {
            $_SESSION['error'] = "Comment not found.";
            header("Location: index.php?action=posts_view&id=" . $postId);
            exit();
        }

        if((int) ($_SESSION['user_id'] ?? 0) !== (int) $commentOwner['user_id'] && !isAdminRole()) {
            $_SESSION['error'] = "You are not allowed to delete this comment.";
            header("Location: index.php?action=posts_view&id=" . $postId);
            exit();
        }

        $cCtrl = new CommentController($db);
        $deleted = $cCtrl->delete($commentId);
        $defaultReturn = "index.php?action=posts_view&id=" . $postId;
        $returnTo = sanitizeReturnPath($_GET['return_to'] ?? '', $defaultReturn);
        $_SESSION[$deleted ? 'message' : 'error'] = $deleted
            ? "Comment deleted successfully."
            : "Failed to delete comment.";
        header("Location: " . $returnTo);
        exit();

    case 'messages':
        requireAuth();
        $mCtrl = new MessageController($db);
        $conversations = $mCtrl->conversations($_SESSION['user_id'] ?? 0);
        $userModel = new LegacyUser($db);
        $users = $userModel->readAll($_SESSION['user_id'] ?? 0)->fetchAll(PDO::FETCH_ASSOC);
        $bodyClass = 'legacy-messages-view';
        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/messages/conversations.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'chat':
        requireAuth();
        $withUserId = (int) ($_GET['with'] ?? 0);
        if($withUserId <= 0) {
            $_SESSION['error'] = "Invalid recipient.";
            header("Location: index.php?action=messages");
            exit();
        }

        $mCtrl = new MessageController($db);
        $userModel = new LegacyUser($db);
        $other_user = $userModel->readOne($withUserId);
        if(!$other_user) {
            $_SESSION['error'] = "User not found.";
            header("Location: index.php?action=messages");
            exit();
        }

        $messages = $mCtrl->chat($_SESSION['user_id'] ?? 0, $withUserId);
        $bodyClass = 'legacy-messages-view';
        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/messages/chat.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'messages_send_ajax':
        requireAuth(true);
        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            $mCtrl = new MessageController($db);
            $data = $_POST;
            $data['sender_id'] = $_SESSION['user_id'] ?? 0;
            $res = $mCtrl->send($data, $_FILES);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => ($res === true),
                'error' => ($res === true ? null : $res)
            ]);
            exit();
        }
        http_response_code(405);
        exit();

    case 'messages_sync':
        requireAuth(true);
        $withUserId = (int) ($_GET['with'] ?? 0);
        $lastId = (int) ($_GET['last_id'] ?? 0);
        $mCtrl = new MessageController($db);
        $data = $mCtrl->sync($_SESSION['user_id'] ?? 0, $withUserId, $lastId);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();

    case 'messages_reaction_toggle_ajax':
        requireAuth(true);
        if($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit();
        }

        $messageId = (int) ($_POST['message_id'] ?? 0);
        $reactionType = (string) ($_POST['reaction'] ?? Like::REACTION_LIKE);
        $mCtrl = new MessageController($db);
        $result = $mCtrl->react($messageId, (int) ($_SESSION['user_id'] ?? 0), $reactionType);

        header('Content-Type: application/json');
        if(is_string($result)) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'error' => $result,
            ]);
            exit();
        }

        echo json_encode([
            'success' => true,
            'stats' => $result,
        ]);
        exit();

    case 'messages_share_post':
        requireAuth();
        if($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . appUrl('forum/'));
            exit();
        }

        $postId = (int) ($_POST['post_id'] ?? 0);
        $defaultReturn = $postId > 0 ? appUrl('index.php?action=posts_view&id=' . $postId) : appUrl('forum/');
        $returnTo = sanitizeReturnPath($_POST['return_to'] ?? '', $defaultReturn);
        $receiverIdsInput = $_POST['receiver_ids'] ?? ($_POST['receiver_id'] ?? []);
        if(!is_array($receiverIdsInput)) {
            $receiverIdsInput = [$receiverIdsInput];
        }

        $receiverIds = [];
        foreach($receiverIdsInput as $receiverIdInput) {
            $receiverId = (int) $receiverIdInput;
            if($receiverId > 0) {
                $receiverIds[$receiverId] = $receiverId;
            }
        }
        $receiverIds = array_values($receiverIds);

        if(empty($receiverIds)) {
            $_SESSION['error'] = "Selectionnez au moins un destinataire.";
            header("Location: " . $returnTo);
            exit();
        }

        $userModel = new LegacyUser($db);
        $mCtrl = new MessageController($db);
        $sharedCount = 0;
        $shareErrors = [];

        foreach($receiverIds as $receiverId) {
            if(!$userModel->readOne($receiverId)) {
                $shareErrors[] = "Un destinataire selectionne est introuvable.";
                continue;
            }

            $res = $mCtrl->send([
                'sender_id' => (int) ($_SESSION['user_id'] ?? 0),
                'receiver_id' => $receiverId,
                'content' => (string) ($_POST['share_note'] ?? ''),
                'shared_post_id' => $postId,
            ]);

            if($res === true) {
                $sharedCount++;
                continue;
            }

            $shareErrors[] = (string) $res;
        }

        $shareErrors = array_values(array_unique(array_filter($shareErrors)));
        if($sharedCount > 0) {
            $_SESSION['message'] = $sharedCount > 1
                ? "Post partage avec succes a " . $sharedCount . " utilisateurs."
                : "Post partage avec succes.";
        }

        if(!empty($shareErrors)) {
            $sessionError = implode(' ', array_slice($shareErrors, 0, 2));
            if(count($shareErrors) > 2) {
                $sessionError .= ' ...';
            }
            $_SESSION['error'] = $sessionError;
        } elseif($sharedCount === 0) {
            $_SESSION['error'] = "Impossible de partager ce post.";
        }

        header("Location: " . $returnTo);
        exit();

    case 'admin_dashboard':
        requireAdminRole();
        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/admin/dashboard.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'admin_users':
        requireAdminRole();
        $adminUserCtrl = new AdminUserController($db);
        $managedUsers = $adminUserCtrl->listUsers((int) ($_SESSION['user_id'] ?? 0));
        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/admin/utilisateur/users_list.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'admin_user_delete':
        requireAdminRole();
        if($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=admin_users");
            exit();
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        $adminUserCtrl = new AdminUserController($db);
        $deleteResult = $adminUserCtrl->deleteUser($userId);
        $_SESSION[$deleteResult['success'] ? 'message' : 'error'] = $deleteResult['success']
            ? "User account and related forum data deleted."
            : ($deleteResult['error'] ?? "Failed to delete the user.");
        header("Location: index.php?action=admin_users");
        exit();

    case 'admin_forum_posts':
        requireAdminRole();
        $adminCtrl = new AdminForumController($db);
        $posts = $adminCtrl->listPosts();
        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/admin/forum/list_posts.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'admin_forum_post_edit':
        requireAdminRole();
        $adminCtrl = new AdminForumController($db);
        $postId = (int) ($_GET['id'] ?? 0);
        if($postId <= 0) {
            $_SESSION['error'] = "Invalid post ID.";
            header("Location: index.php?action=admin_forum_posts");
            exit();
        }

        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            $res = $adminCtrl->updatePost($postId, $_POST, $_FILES);
            $_SESSION[$res === true ? 'message' : 'error'] = $res === true
                ? "Post updated successfully."
                : $res;
            header("Location: index.php?action=admin_forum_posts");
            exit();
        }

        $post = $adminCtrl->getPost($postId);
        if(!$post) {
            $_SESSION['error'] = "Post not found.";
            header("Location: index.php?action=admin_forum_posts");
            exit();
        }

        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/admin/forum/edit_post.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'admin_forum_post_delete':
        requireAdminRole();
        if($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=admin_forum_posts");
            exit();
        }

        $postId = (int) ($_POST['post_id'] ?? 0);
        $adminCtrl = new AdminForumController($db);
        $deleted = $adminCtrl->deletePost($postId);
        $_SESSION[$deleted ? 'message' : 'error'] = $deleted
            ? "Post and related comments deleted."
            : "Failed to delete post.";
        header("Location: index.php?action=admin_forum_posts");
        exit();

    case 'admin_forum_comments':
        requireAdminRole();
        $adminCtrl = new AdminForumController($db);
        $comments = $adminCtrl->listComments();
        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/admin/forum/list_comments.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'admin_forum_comment_delete':
        requireAdminRole();
        if($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=admin_forum_comments");
            exit();
        }

        $commentId = (int) ($_POST['comment_id'] ?? 0);
        $adminCtrl = new AdminForumController($db);
        $deleted = $adminCtrl->deleteComment($commentId);
        $_SESSION[$deleted ? 'message' : 'error'] = $deleted
            ? "Comment deleted."
            : "Failed to delete comment.";
        header("Location: index.php?action=admin_forum_comments");
        exit();

    case 'admin_messages':
        requireAdminRole();
        $adminCtrl = new AdminMessageController($db);
        $messages = $adminCtrl->listMessages();
        include VIEW_ROOT . "/layout/header.php";
        include VIEW_ROOT . "/admin/messages/list_messages.php";
        include VIEW_ROOT . "/layout/footer.php";
        break;

    case 'admin_message_delete':
        requireAdminRole();
        if($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=admin_messages");
            exit();
        }

        $messageId = (int) ($_POST['message_id'] ?? 0);
        $adminCtrl = new AdminMessageController($db);
        $deleted = $adminCtrl->deleteMessage($messageId);
        $_SESSION[$deleted ? 'message' : 'error'] = $deleted
            ? "Message deleted."
            : "Failed to delete message.";
        header("Location: index.php?action=admin_messages");
        exit();

    case 'delete_account':
        requireAuth();
        if($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . appUrl('profile/'));
            exit();
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if($userId <= 0) {
            $_SESSION['error'] = "Utilisateur introuvable.";
            header("Location: " . appUrl('profile/'));
            exit();
        }

        $userModel = new LegacyUser($db);
        $deleteResult = $userModel->deleteRegularUserAndContent($userId);

        if(!$deleteResult['success']) {
            $_SESSION['error'] = $deleteResult['error'] ?? "Impossible de supprimer le compte.";
            header("Location: " . appUrl('profile/'));
            exit();
        }

        // Account deleted — destroy session and redirect to login
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['message'] = "Votre compte a été supprimé avec succès.";
        header("Location: " . appUrl('login/'));
        exit();

    case 'logout':
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['message'] = "You have been logged out.";
        header("Location: " . appUrl('index.php?action=home'));
        exit();

    default:
        header("Location: " . appUrl('index.php?action=home'));
        exit();
}
?>
