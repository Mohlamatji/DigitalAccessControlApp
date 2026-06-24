<?php
// Start session for role checks and feedback
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = "";

// Handle form submission (server-side validation + DB insert)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include 'config.php'; // <-- Your DB connection file

    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = $_POST['password'];
    $role     = $_POST['role'];

    // Basic server-side validation
    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $message = "⚠️ All required fields must be filled.";
    } else {
        try {
            // Hash password securely
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Generate unique QR token
            $qr   = uniqid("qr_", true);

            // Insert into DB
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role, qr_token) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $phone, $hash, $role, $qr]);

            $message = "✅ User registered successfully!";
        } catch (PDOException $e) {
            // Handle duplicate email error
            if ($e->getCode() == 23000) {
                $message = "❌ Email already exists.";
            } else {
                $message = "❌ Registration failed: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register User</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <script>
    // Client-side validation for instant feedback
    function validateRegisterForm(event) {
      const name = document.querySelector('input[name="name"]').value.trim();
      const email = document.querySelector('input[name="email"]').value.trim();
      const password = document.querySelector('input[name="password"]').value.trim();
      const role = document.querySelector('select[name="role"]').value;
      let errors = [];

      // Name must be at least 3 chars
      if (name.length < 3) {
        errors.push("Name must be at least 3 characters long.");
      }

      // Email must look valid
      if (!email.includes("@") || !email.includes(".")) {
        errors.push("Please enter a valid email address.");
      }

      // Password must be at least 6 chars
      if (password.length < 6) {
        errors.push("Password must be at least 6 characters long.");
      }

      // Role must be one of the allowed options
      if (!["permanent", "contracted", "visitor"].includes(role)) {
        errors.push("Invalid role selected.");
      }

      // Show errors if any
      if (errors.length > 0) {
        event.preventDefault();
        const alertBox = document.getElementById("registerErrors");
        alertBox.innerHTML = errors.join("<br>");
        alertBox.classList.remove("d-none");
      }
    }
  </script>
</head>
<body class="bg-light">

<div class="container mt-5">
  <h2>Register New User</h2>

  <!-- Server-side feedback -->
  <?php if (!empty($message)): ?>
    <div class="alert <?= strpos($message, '✅') !== false ? 'alert-success' : 'alert-danger' ?>">
      <?= htmlspecialchars($message) ?>
    </div>
  <?php endif; ?>

  <!-- Client-side feedback -->
  <div id="registerErrors" class="alert alert-danger d-none"></div>

  <!-- Registration form -->
<form method="POST" action="index.php?route=register" enctype="multipart/form-data" onsubmit="validateRegisterForm(event)">
  <!-- CSRF token -->
  <div class="mb-3 d-none">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($controller->generateCsrfToken()); ?>">
  </div>

  <div class="mb-3">
    <label>Name</label>
    <input type="text" name="name" class="form-control" required>
  </div>
  <div class="mb-3">
    <label>Email</label>
    <input type="email" name="email" class="form-control" required>
  </div>
  <div class="mb-3">
    <label>Phone</label>
    <input type="text" name="phone" class="form-control">
  </div>
  <div class="mb-3">
    <label>Password</label>
    <input type="password" name="password" class="form-control" required>
  </div>
  <div class="mb-3">
    <label>Role</label>
    <select name="role" class="form-select" required>
      <option value="permanent">Permanent</option>
      <option value="contracted">Contracted</option>
      <option value="visitor">Visitor</option>
    </select>
  </div>
  <div class="mb-3">
    <label>Profile Image</label>
    <input type="file" name="image" class="form-control">
  </div>
  <button type="submit" class="btn btn-success">Register</button>
</form>

</div>

</body>
</html>
