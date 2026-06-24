<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userName = !empty($_SESSION['user_name']) ? $_SESSION['user_name'] : "User";
$userRole = !empty($_SESSION['role']) ? ucfirst($_SESSION['role']) : "Guest";
$currentRoute = $_GET['route'] ?? 'dashboard';

// Stats passed from controller
$totalUsers    = $stats['totalUsers'] ?? 0;
$adminCount    = $stats['adminCount'] ?? 0;
$visitorCount  = $stats['visitorCount'] ?? 0;
$contractCount = $stats['contractCount'] ?? 0;

// Role-based theming
$roleColors = [
    'Admin'      => 'linear-gradient(135deg, #198754, #20c997)',   // Green
    'Contracted' => 'linear-gradient(135deg, #fd7e14, #ffc107)',   // Orange/Yellow
    'Visitor'    => 'linear-gradient(135deg, #0d6efd, #6610f2)',   // Blue/Purple
    'Permanent'  => 'linear-gradient(135deg, #6f42c1, #d63384)',   // Purple/Pink
    'Guest'      => 'linear-gradient(135deg, #6c757d, #adb5bd)'    // Grey
];
$bannerGradient = $roleColors[$userRole] ?? $roleColors['Guest'];

// Role-colored stat cards
$statColors = [
    'TotalUsers' => ['class' => 'text-primary', 'icon' => 'fa-users'],
    'Admins'     => ['class' => 'text-success', 'icon' => 'fa-user-shield'],
    'Contracted' => ['class' => 'text-warning', 'icon' => 'fa-id-card'],
    'Visitors'   => ['class' => 'text-info', 'icon' => 'fa-user-friends']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard</title>
  <link href="/public/assets/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <script src="/public/assets/bootstrap.bundle.min.js"></script>
  <style>
    .hero-banner {
      background: <?= $bannerGradient ?>;
      color: #fff;
      padding: 50px 30px;
      border-radius: 12px;
      margin-bottom: 40px;
      text-align: center;
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    }
    .hero-banner h1 { font-weight: 700; }
    .role-badge {
      display: inline-block;
      padding: 5px 12px;
      border-radius: 20px;
      background: rgba(255,255,255,0.2);
      font-size: 0.9rem;
      margin-top: 10px;
    }
    .stat-card {
      transition: transform 0.3s, box-shadow 0.3s;
      border: none;
      border-radius: 12px;
    }
    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }
    .stat-icon {
      font-size: 2rem;
      margin-bottom: 10px;
    }
    .action-card {
      transition: transform 0.3s, box-shadow 0.3s;
      border: none;
      border-radius: 12px;
      overflow: hidden;
      min-height: 220px;
    }
    .action-card:hover {
      transform: scale(1.03);
      box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    }
    .action-card i {
      font-size: 3rem;
      margin-bottom: 15px;
      transition: transform 0.3s;
    }
    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.15); }
      100% { transform: scale(1); }
    }
    .action-card i:hover {
      animation: pulse 0.6s ease-in-out;
    }
    footer {
      margin-top: 40px;
      padding: 15px;
      background: #212529;
      color: #fff;
      text-align: center;
    }
    footer a { color: #0d6efd; margin: 0 10px; text-decoration: none; }
    footer a:hover { text-decoration: underline; }
  </style>
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="index.php?route=dashboard">
      <i class="fas fa-shield-alt"></i> Digital Access Control
    </a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><span class="nav-link">Role: <?= htmlspecialchars($userRole) ?></span></li>
        <li class="nav-item"><a class="nav-link <?= $currentRoute === 'dashboard' ? 'active' : '' ?>" href="index.php?route=dashboard">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentRoute === 'logout' ? 'active' : '' ?>" href="index.php?route=logout">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container mt-4">

  <!-- Hero banner -->
  <div class="hero-banner">
    <h1>Welcome, <?= htmlspecialchars($userName) ?> 👋</h1>
    <p class="lead">You are logged in as <strong><?= htmlspecialchars($userRole) ?></strong></p>
    <span class="role-badge"><?= htmlspecialchars($userRole) ?></span>
  </div>

  <?php if (isset($_GET['msg'])): ?>
  <?php if ($_GET['msg'] === 'access_granted'): ?>
    <div class="alert alert-success">Access granted via <?= htmlspecialchars($_GET['method']); ?>!</div>
  <?php elseif ($_GET['msg'] === 'access_denied'): ?>
    <div class="alert alert-danger">Access denied. Invalid token.</div>
  <?php elseif ($_GET['msg'] === 'access_expired'): ?>
    <div class="alert alert-warning">QR token expired. Please regenerate.</div>
  <?php endif; ?>
  <?php endif; ?>


  <!-- Access method choice -->
  <div class="mt-4">
  <!-- Access method choice (Users only, not Admins) -->
  <?php if (!empty($_SESSION['role']) && $_SESSION['role'] !== 'admin'): ?>
    <div class="mt-4">
      <h5>Choose Access Method</h5>

      <!-- Scan QR goes to badge view -->
      <form method="GET" action="index.php" style="display:inline;">
        <input type="hidden" name="route" value="badge">
        <input type="hidden" name="id" value="<?= htmlspecialchars($_SESSION['user_id']); ?>">
        <button type="submit" class="btn btn-primary me-2">
          <i class="fas fa-qrcode"></i> Scan QR
        </button>
      </form>

      <!-- Tap Device goes to NFC scan page -->
      <form method="GET" action="index.php" style="display:inline;">
        <input type="hidden" name="route" value="nfc_scan">
        <input type="hidden" name="id" value="<?= htmlspecialchars($_SESSION['user_id']); ?>">
        <button type="submit" class="btn btn-success">
          <i class="fas fa-microchip"></i> Tap Device
        </button>
      </form>
    </div>
  <?php endif; ?>


  <!-- Stats row (Admin only) -->
  <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
  <div class="row mb-4">
    <div class="col-sm-6 col-md-3">
      <div class="card stat-card text-center shadow">
        <div class="card-body">
          <i class="fas <?= $statColors['TotalUsers']['icon'] ?> <?= $statColors['TotalUsers']['class'] ?> stat-icon"></i>
          <h6>Total Users</h6>
          <p class="fs-3 <?= $statColors['TotalUsers']['class'] ?>"><?= $totalUsers; ?></p>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-md-3">
      <div class="card stat-card text-center shadow">
        <div class="card-body">
          <i class="fas <?= $statColors['Admins']['icon'] ?> <?= $statColors['Admins']['class'] ?> stat-icon"></i>
          <h6>Admins</h6>
          <p class="fs-3 <?= $statColors['Admins']['class'] ?>"><?= $adminCount; ?></p>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-md-3">
      <div class="card stat-card text-center shadow">
        <div class="card-body">
          <i class="fas <?= $statColors['Contracted']['icon'] ?> <?= $statColors['Contracted']['class'] ?> stat-icon"></i>
          <h6>Contracted</h6>
          <p class="fs-3 <?= $statColors['Contracted']['class'] ?>"><?= $contractCount; ?></p>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-md-3">
      <div class="card stat-card text-center shadow">
        <div class="card-body">
          <i class="fas <?= $statColors['Visitors']['icon'] ?> <?= $statColors['Visitors']['class'] ?> stat-icon"></i>
          <h6>Visitors</h6>
          <p class="fs-3 <?= $statColors['Visitors']['class'] ?>"><?= $visitorCount; ?></p>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Access Credentials (Users only, not Admins) -->
<?php if (!empty($_SESSION['role']) && $_SESSION['role'] !== 'admin'): ?>
  <div class="row g-4">
    <div class="col-sm-6 col-md-4">
      <div class="card action-card shadow text-center border-primary">
        <div class="card-body">
          <i class="fas fa-id-badge text-primary"></i>
          <h5 class="card-title">Access Credentials</h5>

          <!-- QR status -->
          <?php if (!empty($user['qr_token'])): ?>
            <p><i class="fas fa-qrcode text-success"></i> QR Code: Active</p>
          <?php else: ?>
            <p><i class="fas fa-qrcode text-muted"></i> QR Code: Not Issued</p>
          <?php endif; ?>

          <!-- NFC status -->
          <?php if (!empty($user['nfc_token'])): ?>
            <p><i class="fas fa-microchip text-success"></i> NFC Token: Active</p>
          <?php else: ?>
            <p><i class="fas fa-microchip text-muted"></i> NFC Token: Not Issued</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>




    <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
      <div class="col-sm-6 col-md-4">
        <div class="card action-card shadow text-center border-success">
          <div class="card-body">
            <i class="fas fa-user-plus text-success"></i>
            <h5 class="card-title">Add New User</h5>
            <a href="index.php?route=register" 
               class="btn btn-success w-100" 
               data-bs-toggle="tooltip" 
               title="Register a new user into the system">
               Create User
            </a>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-md-4">
        <div class="card action-card shadow text-center border-warning">
          <div class="card-body">
            <i class="fas fa-users-cog text-warning"></i>
            <h5 class="card-title">User Directory</h5>
            <a href="index.php?route=users" 
               class="btn btn-warning w-100" 
               data-bs-toggle="tooltip" 
               title="Browse and manage all registered users">
               Open Directory
            </a>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-md-4">
        <div class="card action-card shadow text-center border-info">
          <div class="card-body">
            <i class="fas fa-clipboard-list text-info"></i>
            <h5 class="card-title">System Logs</h5>
            <a href="index.php?route=logs" 
               class="btn btn-info w-100" 
               data-bs-toggle="tooltip" 
               title="View system access logs and activity records">
               View Logs
            </a>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>


<footer>
  <div class="container">
    <p class="mb-1">&copy; <?= date("Y") ?> Digital Access Control System</p>
    <div>
      <a href="#"><i class="fas fa-headset"></i> Support</a> | 
      <a href="#"><i class="fas fa-info-circle"></i> About</a> | 
      <a href="#"><i class="fas fa-envelope"></i> Contact</a>
    </div>
  </div>
</footer>

<!-- Tooltip initialization -->
<script>
  document.addEventListener("DOMContentLoaded", function () {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function (tooltipTriggerEl) {
      new bootstrap.Tooltip(tooltipTriggerEl);
    });
  });
</script>

<!-- Toast container -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100">
  <?php if (!empty($_SESSION['toast_message'])): ?>
    <div id="liveToast" class="toast align-items-center text-bg-success border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="d-flex">
        <div class="toast-body">
          <!-- Display the message from session -->
          <?= htmlspecialchars($_SESSION['toast_message']); ?>
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>
    <?php unset($_SESSION['toast_message']); // clear after showing ?>
  <?php endif; ?>
</div>

<!-- Tooltip & Toast initialization -->
<script>
  document.addEventListener("DOMContentLoaded", function () {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function (tooltipTriggerEl) {
      new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize toast if present
    const toastEl = document.getElementById('liveToast');
    if (toastEl) {
      const toast = new bootstrap.Toast(toastEl);
      toast.show();
    }
  });
</script>


</body>
</html>
