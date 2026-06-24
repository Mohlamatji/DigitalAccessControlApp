<?php
use App\Models\User;

// Autoload dependencies and database connection
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/config/database.php';

// Always return JSON responses
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get QR token from POST request
    $token = $_POST['qr_token'] ?? null;

    // If no token provided, return error immediately
    if (!$token) {
        echo json_encode(['status' => 'error', 'message' => 'No token provided']);
        exit;
    }

    $userModel = new User();
    $user = $userModel->findByToken($token);

    if ($user) {
        // ✅ Step 1: Check expiry (valid_until column)
        // If valid_until is set and current time is past it → expired
        if (!empty($user['valid_until']) && strtotime($user['valid_until']) < time()) {
            $userModel->logAccessAttempt($user['id'], $token, 'granted', 'QR');
            echo json_encode(['status' => 'error', 'message' => 'QR token expired']);
            exit;
        }

        // ✅ Step 2: Check single-use flag (used column)
        // If used = 1 → token already consumed
        if ($user['used'] == 1) {
            $userModel->logAccessAttempt($user['id'], $token, 'already_used');
            echo json_encode(['status' => 'error', 'message' => 'QR token already used']);
            exit;
        }

        // ✅ Step 3: Mark token as used if not permanent staff
        // Permanent staff can reuse their QR until expiry; others are single-use
        if ($user['role'] !== 'permanent') {
            $userModel->markTokenUsed($user['id']);
        }

        // ✅ Step 4: Log success and return granted response
        $userModel->logAccessAttempt($user['id'], $token, 'granted');

        echo json_encode([
            'status' => 'success',
            'message' => 'Access Granted',
            'user' => [
                'name' => $user['name'],
                'role' => $user['role']
            ]
        ]);
    } else {
        // ❌ If token not found, log denied attempt
        $userModel->logAccessAttempt(null, $token, 'denied');

        echo json_encode(['status' => 'error', 'message' => 'Access Denied']);
    }
}
