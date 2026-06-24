<?php
// AccessLog model handles logging of access attempts
class AccessLog {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Log access attempt (granted/denied)
     */
    public function logAttempt($userId, $accessPoint, $status) {
        $stmt = $this->db->prepare(
            "INSERT INTO access_logs (user_id, access_point, status) VALUES (?, ?, ?)"
        );
        return $stmt->execute([$userId, $accessPoint, $status]);
    }

    /**
     * Get logs for a specific user
     */
    public function getUserLogs($userId) {
        $stmt = $this->db->prepare("SELECT * FROM access_logs WHERE user_id = ? ORDER BY timestamp DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all logs (for admin dashboard)
     */
    public function getAllLogs() {
        $stmt = $this->db->query("SELECT * FROM access_logs ORDER BY timestamp DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
