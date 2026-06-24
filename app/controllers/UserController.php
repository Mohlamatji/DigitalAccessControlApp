<?php
namespace App\Controllers;

use PDO; 

use App\Models\User;
use App\Models\UserModel;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

use Dompdf\Dompdf;
use Dompdf\Options;

class UserController
{
    protected $userModel;
    private $db;

    /**
     * Constructor
     * Initializes the User model and optionally accepts a PDO connection.
     */
    public function __construct($db = null)
    {
        $this->userModel = new User();
        if ($db !== null) {
            $this->db = $db;
        }
    }

    // 🔹 Helper: Ensure session is started
    public function ensureSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // 🔹 Helper: Require login
    public function requireLogin()
    {
        $this->ensureSession();
        if (empty($_SESSION['user_id'])) {
            header("Location: index.php?route=login");
            exit;
        }
    }

    // 🔹 Helper: Require admin role
    public function requireAdmin()
    {
        $this->requireLogin();
        if (($_SESSION['role'] ?? '') !== 'admin') {
            $error = "Access denied. Admins only.";
            require __DIR__ . '/../views/error.php';
            exit;
        }
    }
    public function users()
    {
    // Fetch all users from the model
    $users = $this->getAllUsers();

    // Pass to view
    include __DIR__ . '/../views/users.php';
    }
    // 🔹 Generate CSRF token
    public function generateCsrfToken()
    {
        $this->ensureSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // 🔹 Validate CSRF token
    public function validateCsrfToken($token)
    {
        $this->ensureSession();
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    // Handle user registration
    public function register()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = "Invalid request. Please try again.";
                require __DIR__ . '/../views/error.php';
                return;
            }

            $name  = htmlspecialchars(trim($_POST['name']), ENT_QUOTES, 'UTF-8');
            $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
            $phone = htmlspecialchars(trim($_POST['phone']), ENT_QUOTES, 'UTF-8');
            $role  = htmlspecialchars($_POST['role'], ENT_QUOTES, 'UTF-8');

            $existingUser = $this->userModel->findByEmail($email);
            if ($existingUser) {
                $error = "Email already registered. Please login instead.";
                require __DIR__ . '/../views/registration.php';
                return;
            }

            // 🔐 File upload security
            $imageFile = null;
            if (!empty($_FILES['image']['tmp_name'])) {
                $allowedTypes = ['image/jpeg', 'image/png'];
                $fileType = mime_content_type($_FILES['image']['tmp_name']);
                $fileSize = $_FILES['image']['size'];

                if (!in_array($fileType, $allowedTypes)) {
                    $error = "Invalid file type. Only JPG and PNG allowed.";
                    require __DIR__ . '/../views/registration.php';
                    return;
                }

                if ($fileSize > 2 * 1024 * 1024) {
                    $error = "File too large. Max 2MB.";
                    require __DIR__ . '/../views/registration.php';
                    return;
                }

                $uploadDir = __DIR__ . '/../../storage/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $filename = uniqid('img_', true) . '.' . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename);

                $imageFile = $filename;
            }

            $data = [
                'name'     => $name,
                'email'    => $email,
                'phone'    => $phone,
                'password' => password_hash($_POST['password'], PASSWORD_DEFAULT),
                'role'     => $role,
                'image'    => $imageFile,
                'qr_token' => uniqid('qr_', true)
            ];

            $userId = $this->userModel->create($data);

            $this->ensureSession();
            session_regenerate_id(true);
            $_SESSION['user_id']   = $userId;
            $_SESSION['role']      = strtolower($data['role']);
            $_SESSION['user_name'] = $data['name'];

            header("Location: index.php?route=dashboard&success=" . urlencode("Registration successful."));
            exit;
        } else {
            require __DIR__ . '/../views/registration.php';
        }
    }

    // Handle login with rate limiting
    public function login()
{
    $this->ensureSession();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$this->validateCsrfToken($_POST['csrf_token'] ?? '')) {
            $error = "Invalid request. Please try again.";
            require __DIR__ . '/../views/error.php';
            return;
        }

        $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'];

        // 🔐 Rate limiting
        if (!isset($_SESSION['failed_attempts'])) {
            $_SESSION['failed_attempts'] = 0;
        }
        if ($_SESSION['failed_attempts'] >= 5) {
            $error = "Too many failed attempts. Please wait before trying again.";
            require __DIR__ . '/../views/login.php';
            return;
        }

        $user = $this->userModel->findByEmail($email);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['role']      = strtolower($user['role']);
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['failed_attempts'] = 0;

            // ✅ Log successful login
            $this->userModel->logAccessAttempt($user['id'], $user['qr_token'], 'granted');

            header("Location: index.php?route=dashboard&success=" . urlencode("Login successful."));
            exit;
        } else {
            $_SESSION['failed_attempts']++;

            // ❌ Log failed login attempt (no valid user ID)
            $this->userModel->logAccessAttempt($user['id'] ?? null, null, 'denied');

            $error = "Invalid email or password.";
            require __DIR__ . '/../views/login.php';
        }
    } else {
        require __DIR__ . '/../views/login.php';
    }
}

   
    // Handle logout
    public function logout()
    {
        $this->ensureSession();
        session_destroy();
        header("Location: index.php");
        exit;
    }

    // Show QR badge
    public function showBadge($id)
    {
        $this->requireLogin();

        $user = $this->userModel->findById($id);
        if (!$user) {
            $error = "User not found.";
            require __DIR__ . '/../views/error.php';
            return;
        }

        $qrPath = __DIR__ . '/../../public/qrcodes/' . basename($user['qr_token']) . '.png';
        if (!file_exists($qrPath)) {
            $result = Builder::create()
                ->writer(new PngWriter())
                ->data($user['qr_token'])
                ->size(200)
                ->margin(10)
                ->build();
            $result->saveToFile($qrPath);
        }

        $user['qr_image'] = 'qrcodes/' . basename($user['qr_token']) . '.png';
        require __DIR__ . '/../views/qr_view.php';
    }

    public function getUserById($id)
    {
        return $this->userModel->findById($id);
    }

    // ✅ Issue NFC token for a user
    public function issueNfcToken($id)
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
                header("Location: index.php?route=logout");
                exit;
            }

            $this->userModel->generateNfcToken($id);

            // ✅ Redirect back with success message
            header("Location: index.php?route=users&success=" . urlencode("NFC token generated successfully!"));
            exit;
        }
    }


        
    // ✅ Validate access by QR or NFC token
    public function validateAccess() {
    $token = trim($_GET['token'] ?? '');
    $method = $_GET['method'] ?? null; // ✅ allow explicit method param
    $user  = $this->userModel->findByToken($token);

    if ($user && isset($user['id'])) {
        // ✅ fallback detection if method not passed
        if (!$method) {
            $method = (strpos($token, 'qr_') === 0) ? 'QR' : 'NFC';
        }

        // ✅ QR expiry check
        if ($method === 'QR' && isset($user['valid_until']) && strtotime($user['valid_until']) < time()) {
            $this->userModel->logAccessAttempt($user['id'], $token, 'expired', $method);
            header("Location: index.php?route=qr_view&id=" . $user['id'] . "&msg=access_expired&method=qr");
            exit;
        }

        if ($method === 'QR') {
            $this->userModel->markTokenUsed($user['id']);
        }

        $this->userModel->logAccessAttempt($user['id'], $token, 'granted', $method);

        // ✅ Redirect back through router WITH id
        // In validateAccess()
        if ($method === 'QR') {
            header("Location: index.php?route=badge&msg=access_granted&method=qr");
        } else {
            header("Location: index.php?route=nfc_scan&id=" . $user['id'] . "&msg=access_granted&method=nfc");
        }

        exit;
    } else {
        $this->userModel->logAccessAttempt(null, $token, 'denied', 'Unknown');
        // Default to NFC scan page for denied tokens
        header("Location: index.php?route=nfc_scan&msg=access_denied&method=nfc");
        exit;
    }
}




    // Show user management (admin only)
    public function showUsers()
    {
        $this->requireAdmin();

        $users = $this->userModel->getAllUsers();
        require __DIR__ . '/../views/users.php';
    }

    // Edit user details (admin only) with secure file handling
    public function editUser($id)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // ✅ Only admins can edit
    $currentUser = $this->userModel->findById($_SESSION['user_id'] ?? null);
    if (empty($currentUser['role']) || $currentUser['role'] !== 'admin') {
        $error = "Access denied. Only admins can edit users.";
        require __DIR__ . '/../views/error.php';
        return;
    }

    // Fetch user to edit
    $user = $this->userModel->findById($id);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // ✅ CSRF validation
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            header("Location: index.php?route=logout");
            exit;
        }

        // ✅ Sanitize inputs
        $name  = trim($_POST['name']);
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        $phone = trim($_POST['phone']);
        $role  = $_POST['role'];

        // ✅ Secure file upload
        $imageName = $user['image']; // keep old image by default
        if (!empty($_FILES['image']['name'])) {
            $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
            $fileType = mime_content_type($_FILES['image']['tmp_name']);

            if (isset($allowedTypes[$fileType])) {
                // Randomized filename
                $newName = bin2hex(random_bytes(8)) . '.' . $allowedTypes[$fileType];
                $uploadDir = __DIR__ . '/../storage/uploads/';
                $targetPath = $uploadDir . $newName;

                // ✅ Size limit (2MB)
                if ($_FILES['image']['size'] <= 2 * 1024 * 1024) {
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                        $imageName = $newName;
                    }
                }
            }
        }

        // ✅ Update user in DB
        $this->userModel->updateUser($id, $name, $email, $phone, $role, $imageName);

        // Redirect back with success
        header("Location: index.php?route=users&success=" . urlencode("User updated successfully."));
        exit;
    }

    // Show edit form
    require __DIR__ . '/../views/edit_user.php';
}



    // Delete user (admin only) with CSRF protection
    public function deleteUser($id)
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = "Invalid request. Please try again.";
                require __DIR__ . '/../views/error.php';
                return;
            }

            $this->userModel->deleteUser($id);
            header("Location: index.php?route=users&success=" . urlencode("User deleted successfully."));
            exit;
        } else {
            // If accessed via GET, show confirmation page
            $user = $this->userModel->findById($id);
            require __DIR__ . '/../views/confirm_delete.php';
        }
    }

        public function showLogs() {
        $pdo = $this->db; // ✅ use the PDO connection passed into controller

        // --- Gather filters from GET ---
        $search     = $_GET['search']     ?? '';
        $role       = $_GET['role']       ?? '';
        $status     = $_GET['status']     ?? '';
        $dateFrom   = $_GET['date_from']  ?? '';
        $dateTo     = $_GET['date_to']    ?? '';
        $sort       = $_GET['sort']       ?? 'entry_time';
        $page       = max(1, (int)($_GET['page'] ?? 1));
        $limit      = 10;
        $offset     = ($page - 1) * $limit;

        // --- Build base query ---
        $sql = "SELECT l.id, u.name, u.role, l.method, l.status, l.entry_time
            FROM access_logs l
            LEFT JOIN users u ON l.user_id = u.id
            WHERE 1=1";



        $params = [];

        // --- Apply filters ---
        if (!empty($search)) {
            $sql .= " AND (u.name LIKE :search OR u.email LIKE :search OR l.qr_token LIKE :search)";
            $params[':search'] = "%$search%";
        }
        if (!empty($role)) {
            $sql .= " AND u.role = :role";
            $params[':role'] = $role;
        }
        if (!empty($status)) {
            $sql .= " AND l.status = :status";
            $params[':status'] = $status;
        }
        if (!empty($dateFrom)) {
            $sql .= " AND DATE(l.entry_time) >= :dateFrom";
            $params[':dateFrom'] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $sql .= " AND DATE(l.entry_time) <= :dateTo";
            $params[':dateTo'] = $dateTo;
        }

        // --- Sorting ---
        $allowedSort = ['id','user','role','status','entry_time'];
        if (!in_array($sort, $allowedSort)) {
            $sort = 'entry_time'; // ✅ fallback to entry_time, not timestamp
        }
        $sql .= " ORDER BY $sort DESC";


        // --- Pagination ---
        $sql .= " LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);

        // Bind params safely
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // --- Pass to view ---
        $currentPage = $page;
        include __DIR__ . '/../views/logs.php';
    }


    public function exportLogs() {
        $pdo = $this->db;
        $type = $_GET['type'] ?? 'csv';

        // --- Build base query (same filters as showLogs) ---
        $sql = "SELECT l.id, u.name, u.role, l.method, l.status, l.entry_time
            FROM access_logs l
            LEFT JOIN users u ON l.user_id = u.id
            WHERE 1=1";

        $params = [];

        if (!empty($_GET['search'])) {
            $sql .= " AND (u.name LIKE :search OR u.email LIKE :search)";
            $params[':search'] = "%{$_GET['search']}%";
        }
        if (!empty($_GET['role'])) {
            $sql .= " AND u.role = :role";
            $params[':role'] = $_GET['role'];
        }
        if (!empty($_GET['status'])) {
            $sql .= " AND l.status = :status";
            $params[':status'] = $_GET['status'];
        }
        if (!empty($_GET['date_from'])) {
            $sql .= " AND DATE(l.entry_time) >= :dateFrom";
            $params[':dateFrom'] = $_GET['date_from'];
        }
        if (!empty($_GET['date_to'])) {
            $sql .= " AND DATE(l.entry_time) <= :dateTo";
            $params[':dateTo'] = $_GET['date_to'];
        }

        $sql .= " ORDER BY l.entry_time DESC";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // --- Export based on type ---
        if ($type === 'csv') {
            $this->exportCSV($logs);
        } elseif ($type === 'pdf') {
            $this->exportPDF($logs);
        } else {
            echo "Invalid export type.";
        }
    }

        private function exportCSV($logs) {
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment;filename="access_logs.csv"');

            $output = fopen('php://output', 'w');
            // ✅ Add Method column to header
            fputcsv($output, ['ID', 'User', 'Role', 'Status', 'Entry Time', 'Method']);

            foreach ($logs as $log) {
                fputcsv($output, [
                    $log['id'],
                    $log['name'] ?? 'Unknown',
                    $log['role'] ?? 'N/A',
                    $log['status'],
                    $log['entry_time'],
                    $log['method'] ?? ''
                ]);
            }
            fclose($output);
            exit;
        }


        private function exportPDF($logs) {
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $pdf = new Dompdf($options);

    $html = "
    <html>
    <head>
      <style>
        body { font-family: DejaVu Sans, sans-serif; }
        h2 { text-align: center; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #333; padding: 8px; text-align: center; }
        th { background-color: #f2f2f2; }
        footer { position: fixed; bottom: 0; text-align: center; font-size: 12px; }
      </style>
    </head>
    <body>
      <h2>Digital Access Control - Access Logs</h2>
      <table>
        <tr><th>ID</th><th>User</th><th>Role</th><th>Status</th><th>Entry Time</th><th>Method</th></tr>";
    foreach ($logs as $log) {
        $html .= "<tr>
                    <td>{$log['id']}</td>
                    <td>".htmlspecialchars($log['name'] ?? 'Unknown')."</td>
                    <td>".htmlspecialchars($log['role'] ?? 'N/A')."</td>
                    <td>{$log['status']}</td>
                    <td>{$log['entry_time']}</td>
                    <td>".htmlspecialchars($log['method'] ?? '')."</td>
                  </tr>";
    }
    $html .= "</table>
      <footer>Generated on ".date('Y-m-d H:i:s')."</footer>
    </body></html>";

    $pdf->loadHtml($html);
    $pdf->setPaper('A4', 'landscape');
    $pdf->render();
    $pdf->stream("access_logs.pdf", ["Attachment" => true]);
    exit;
}



        
        public function getStats() {
            $stats = [];
            $stats['totalUsers']    = $this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
            $stats['adminCount']    = $this->db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
            $stats['contractCount'] = $this->db->query("SELECT COUNT(*) FROM users WHERE role='contracted'")->fetchColumn();
            $stats['visitorCount']  = $this->db->query("SELECT COUNT(*) FROM users WHERE role='visitor'")->fetchColumn();
            return $stats;
        }
}

