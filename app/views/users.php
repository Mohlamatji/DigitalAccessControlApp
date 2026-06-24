<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure CSRF token exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$currentRoute = $_GET['route'] ?? 'users';

// Pagination setup
$page   = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit  = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$offset = ($page - 1) * $limit;

// Filters
$search = $_GET['search'] ?? '';
$role   = $_GET['role'] ?? '';

// Apply filters + pagination
$filteredUsers = array_filter($users, function($u) use ($search, $role) {
    $matchSearch = empty($search) || stripos($u['name'], $search) !== false || stripos($u['email'], $search) !== false;
    $matchRole   = empty($role) || $u['role'] === $role;
    return $matchSearch && $matchRole;
});
$totalUsers = count($filteredUsers);
$usersPage  = array_slice($filteredUsers, $offset, $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Management</title>
  <!-- ✅ Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- ✅ FontAwesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    .table-responsive { overflow: visible; } /* ✅ Ensure buttons remain clickable */
  </style>
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark shadow" style="background: linear-gradient(90deg,#343a40,#007bff);">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="index.php?route=dashboard">
      <i class="fas fa-shield-alt me-2"></i> Digital Access Control
    </a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link <?= $currentRoute==='dashboard'?'active':'' ?>" href="index.php?route=dashboard"><i class="fas fa-home"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentRoute==='users'?'active':'' ?>" href="index.php?route=users"><i class="fas fa-users"></i> Users</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentRoute==='logout'?'active':'' ?>" href="index.php?route=logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
      </ul>
    </div>
  </div>
</nav>
<?php
//alert messages if edit or delete is successful 
if (isset($_GET['success'])): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_GET['success']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($_GET['error']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<div class="container mt-4">
  <div class="d-flex align-items-center mb-4">
    <h2 class="me-2"><i class="fas fa-users text-primary"></i> Manage Users</h2>
    <span class="badge bg-info"><?= $totalUsers ?> total</span>
  </div>

  <!-- Search + Filter -->
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <form class="row g-3" method="get" action="index.php">
        <input type="hidden" name="route" value="users">
        <div class="col-md-4">
          <input type="text" name="search" class="form-control" placeholder="Search by name/email" value="<?= htmlspecialchars($search); ?>">
        </div>
        <div class="col-md-3">
          <select name="role" class="form-select">
            <option value="">All Roles</option>
            <option value="admin" <?= $role==='admin'?'selected':''; ?>>Admin</option>
            <option value="permanent" <?= $role==='permanent'?'selected':''; ?>>Permanent</option>
            <option value="contracted" <?= $role==='contracted'?'selected':''; ?>>Contracted</option>
            <option value="visitor" <?= $role==='visitor'?'selected':''; ?>>Visitor</option>
          </select>
        </div>
        <div class="col-md-3">
          <select name="limit" class="form-select">
            <option value="10" <?= $limit==10?'selected':''; ?>>10 per page</option>
            <option value="20" <?= $limit==20?'selected':''; ?>>20 per page</option>
            <option value="50" <?= $limit==50?'selected':''; ?>>50 per page</option>
          </select>
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter"></i> Apply</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Results count -->
  <p class="text-muted">
    Showing <?= $totalUsers>0?($offset+1):0 ?>–<?= min($offset+$limit,$totalUsers) ?> of <?= $totalUsers ?> users
  </p>

  <!-- Users table -->
  <div class="table-responsive shadow-sm">
    <table class="table table-hover align-middle">
      <thead class="table-primary">
        <tr>
          <th>ID</th>
          <th>Avatar</th>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>NFC Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($usersPage)): ?>
        <?php foreach ($usersPage as $user): ?>
          <tr class="<?php 
              echo $user['role']==='admin'?'table-danger':
                   ($user['role']==='permanent'?'table-info':
                   ($user['role']==='contracted'?'table-warning':'table-success')); ?>">
            <td><?= htmlspecialchars($user['id']); ?></td>
            <td><img src="<?= !empty($user['image'])?'serve_image.php?file='.urlencode($user['image']):'serve_image.php?file=default.png'; ?>" class="rounded-circle border shadow-sm" style="width:40px;height:40px;"></td>
            <td class="fw-bold"><?= htmlspecialchars($user['name']); ?></td>
            <td><?= htmlspecialchars($user['email']); ?></td>
            <td><span class="badge bg-dark"><?= htmlspecialchars($user['role']); ?></span></td>
            <td>
              <?php if (!empty($user['nfc_token'])): ?>
                <span class="badge bg-success"><i class="fas fa-check-circle"></i> Enabled</span>
              <?php else: ?>
                <span class="badge bg-secondary"><i class="fas fa-ban"></i> Not Issued</span>
              <?php endif; ?>
            </td>
            <td>
              <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#editModal<?= $user['id']; ?>"><i class="fas fa-edit"></i></button>
              <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $user['id']; ?>"><i class="fas fa-trash"></i></button>
              <form method="POST" action="index.php?route=issueNfcToken&id=<?= urlencode($user['id']); ?>" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
                <button type="submit" class="btn btn-sm btn-warning"><i class="fas fa-microchip"></i></button>
              </form>
            </td>
          </tr>

          <!-- Edit Modal -->
          <div class="modal fade" id="editModal<?= $user['id']; ?>" tabindex="-1">
            <div class="modal-dialog">
              <div class="modal-content">
                <form method="POST" action="index.php?route=edit_user&id=<?= urlencode($user['id']); ?>">
                  <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                  </div>
                  <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="mb-3"><label>Name</label><input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']); ?>"></div>
                    <div class="mb-3"><label>Email</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']); ?>"></div>
                    <div class="mb-3">
                      <label>Phone</label>
                      <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                      <label>Role</label>
                      <select name="role" class="form-select">
                        <option value="admin" <?= $user['role']==='admin'?'selected':''; ?>>Admin</option>
                        <option value="permanent" <?= $user['role']==='permanent'?'selected':''; ?>>Permanent</option>
                        <option value="contracted" <?= $user['role']==='contracted'?'selected':''; ?>>Contracted</option>
                        <option value="visitor" <?= $user['role']==='visitor'?'selected':''; ?>>Visitor</option>
                      </select>
                    </div>
                  </div>
                  <div class="modal-footer">
                    <button type="submit" class="btn btn-info">Save</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                  </div>
                </form>
              </div>
            </div>
          </div>

          <!-- Delete Modal -->
          <div class="modal fade" id="deleteModal<?= $user['id']; ?>" tabindex="-1">
            <div class="modal-dialog">
              <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                  <h5 class="modal-title">Confirm Delete</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                  Are you sure you want to delete <strong><?= htmlspecialchars($user['name']); ?></strong>?
                </div>
                <div class="modal-footer">
                  <form method="POST" action="index.php?route=deleteUser&id=<?= urlencode($user['id']); ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <button type="submit" class="btn btn-danger">Yes, Delete</button>
                  </form>
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="7" class="text-center text-muted">No users found</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <nav>
    <ul class="pagination pagination-pill justify-content-center">
      <li class="page-item <?= ($page<=1)?'disabled':'' ?>">
        <a class="page-link" href="?route=users&page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role) ?>&limit=<?= $limit ?>">Previous</a>
      </li>
      <li class="page-item active"><span class="page-link"><?= $page ?></span></li>
      <li class="page-item <?= ($offset+$limit>=$totalUsers)?'disabled':'' ?>">
        <a class="page-link" href="?route=users&page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role) ?>&limit=<?= $limit ?>">Next</a>
      </li>
    </ul>
  </nav>
</div>

<!-- ✅ Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

