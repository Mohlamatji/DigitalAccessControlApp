<?php
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../config/db.php'; // ✅ centralized DB connection

require_once '../app/controllers/UserController.php';
require_once '../app/models/User.php';

// ---------------- Secure session settings ----------------
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

session_start();

// Session timeout: 30 minutes
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 1800)) {
    session_unset();
    session_destroy();
    header("Location: index.php?route=login&msg=session_expired");
    exit;
}
$_SESSION['LAST_ACTIVITY'] = time();

use App\Controllers\UserController;

// ---------------- Controller instance ----------------
$db = Database::getConnection();
$controller = new UserController($db);

// ---------------- Routing ----------------
$route = $_GET['route'] ?? 'home';

switch ($route) {
    case 'validateAccess':
        // ✅ Bypass session guard for token validation
        $controller->validateAccess();
        exit;

    case 'register':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->register();
        } else {
            require __DIR__ . '/../app/views/registration.php';
        }
        break;

    case 'login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->login();
        } else {
            require __DIR__ . '/../app/views/login.php';
        }
        break;

    case 'logout':
        session_unset();
        session_destroy();
        header("Location: index.php?route=login&msg=logged_out");
        exit;
        break;

    case 'dashboard':
        if (isset($_SESSION['user_id'])) {
            $stats = $controller->getStats();
            include __DIR__ . '/../app/views/dashboard.php';
        } else {
            header("Location: index.php?route=login");
            exit;
        }
        break;

    case 'logs':
        $controller->showLogs();
        break;

    case 'exportLogs':
        $controller->exportLogs();
        break;

    case 'users':
        $controller->showUsers();
        break;

    case 'edit_user':
        if (!isset($_GET['id'])) {
         $error = "Missing user ID for edit.";
         require __DIR__ . '/../app/views/error.php';
         } else {
             if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
                header("Location: index.php?route=logout");
                exit;
            }
            $controller->editUser($_GET['id'], $_POST);
        } else {
            $controller->editUser($_GET['id']);
        }
    }
    break;


    case 'deleteUser':
        if (!isset($_GET['id'])) {
            $error = "Missing user ID for deletion.";
            require __DIR__ . '/../app/views/error.php';
        } else {
            $controller->deleteUser($_GET['id']);
        }
        break;

    case 'badge':
        $controller->requireLogin();
        if (!isset($_SESSION['user_id'])) {
            $error = "No user ID found in session.";
            require __DIR__ . '/../app/views/error.php';
        } else {
            $controller->showBadge($_SESSION['user_id']);
        }
        break;

    case 'nfc_scan':
        $userId = $_GET['id'] ?? null;
        if ($userId) {
            $user = $controller->getUserById($userId);
            include __DIR__ . '/../app/views/nfc_scan.php';
        } else {
            header("Location: index.php?route=users&msg=invalid_user");
            exit;
        }
        break;

        case 'issueNfcToken':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
                header("Location: index.php?route=logout");
                exit;
            }
            $controller->issueNfcToken($_GET['id']);
        }
        break;

    default:
        echo "<!DOCTYPE html>
        <html lang='en'>
        <head>
          <meta charset='UTF-8'>
          <title>Digital Access Control</title>
          <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css' rel='stylesheet'>
        </head>
        <body class='bg-light'>
          <div class='container mt-5 text-center'>
            <h2>Welcome to Digital Access Control</h2>
            <p class='lead'>Manage employee badges with QR codes</p>
            <a href='?route=register' class='btn btn-success m-2'>Register</a>
            <a href='?route=login' class='btn btn-secondary m-2'>Login</a>
          </div>
        </body>
        </html>";
}
