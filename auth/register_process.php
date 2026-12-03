<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/validation.php';

header('Content-Type: application/json');

// Array for error messages
$errors = [];

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    $errors['message'] = "Invalid request";
}

// Captcha Verification
if (empty($_POST['g-recaptcha-response'])) {
    $errors['captcha'] = "Please complete the CAPTCHA.";
}

$secret = '6LecnjIsAAAAAKzlGDbZMAfDgfJRndU_fcrxXC3R';
$response = $_POST['g-recaptcha-response'];
$remoteip = $_SERVER['REMOTE_ADDR'];

$verify = file_get_contents(
    "https://www.google.com/recaptcha/api/siteverify?secret={$secret}&response={$response}&remoteip={$remoteip}"
);

$captcha = json_decode($verify);

if (!$captcha || !$captcha->success) {
    $errors['success'] = false;
    $errors['captcha'] = "CAPTCHA verification failed. Please try again.";
}

// Form Validation
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$errors['name'] = validateName($name);
$errors['email'] = validateEmail($email);
$errors['password'] = validatePassword($password);


if (!$name || !$email || !$password) {
    $errors['message'] = "All fields are required.";
}

// Remove null values
    $errors = array_filter($errors);
    
if (!empty($errors)) {
    echo json_encode([
        'success' => false,
        'errors' => $errors
    ]);
    exit;
}

// Check if email already exists
$stmt = $_db->prepare("SELECT user_id, is_verified  FROM user WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if ($user) {
    if ($user['is_verified'] == 0) {
        $user_id = $user['user_id'];

        // Hash new password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Generate new email verification token
        $verify_token = bin2hex(random_bytes(32));

        $stmt = $_db->prepare("UPDATE user SET name = ?, password = ?, verify_token = ? WHERE user_id = ?");
        $stmt->execute([$name, $hashed_password, $verify_token, $user_id]);
    } else {
        $errors['message'] = "Email is already registered.";
        echo json_encode([
            'success' => false,
            'errors' => $errors
        ]);
        exit;
    }
} else {
    // Hash password and create user (Insert into user table)
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $_db->prepare("INSERT INTO user (name, email, password, role) VALUES (?, ?, ?, 'member')");
    $stmt->execute([$name, $email, $hashed_password]);

    // Get all the info
    $user_id = $_db->lastInsertId();

    // Generate email verification token
    $verify_token = bin2hex(random_bytes(32));
    $stmt = $_db->prepare("UPDATE user SET verify_token = ?, is_verified = 0 WHERE user_id = ?");
    $stmt->execute([$verify_token, $user_id]);
}

// Verification link based on different environments
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$path = "/auth/verify_email_process.php";
$verifyLink = $protocol . $host . $path . "?token=" . $verify_token;

// Send Verification Email
if (!sendVerificationEmail($email, $name, $verifyLink)) {
    $errors['message'] = "Failed to send email verification. Try again later.";
    echo json_encode([
        'success' => false,
        'errors' => $errors
    ]);
    exit;
}

// Insert into member table if not exists
$stmt = $_db->prepare("SELECT member_id FROM member WHERE member_id = ?");
$stmt->execute([$user_id]);
$memberExists = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$memberExists) {
    $stmt = $_db->prepare("INSERT INTO member (member_id) VALUES (:user_id)");
    $stmt->execute(['user_id' => $user_id]);
}

// Redirect back to original page if set
$redirect = $_SESSION['redirect_after_login'] ?? '/';
unset($_SESSION['redirect_after_login']); // remove after login

die(json_encode([
    "success" => true,
    "email_verification_sent" => true,
    "email" => $email,
    "message" => "Registered successfully! You are now logged in.",
    "redirect" => $redirect
]));
