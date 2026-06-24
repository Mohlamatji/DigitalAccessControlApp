<?php
// Include required files
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../app/controllers/UserController.php';
require_once __DIR__ . '/../app/controllers/AccessController.php';

// Initialize DB and controllers
$db = Database::getConnection();
$userController = new UserController($db);
$accessController = new AccessController($db);

// Get route from URL, default to login
$route = $_GET['route'] ?? 'login';

switch ($route) {
    case 'login':
        // Handle login form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = $_POST['email'];
            $phone = $_POST['phone'];
            $user = $userController->login($email); // Extend later to check phone too
            if ($user) {
                include __DIR__ . '/../app/views/qr_view.php';
            } else {
                echo "Login failed.";
            }
        } else {
            // Show login form
            include __DIR__ . '/../app/views/login.php';
        }
        break;

    case 'register':
        // Handle registration form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = $_POST['name'];
            $email = $_POST['email'];
            $phone = $_POST['phone'];
            $role = $_POST['role'];
            echo $userController->register($name, $email, $role); // Extend later to store phone
        } else {
            // Show registration form
            include __DIR__ . '/../app/views/register.php';
        }
        break;

    case 'dashboard':
        // Show admin dashboard
        include __DIR__ . '/../app/views/dashboard.php';
        break;

    case 'logs':
        // Display access logs
        $logs = $accessController->logModel->getAllLogs();
        echo "<pre>" . print_r($logs, true) . "</pre>";
        break;

    default:
        // Default route → login
        include __DIR__ . '/../app/views/login.php';
        break;
}
