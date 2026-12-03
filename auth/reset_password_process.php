<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/mailer.php';
header('Content-Type: application/json');

// Array for error messages
$errors = [];

// Form Validation
$email = trim($_POST['email'] ?? '');

$errors['email'] = validateEmail($email);

// Remove null values
$errors = array_filter($errors);

if (!empty($errors)) {
    $_SESSION['reset_errors'] = $errors;
    header("Location: /auth/reset_password.php?token=" . urlencode($token));
    exit;
}

// Check user exists
$stmt = $_db->prepare("SELECT user_id FROM user WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(["success" => false, "message" => "Email not found"]);
    exit;
}

$token  = bin2hex(random_bytes(32));
$expiry = date('Y-m-d H:i:s', time() + 3600);

// Save token
$stmt = $_db->prepare("
    UPDATE user 
    SET reset_token = ?, reset_expiry = ?
    WHERE email = ?
");
$stmt->execute([$token, $expiry, $email]);

// Reset link based on different environments
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$path = "/auth/reset_password.php";
$resetLink = $protocol . $host . $path . "?token=" . $token;

if (!sendResetEmail($email, $resetLink)) {
    echo json_encode(["success" => false, "message" => "Failed to send email. Try again later."]);
    exit;
}

echo json_encode([
    "success" => true,
    "message" => "Password reset link has been sent to your email.",
]);
