<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <script>
    // Client-side validation for instant feedback
    function validateLoginForm(event) {
      const email = document.querySelector('input[name="email"]').value.trim();
      const password = document.querySelector('input[name="password"]').value.trim();
      let errors = [];

      if (!email.includes("@") || !email.includes(".")) {
        errors.push("Please enter a valid email address.");
      }
      if (password.length < 6) {
        errors.push("Password must be at least 6 characters long.");
      }

      if (errors.length > 0) {
        event.preventDefault();
        const alertBox = document.getElementById("loginErrors");
        alertBox.innerHTML = errors.join("<br>");
        alertBox.classList.remove("d-none");
      }
    }
  </script>
</head>
<body class="bg-light">

<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card shadow">
        <div class="card-header bg-secondary text-white text-center">
          <h4>Login</h4>
        </div>
        <div class="card-body">

          <!-- Server-side feed back -->
          <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
              <?= htmlspecialchars($error) ?>
            </div>
          <?php endif; ?>

          <!-- Client-side feedback -->
          <div id="loginErrors" class="alert alert-danger d-none"></div>

          <!-- Login form -->
          <form method="POST" action="index.php?route=login" onsubmit="validateLoginForm(event)">
              <div class="mb-3 d-none">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($controller->generateCsrfToken()); ?>">
              </div>
              <div class="mb-3">
                  <label class="form-label">Email</label>
                  <input type="email" name="email" class="form-control" required>
              </div>
              <div class="mb-3">
                  <label class="form-label">Password</label>
                  <input type="password" name="password" class="form-control" required>
              </div>
              <button type="submit" class="btn btn-primary w-100">Login</button>
          </form>


        </div>
      </div>
    </div>
  </div>
</div>

</body>
</html>
