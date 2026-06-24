<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Role enforcement: only admins can view logs
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php?route=unauthorized");
    exit;
}

// Pagination setup
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit       = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
$offset      = ($currentPage - 1) * $limit;

// Filters
$search   = $_GET['search'] ?? '';
$role     = $_GET['role'] ?? '';
$status   = $_GET['status'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo   = $_GET['date_to'] ?? '';

// Apply filters
$filteredLogs = array_filter($logs, function($l) use ($search, $role, $status, $dateFrom, $dateTo) {
    $matchSearch = empty($search) || stripos($l['name'] ?? '', $search) !== false || stripos($l['email'] ?? '', $search) !== false || stripos($l['method'] ?? '', $search) !== false;
    $matchRole   = empty($role)   || ($l['role'] ?? '') === $role;
    $matchStatus = empty($status) || ($l['status'] ?? '') === $status;
    $matchDate   = true;
    if (!empty($dateFrom) && strtotime($l['entry_time']) < strtotime($dateFrom)) $matchDate = false;
    if (!empty($dateTo)   && strtotime($l['entry_time']) > strtotime($dateTo))   $matchDate = false;
    return $matchSearch && $matchRole && $matchStatus && $matchDate;
});

$totalLogs   = count($filteredLogs);
$logsPage    = array_slice($filteredLogs, $offset, $limit);
$granted     = count(array_filter($filteredLogs, fn($l) => $l['status'] === 'granted'));
$denied      = $totalLogs - $granted;
$grantedPct  = $totalLogs ? round(($granted/$totalLogs)*100) : 0;
$deniedPct   = $totalLogs ? round(($denied/$totalLogs)*100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Access Logs</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #20c997 0%, #0d6efd 100%);
      min-height: 100vh;
    }
    h2 {
      color: #fff;
      text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="index.php?route=dashboard">
      <i class="fas fa-shield-alt"></i> Digital Access Control
    </a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="index.php?route=dashboard"><i class="fas fa-home"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php?route=logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container mt-4">
  <h2 class="mb-4 text-center"><i class="fas fa-list-alt"></i> Access Logs</h2>

  <!-- Filter & Search Form -->
  <form method="GET" action="index.php" class="row g-3 mb-4 bg-light p-3 rounded shadow-sm">
    <input type="hidden" name="route" value="logs">
    <div class="col-md-3">
      <input type="text" name="search" class="form-control" placeholder="Search by name/email/token"
             value="<?= htmlspecialchars($search); ?>">
    </div>
    <div class="col-md-2">
      <select name="role" class="form-select">
        <option value="">All Roles</option>
        <option value="admin" <?= $role==='admin'?'selected':''; ?>>Admin</option>
        <option value="permanent" <?= $role==='permanent'?'selected':''; ?>>Permanent</option>
        <option value="contracted" <?= $role==='contracted'?'selected':''; ?>>Contracted</option>
        <option value="visitor" <?= $role==='visitor'?'selected':''; ?>>Visitor</option>
      </select>
    </div>
    <div class="col-md-2">
      <select name="status" class="form-select">
        <option value="">All Statuses</option>
        <option value="granted" <?= $status==='granted'?'selected':''; ?>>Granted</option>
        <option value="denied" <?= $status==='denied'?'selected':''; ?>>Denied</option>
      </select>
    </div>
    <div class="col-md-2">
      <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($dateFrom); ?>">
    </div>
    <div class="col-md-2">
      <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($dateTo); ?>">
    </div>
    <div class="col-md-1">
      <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter"></i></button>
    </div>
  </form>

  <!-- Export buttons -->
  <div class="mb-3 text-center">
    <a href="index.php?route=exportLogs&type=csv" class="btn btn-sm btn-outline-success me-2">
      <i class="fas fa-file-csv"></i> Export CSV
    </a>
    <a href="index.php?route=exportLogs&type=pdf" class="btn btn-sm btn-outline-danger">
      <i class="fas fa-file-pdf"></i> Export PDF
    </a>
  </div>

  <!-- Stats Cards -->
  <div class="row mb-4">
    <div class="col-md-4">
      <div class="card text-center shadow-sm border-primary">
        <div class="card-body">
          <h5 class="card-title"><i class="fas fa-database"></i> Total Attempts</h5>
          <p class="card-text fs-4 fw-bold"><?= $totalLogs ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card text-center shadow-sm border-success">
        <div class="card-body">
          <h5 class="card-title"><i class="fas fa-check-circle text-success"></i> Granted</h5>
          <p class="card-text fs-4 text-success fw-bold"><?= $granted ?> (<?= $grantedPct ?>%)</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card text-center shadow-sm border-danger">
        <div class="card-body">
          <h5 class="card-title"><i class="fas fa-times-circle text-danger"></i> Denied</h5>
          <p class="card-text fs-4 text-danger fw-bold"><?= $denied ?> (<?= $deniedPct ?>%)</p>
        </div>
      </div>
    </div>
  </div>

  <!-- Logs Table -->
  <div class="table-responsive shadow-sm">
    <table class="table table-striped table-hover table-bordered align-middle">
      <thead class="table-dark">
        <tr>
          <th>ID</th>
          <th>User</th>
          <th>Role</th>
          <th>Status</th>
          <th>Entry Time</th>
          <th>Method</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($logsPage)): ?>
          <?php foreach ($logsPage as $log): ?>
            <tr>
              <td><?= htmlspecialchars($log['id']); ?></td>
              <td><?= htmlspecialchars($log['name'] ?? 'Unknown'); ?></td>
              <td><?= htmlspecialchars($log['role'] ?? 'N/A'); ?></td>
              <td>
                <?php if ($log['status'] === 'granted'): ?>
                  <span class="badge bg-success"><i class="fas fa-check-circle"></i> Granted</span>
                <?php else: ?>
                                 <span class="badge bg-danger"><i class="fas fa-times-circle"></i> Denied</span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($log['entry_time']); ?></td>
              <td><?= htmlspecialchars($log['method'] ?? ''); ?></td>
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
      <li class="page-item <?= ($currentPage <= 1) ? 'disabled' : '' ?>">
        <a class="page-link" href="?route=logs&page=<?= $currentPage-1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role) ?>&status=<?= urlencode($status) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>&limit=<?= $limit ?>">Previous</a>
      </li>
      <li class="page-item"><span class="page-link">Page <?= $currentPage ?></span></li>
      <li class="page-item <?= ($offset + $limit >= $totalLogs) ? 'disabled' : '' ?>">
        <a class="page-link" href="?route=logs&page=<?= $currentPage+1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role) ?>&status=<?= urlencode($status) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>&limit=<?= $limit ?>">Next</a>
      </li>
    </ul>
  </nav>
</div>

<!-- ✅ Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
