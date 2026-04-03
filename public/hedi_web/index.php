<?php
chdir(__DIR__);
session_start();

if (
    !isset($_SESSION['user_id']) &&
    isset($_SESSION['_sf2_attributes']) &&
    is_array($_SESSION['_sf2_attributes'])
) {
    foreach (['user_id', 'username', 'email', 'role'] as $legacyKey) {
        if (isset($_SESSION['_sf2_attributes'][$legacyKey])) {
            $_SESSION[$legacyKey] = $_SESSION['_sf2_attributes'][$legacyKey];
        }
    }
}

require_once "config/database.php";
require_once "controllers/PostController.php";
require_once "controllers/CommentController.php";
require_once "controllers/MessageController.php";
require_once "controllers/AdminForumController.php";
require_once "controllers/AdminMessageController.php";
require_once "models/User.php";
require_once "models/Post.php";
require_once "models/Comment.php";

$db = (new Database())->getConnection();
$action = $_GET['action'] ?? 'posts';

function isAuthenticated() {
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
}

function mediaUrl($path) {
    $value = trim((string) $path);
    if($value === '') {
        return '';
    }

    if(preg_match('#^https?://#i', $value) || strpos($value, '/') === 0) {
        return $value;
    }

    $normalized = str_replace('\\', '/', $value);
    if(strpos($normalized, 'tunivoyage_uploads/') === 0) {
        return '/' . ltrim($normalized, '/');
    }
    if(strpos($normalized, 'uploads/') === 0) {
        return '/hedi_web/' . ltrim($normalized, '/');
    }

    return '/hedi_web/' . ltrim($normalized, '/');
}

function sanitizeReturnPath($value, $defaultPath = 'index.php?action=posts') {
    $target = trim((string) $value);
    if($target === '' || preg_match('/[\r\n]/', $target)) {
        return $defaultPath;
    }

    $allowedPrefixes = [
        '/forum/',
        '/messages/',
        '/login/',
        '/hedi_web/index.php',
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
    $role = strtoupper((string) ($_SESSION['role'] ?? ''));
    return $role === 'ROLE_ADMIN';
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
    $next = $_SERVER['REQUEST_URI'] ?? 'index.php?action=posts';
    header("Location: /login/?next=" . urlencode($next));
    exit();
}

function requireAdminRole() {
    requireAuth();

    if(isAdminRole()) {
        return;
    }

    http_response_code(403);
    include "views/layout/header.php";
    echo '<div class="card"><h2>403 - Access denied</h2><p>This section is restricted to ROLE_ADMIN users.</p></div>';
    include "views/layout/footer.php";
    exit();
}

if(isset($_SESSION['user_id']) && !isset($_SESSION['role'])) {
    $userModel = new User($db);
    $user = $userModel->readOne($_SESSION['user_id']);
    if($user) {
        $_SESSION['role'] = $user['role'] ?? 'USER';
        $_SESSION['email'] = $user['email'] ?? null;
    }
}

switch($action) {
    case 'login':
        if(isAuthenticated()) {
            header("Location: /forum/");
            exit();
        }

        $next = $_GET['next'] ?? ($_POST['next'] ?? 'index.php?action=posts');
        $nextNormalized = ltrim((string) $next, '/');
        if(strpos($nextNormalized, 'index.php') === 0) {
            $next = $nextNormalized;
        } elseif(strpos($nextNormalized, 'hedi_web/index.php') === 0) {
            $next = '/' . $nextNormalized;
        } elseif(strpos($nextNormalized, 'forum/') === 0 || $nextNormalized === 'forum') {
            $next = '/forum/';
        } elseif(strpos($nextNormalized, 'messages/') === 0 || $nextNormalized === 'messages') {
            $next = '/messages/';
        } elseif(strpos($nextNormalized, 'login/') === 0 || $nextNormalized === 'login') {
            $next = '/login/';
        } else {
            $next = 'index.php?action=posts';
        }

        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            if($email === '' || $password === '') {
                $_SESSION['error'] = "Email and password are required.";
                header("Location: /login/?next=" . urlencode($next));
                exit();
            }

            $userModel = new User($db);
            if($userModel->login($email, $password)) {
                $_SESSION['user_id'] = $userModel->id_user;
                $_SESSION['username'] = $userModel->username;
                $_SESSION['role'] = $userModel->role ?? 'USER';
                $_SESSION['email'] = $userModel->email ?? null;
                $_SESSION['message'] = "Welcome, " . $userModel->username . ".";
                header("Location: " . $next);
                exit();
            }

            $_SESSION['error'] = "Invalid credentials.";
            header("Location: /login/?next=" . urlencode($next));
            exit();
        }

        include "views/layout/header.php";
        include "views/auth/login.php";
        include "views/layout/footer.php";
        break;

    case 'posts':
        $ctrl = new PostController($db);
        $posts = $ctrl->index();
        $commentModel = new Comment($db);
        $commentsByPost = [];
        foreach($posts as $postItem) {
            $postId = (int) ($postItem['post_id'] ?? 0);
            if($postId <= 0) {
                continue;
            }
            $commentsByPost[$postId] = $commentModel->readByPostId($postId)->fetchAll(PDO::FETCH_ASSOC);
        }
        include "views/layout/header.php";
        include "views/posts/index.php";
        include "views/layout/footer.php";
        break;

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

        include "views/layout/header.php";
        include "views/posts/create.php";
        include "views/layout/footer.php";
        break;

    case 'posts_delete':
        requireAuth();
        $postId = (int) ($_GET['id'] ?? 0);
        if($postId <= 0) {
            $_SESSION['error'] = "Invalid post ID.";
            header("Location: index.php?action=posts");
            exit();
        }

        $ctrl = new PostController($db);
        $post = $ctrl->getById($postId);
        if(!$post) {
            $_SESSION['error'] = "Post not found.";
            header("Location: index.php?action=posts");
            exit();
        }

        if((int) ($_SESSION['user_id'] ?? 0) !== (int) $post['user_id'] && !isAdminRole()) {
            $_SESSION['error'] = "You are not allowed to delete this post.";
            header("Location: index.php?action=posts");
            exit();
        }

        $deleted = $ctrl->delete($postId, true);
        $_SESSION[$deleted ? 'message' : 'error'] = $deleted
            ? "Post deleted successfully."
            : "Failed to delete post.";
        header("Location: index.php?action=posts");
        exit();

    case 'posts_view':
        $postId = (int) ($_GET['id'] ?? 0);
        if($postId <= 0) {
            $_SESSION['error'] = "Invalid post ID.";
            header("Location: index.php?action=posts");
            exit();
        }

        $ctrl = new PostController($db);
        $post = $ctrl->getById($postId);
        if(!$post) {
            $_SESSION['error'] = "Post not found.";
            header("Location: index.php?action=posts");
            exit();
        }

        $commentModel = new Comment($db);
        $stmt = $commentModel->readByPostId($postId);
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        include "views/layout/header.php";
        include "views/posts/view.php";
        include "views/layout/footer.php";
        break;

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
        $userModel = new User($db);
        $users = $userModel->readAll()->fetchAll(PDO::FETCH_ASSOC);
        $hideGlobalNav = true;
        $fullWidthContainer = true;
        include "views/layout/header.php";
        include "views/messages/conversations.php";
        include "views/layout/footer.php";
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
        $userModel = new User($db);
        $other_user = $userModel->readOne($withUserId);
        if(!$other_user) {
            $_SESSION['error'] = "User not found.";
            header("Location: index.php?action=messages");
            exit();
        }

        $messages = $mCtrl->chat($_SESSION['user_id'] ?? 0, $withUserId);
        include "views/layout/header.php";
        include "views/messages/chat.php";
        include "views/layout/footer.php";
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

    case 'users_list':
        requireAuth();
        $userModel = new User($db);
        $users = $userModel->readAll()->fetchAll(PDO::FETCH_ASSOC);
        include "views/layout/header.php";
        include "views/users/list.php";
        include "views/layout/footer.php";
        break;

    case 'admin_dashboard':
        requireAdminRole();
        include "views/layout/header.php";
        include "views/admin/dashboard.php";
        include "views/layout/footer.php";
        break;

    case 'admin_forum_posts':
        requireAdminRole();
        $adminCtrl = new AdminForumController($db);
        $posts = $adminCtrl->listPosts();
        include "views/layout/header.php";
        include "views/admin/forum/list_posts.php";
        include "views/layout/footer.php";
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

        include "views/layout/header.php";
        include "views/admin/forum/edit_post.php";
        include "views/layout/footer.php";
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
        include "views/layout/header.php";
        include "views/admin/forum/list_comments.php";
        include "views/layout/footer.php";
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
        include "views/layout/header.php";
        include "views/admin/messages/list_messages.php";
        include "views/layout/footer.php";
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

    case 'logout':
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['message'] = "You have been logged out.";
        header("Location: /login/");
        exit();

    default:
        header("Location: index.php?action=posts");
        exit();
}
?>
