<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if no user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?route=login");
    exit;
}

use App\Models\User;

// Load dependencies
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/config/db.php'; // ✅ use your db.php

// Instantiate User model
$userModel = new User();

// Fetch current user
$currentUser = $userModel->findById($_SESSION['user_id']);

// Only allow admins to view logs
if (empty($currentUser['role']) || strtolower($currentUser['role']) !== 'admin') {
    echo "<p class='text-danger'>Access denied. Logs are only available to admins.</p>";
    exit;
}

// Pagination setup
$page   = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit  = 20;
$offset = ($page - 1) * $limit;

// Fetch logs with filters + pagination
$filters = [
    'user'   => $_GET['user']   ?? null,
    'role'   => $_GET['role']   ?? null,
    'status' => $_GET['status'] ?? null,
    'date'   => $_GET['date']   ?? null,
];
$logs = $userModel->getAccessLogs($filters, $limit, $offset);

// Fetch summary counts (granted vs denied)
$summary = $userModel->getLogSummary();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Access Logs</title>
  <link href="/public/assets/bootstrap.min.css" rel="stylesheet">
  <script src="/public/assets/bootstrap.bundle.min.js"></script>
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Digital Access Control</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="index.php?route=dashboard">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php?route=logout">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container mt-4">

  <!-- Header + Export -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Access Logs</h2>
    <a href="index.php?route=exportLogs" class="btn btn-sm btn-outline-primary">Download CSV</a>
  </div>

  <!-- Summary Cards -->
  <div class="row mb-4">
    <div class="col-md-6">
      <div class="card text-bg-success">
        <div class="card-body">
          <h5 class="card-title">Granted</h5>
          <p class="card-text"><?= $summary['granted'] ?? 0 ?> attempts</p>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card text-bg-danger">
        <div class="card-body">
          <h5 class="card-title">Denied</h5>
          <p class="card-text"><?= $summary['denied'] ?? 0 ?> attempts</p>
        </div>
      </div>
    </div>
  </div>

  <!-- Logs Table -->
  <div class="table-responsive">
    <table class="table table-striped table-hover">
      <thead class="table-dark">
        <tr>
          <th>ID</th>
          <th>User</th>
          <th>Role</th>
          <th>QR Token</th>
          <th>Status</th>
          <th>Timestamp</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($logs)): ?>
          <?php foreach ($logs as $log): ?>
            <tr>
              <td><?= htmlspecialchars($log['id']); ?></td>
              <td><?= htmlspecialchars($log['name'] ?? 'Unknown'); ?></td>
              <td><?= htmlspecialchars($log['role'] ?? 'N/A'); ?></td>
              <td><code><?= htmlspecialchars($log['qr_token'] ?? '-'); ?></code></td>
              <td>
                <?php if ($log['status'] === 'granted'): ?>
                  <span class="badge bg-success">Granted</span>
                <?php else: ?>
                  <span class="badge bg-danger">Denied</span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($log['timestamp']); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" class="text-center text-muted">No logs available</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <nav>
    <ul class="pagination justify-content-center">
      <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
        <a class="page-link" href="?route=logs&page=<?= $page - 1 ?>">Previous</a>
      </li>
      <li class="page-item"><span class="page-link"><?= $page ?></span></li>
      <li class="page-item">
        <a class="page-link" href="?route=logs&page=<?= $page + 1 ?>">Next</a>
      </li>
    </ul>
  </nav>
</div>

</body>
</html>
