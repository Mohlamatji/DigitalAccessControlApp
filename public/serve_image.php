<?php
// 🔐 Secure image serving
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Require login
if (empty($_SESSION['user_id'])) {
    http_response_code(403);
    exit("Forbidden");
}

// ✅ Validate and sanitize filename
if (empty($_GET['file'])) {
    http_response_code(400);
    exit("Missing file parameter");
}

$filename = basename($_GET['file']); // strips directory traversal attempts
$filePath = __DIR__ . '/../storage/uploads/' . $filename;

// ✅ Check file existence
if (!file_exists($filePath)) {
    http_response_code(404);
    exit("File not found");
}

// ✅ Detect MIME type safely
$finfo    = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $filePath);
finfo_close($finfo);

// ✅ Allow only specific image types
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
if (!in_array($mimeType, $allowedTypes, true)) {
    http_response_code(415);
    exit("Unsupported file type");
}

// ✅ Prevent caching of sensitive images
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// ✅ Serve securely
header("Content-Type: " . $mimeType);
header("Content-Length: " . filesize($filePath));
readfile($filePath);
exit;
