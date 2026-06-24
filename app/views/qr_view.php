<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>QR Scan</title>
  <!-- ✅ Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- ✅ FontAwesome for icons -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #17a2b8 0%, #6610f2 100%);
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
            <i class="fas fa-check-circle"></i> Access Granted via QR
          </div>
        <?php elseif ($_GET['msg'] === 'access_denied'): ?>
          <div class="alert alert-danger text-center shadow-sm">
            <i class="fas fa-times-circle"></i> Access Denied
          </div>
        <?php elseif ($_GET['msg'] === 'access_expired'): ?>
          <div class="alert alert-warning text-center shadow-sm">
            <i class="fas fa-clock"></i> QR Token Expired
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <!-- ✅ Show scan card only if we have a token -->
      <?php if (!empty($user) && !empty($user['qr_image'])): ?>
        <div class="card shadow-lg border-0">
          <div class="card-header bg-info text-white text-center">
            <h3><i class="fas fa-qrcode"></i> QR Scan</h3>
          </div>

          <div class="card-body text-center">
            <p class="lead mb-3">Present your QR badge at the scanner to validate access.</p>

            <!-- QR display -->
            <div class="alert alert-light shadow-sm">
              <img src="<?= htmlspecialchars($user['qr_image']); ?>" alt="QR Code"
                   class="img-fluid border p-2 bg-white shadow-sm" style="max-width:200px;">
            </div>

            <!-- ✅ Simulate scan -->
            <!-- ✅ Simulate scan -->
            <form method="GET" action="index.php" class="mb-3">
              <input type="hidden" name="route" value="validateAccess">
              <input type="hidden" name="token" value="<?= htmlspecialchars($user['qr_token']); ?>">
              <input type="hidden" name="method" value="QR"> <!-- ✅ Explicitly tell controller it's QR -->
              <button type="submit" class="btn btn-lg btn-success px-5">
                <i class="fas fa-qrcode"></i> Scan to Validate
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
        <div class="alert alert-info text-center shadow-sm">
          <i class="fas fa-info-circle"></i> No QR badge issued for this user.
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
