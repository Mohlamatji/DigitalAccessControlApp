<?php
// AccessController handles validation of QR tokens and logging access attempts
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/AccessLog.php';

class AccessController {
    private $userModel;
    public $logModel; // made public so routes can access logs

    public function __construct($db) {
        $this->userModel = new User($db);
        $this->logModel = new AccessLog($db);
    }

    /**
     * Validate access using QR token
     * @param string $qrToken - The QR code token scanned at the access point
     * @param string $accessPoint - The location of the access attempt
     * @return string - Access result message
     */
    public function validateAccess($qrToken, $accessPoint) {
        $user = $this->userModel->findByToken($qrToken);

        if ($user) {
            // Log granted access
            $this->logModel->logAttempt($user['id'], $accessPoint, 'granted');
            return "Access Granted for " . htmlspecialchars($user['name']);
        } else {
            // Log denied access
            $this->logModel->logAttempt(null, $accessPoint, 'denied');
            return "Access Denied";
        }
    }

    /**
     * Get all access logs for admin dashboard
     * @return array
     */
    public function getAllLogs() {
        return $this->logModel->getAllLogs();
    }

    /**
     * Get logs for a specific user
     * @param int $userId
     * @return array
     */
    public function getUserLogs($userId) {
        return $this->logModel->getUserLogs($userId);
    }
}
