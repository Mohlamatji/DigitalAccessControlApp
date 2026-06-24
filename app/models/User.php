<?php
namespace App\Models;

use PDO;

class User
{
    protected $db;

    public function __construct()
    {
        // ✅ Connect to database (adjust credentials to your setup)
        $this->db = new PDO("mysql:host=localhost;dbname=digital_access_db", "root", "");
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // ✅ Create a new user
    public function create($data)
{
    // ✅ Sanitize inputs
    $name     = htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8');
    $email    = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
    $phone    = htmlspecialchars(trim($data['phone']), ENT_QUOTES, 'UTF-8');
    $role     = htmlspecialchars(trim($data['role']), ENT_QUOTES, 'UTF-8');
    $password = password_hash($data['password'], PASSWORD_DEFAULT); // secure hashing
    $image    = !empty($data['image']) ? $data['image'] : 'default.png'; // fallback avatar
    $qrToken  = htmlspecialchars(trim($data['qr_token']), ENT_QUOTES, 'UTF-8');

    $stmt = $this->db->prepare("
        INSERT INTO users (name, email, phone, password, role, image, qr_token)
        VALUES (:name, :email, :phone, :password, :role, :image, :qr_token)
    ");

    $stmt->execute([
        ':name'     => $name,
        ':email'    => $email,
        ':phone'    => $phone,
        ':password' => $password,
        ':role'     => $role,
        ':image'    => $image,
        ':qr_token' => $qrToken
    ]);

    return $this->db->lastInsertId();
}



    // ✅ Find user by email
    public function findByEmail($email)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findById($id) {
    // ✅ Ensure ID is always an integer
    $id = (int)$id;

    $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // ✅ Return null if no user found
    return $user ?: null;
}


    // ✅ Find user by either QR or NFC token
    // In app/models/User.php
        public function findByToken($token)
        {
            $stmt = $this->db->prepare("
                SELECT * FROM users 
                WHERE qr_token = :token OR nfc_token = :token 
                LIMIT 1
            ");
            $stmt->execute([':token' => $token]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }

        public function markTokenUsed($userId) {
        $userId = (int)$userId;

        $stmt = $this->db->prepare("
            UPDATE users 
            SET qr_token = NULL, valid_until = NULL
            WHERE id = :id
        ");
        return $stmt->execute([':id' => $userId]);
        }



        // ✅ Log access attempt into access_logs table
      // In app/models/User.php
        public function logAccessAttempt($userId, $token, $status, $method = 'QR')
        {
            // ✅ Use $this->db (the PDO connection injected in the constructor)
            $stmt = $this->db->prepare("
                INSERT INTO access_logs (user_id, qr_token, status, entry_time, method)
                VALUES (:user_id, :qr_token, :status, NOW(), :method)
            ");

            $stmt->execute([
                ':user_id' => $userId,
                ':qr_token' => $token,
                ':status'   => $status,
                ':method'   => $method
            ]);
        }




        // ✅ Get access logs with optional filters
    public function getAccessLogs($filters = [], $limit = 20, $offset = 0)
     {
        $sql = "
            SELECT access_logs.id,
                   access_logs.user_id,
                   access_logs.qr_token,
                   access_logs.status,
                   access_logs.entry_time AS timestamp,
                   users.name,
                   users.role
            FROM access_logs
            LEFT JOIN users ON access_logs.user_id = users.id
            WHERE 1=1
        ";

        $params = [];

        if (!empty($filters['user'])) {
            $sql .= " AND users.name LIKE :user";
            $params[':user'] = "%" . $filters['user'] . "%";
        }
        if (!empty($filters['role'])) {
            $sql .= " AND users.role = :role";
            $params[':role'] = $filters['role'];
        }
        if (!empty($filters['status'])) {
            $sql .= " AND access_logs.status = :status";
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['date'])) {
            $sql .= " AND DATE(access_logs.entry_time) = :date";
            $params[':date'] = $filters['date'];
        }

        $sql .= " ORDER BY access_logs.entry_time DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }



    // ✅ Get all users (include NFC token)
    public function getAllUsers()
    {
        $stmt = $this->db->query("
            SELECT id, name, email, phone, role, image, qr_token, nfc_token 
            FROM users 
            ORDER BY id DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // ✅ Generate QR token with role-based expiry
    public function generateQrToken($userId, $role) {
        $token = uniqid('qr_', true);

        if ($role === 'permanent' || $role === 'contracted') {
            $expiry = date('Y-m-d H:i:s', strtotime('+1 day'));
        } else {
            $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        }

        $stmt = $this->db->prepare("
            UPDATE users 
            SET qr_token = ?, valid_until = ?, used = 0 
            WHERE id = ?
        ");
        $stmt->execute([$token, $expiry, $userId]);

        return $token;
    }



    // ✅ Delete user by ID
    public function deleteUser($id)
    {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    // ✅ Generate NFC token
    public function generateNfcToken($userId) {
    $token = 'nfc_' . bin2hex(random_bytes(8)); // cleaner, no dots
    $stmt = $this->db->prepare("
        UPDATE users 
        SET nfc_token = :token 
        WHERE id = :id
    ");
    $stmt->execute([
        ':token' => $token,
        ':id'    => (int)$userId
    ]);
    return $token;
    }

    public function updateUser($id, $name, $email, $phone, $role, $imageName)
    {
           $stmt = $this->db->prepare ("
            UPDATE users 
            SET name = :name, email = :email, phone = :phone, role = :role, image = :image 
            WHERE id = :id
        ");
        $stmt->execute([
            ':id'    => $id,
            ':name'  => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':role'  => $role,
            ':image' => $imageName
        ]);
    }


    // ✅ Find user by NFC token
    public function findByNfcToken($token)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE nfc_token = :token LIMIT 1");
        $stmt->execute([':token' => $token]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

}
