<!-- app/views/edit_user.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">

    <h2>Edit User</h2>

    <!-- Error Alert -->
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- Success Alert -->
    <?php if (!empty($_GET['success'])): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($_GET['success']); ?>
        </div>
    <?php endif; ?>

    <!-- ✅ Avatar preview (securely served) -->
    <div class="text-center mb-3">
        <img src="<?php echo !empty($user['image']) 
            ? 'serve_image.php?file='.urlencode($user['image']) 
            : 'serve_image.php?file=default.png'; ?>" 
            alt="Avatar" class="img-fluid rounded-circle" 
            style="width:100px;height:100px;object-fit:cover;">
    </div>

    <form method="POST" action="index.php?route=edit_user&id=<?= htmlspecialchars($user['id']); ?>">
      <!-- CSRF token -->
      <div class="mb-3 d-none">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($controller->generateCsrfToken()); ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($user['name']); ?>" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email']); ?>" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']); ?>" class="form-control">
      </div>
      <div class="mb-3">
        <label class="form-label">Role</label>
        <select name="role" class="form-select" required>
          <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
          <option value="contracted" <?= $user['role'] === 'contracted' ? 'selected' : ''; ?>>Contracted</option>
          <option value="permanent" <?= $user['role'] === 'permanent' ? 'selected' : ''; ?>>Permanent</option>
          <option value="visitor" <?= $user['role'] === 'visitor' ? 'selected' : ''; ?>>Visitor</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Save Changes</button>
      <a href="index.php?route=users" class="btn btn-secondary">Cancel</a>
    </form>

</div>
</body>
</html>
