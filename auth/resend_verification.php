<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/validation.php';

header('Content-Type: application/json');

// Array for error messages
$errors = [];

// Form Validation
$email = trim($_POST['email'] ?? '');
$errors['email'] = validateEmail($email);
$errors = array_filter($errors);

if (!empty($errors)) {
    echo json_encode(['success'=>false,'errors'=>$errors]);
    exit;
}

// Find user
$stmt = $_db->prepare("SELECT user_id, name, is_verified FROM user WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(["success" => false, "message" => "User not found."]);
    exit;
}

if ($user['is_verified'] == 1) {
    echo json_encode(["success" => false, "message" => "Your email is already verified."]);
    exit;
}

// Generate new token
$verify_token = bin2hex(random_bytes(32));
$stmt = $_db->prepare("UPDATE user SET verify_token = ? WHERE user_id = ?");
$stmt->execute([$verify_token, $user['user_id']]);

// Verification link
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$path = "/auth/verify_email_process.php";
$verifyLink = $protocol . $host . $path . "?token=" . $verify_token;

// Send email
if (!sendVerificationEmail($email, $user['name'], $verifyLink)) {
    echo json_encode(["success" => false, "message" => "Failed to send verification email. Try again later."]);
    exit;
}

echo json_encode([
    "success" => true,
    "message" => "Verification email has been resent. Please check your inbox."
]);
