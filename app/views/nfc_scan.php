<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>NFC Scan</title>
  <!-- ✅ Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- ✅ FontAwesome for icons -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #007bff 0%, #6610f2 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
  </style>
</head>
<body>

<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-md-8">

      <!-- ✅ Feedback banner -->
      <?php if (!empty($_GET['msg'])): ?>
        <?php if ($_GET['msg'] === 'access_granted'): ?>
          <div class="alert alert-success text-center shadow-sm">
            <i class="fas fa-check-circle"></i> Access Granted via NFC
          </div>
        <?php elseif ($_GET['msg'] === 'access_denied'): ?>
          <div class="alert alert-danger text-center shadow-sm">
            <i class="fas fa-times-circle"></i> Access Denied
          </div>
        <?php elseif ($_GET['msg'] === 'access_expired'): ?>
          <div class="alert alert-warning text-center shadow-sm">
            <i class="fas fa-clock"></i> NFC Token Expired
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <?php if (!empty($user) && !empty($user['nfc_token'])): ?>
        <div class="card shadow-lg border-0">
          <div class="card-header bg-primary text-white text-center">
            <h3><i class="fas fa-microchip"></i> NFC Scan</h3>
          </div>

          <div class="card-body text-center">
            <p class="lead mb-3">Hold your NFC-enabled device near the reader to validate access.</p>

            <!-- Token display -->
            <div class="alert alert-info shadow-sm">
              <strong>NFC Token:</strong> <?= htmlspecialchars($user['nfc_token']); ?>
            </div>

            <!-- ✅ Simulate tap -->
            <form method="GET" action="index.php" class="mb-3">
              <input type="hidden" name="route" value="validateAccess">
              <input type="hidden" name="token" value="<?= htmlspecialchars($user['nfc_token']); ?>">
              <button type="submit" class="btn btn-lg btn-success px-5">
                <i class="fas fa-hand-point-up"></i> Tap to Validate
              </button>
            </form>

            <!-- ✅ Back navigation -->
            <div class="d-flex justify-content-center">
              <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="index.php?route=users" class="btn btn-secondary">
                  <i class="fas fa-users"></i> Back to Users
                </a>
              <?php else: ?>
                <a href="index.php?route=dashboard" class="btn btn-secondary">
                  <i class="fas fa-home"></i> Back to Dashboard
                </a>
              <?php endif; ?>
            </div>
          </div>

          <div class="card-footer text-muted text-center">
            Digital Access Control System • Secure Entry
          </div>
        </div>
      <?php else: ?>
        <div class="alert alert-warning text-center shadow-sm">
          <i class="fas fa-exclamation-triangle"></i> No NFC token issued for this user.
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
