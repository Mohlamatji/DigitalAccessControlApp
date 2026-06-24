<!-- app/views/error.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Error</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="alert alert-danger">
        <h4 class="alert-heading">Oops!</h4>
        <p>
            <?= htmlspecialchars($error ?? "An unexpected error occurred."); ?>
        </p>
        <hr>
        <a href="index.php" class="btn btn-secondary">Back to Home</a>
        <a href="index.php?route=login" class="btn btn-primary">Login</a>
    </div>
</div>
</body>
</html>
