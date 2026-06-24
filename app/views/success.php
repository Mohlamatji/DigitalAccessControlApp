<!-- app/views/success.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Success</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="alert alert-success">
        <h4 class="alert-heading">Success!</h4>
        <p>
            <?= htmlspecialchars($_GET['success'] ?? "Action completed successfully."); ?>
        </p>
        <hr>
        <a href="index.php?route=dashboard" class="btn btn-primary">Go to Dashboard</a>
        <a href="index.php?route=users" class="btn btn-secondary">Manage Users</a>
    </div>
</div>
</body>
</html>
