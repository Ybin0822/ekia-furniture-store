<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
header('Content-Type: application/json');

// Array for error messages
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Form Validation
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $errors['email'] = validateEmail($email);
    $errors['password'] = $password ? null : "Password is required";

    // Remove null values
    $errors = array_filter($errors);

    if (!empty($errors)) {
        echo json_encode([
            'success' => false,
            'errors' => $errors
        ]);
        exit;
    }

    // Prepare and execute the select query (Fetch user with email)
    $stmt = $_db->prepare("SELECT * FROM user WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verify user and password
    if (!$user || !password_verify($password, $user['password'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
        exit;
    }

    // Check if email is verified
    if ($user['is_verified'] == 0) {
        echo json_encode([
            "success" => false,
            "message" => "Email not verified. Please check your email."
        ]);
        exit;
    }

    $user_id = $user['user_id'];
    $_SESSION['user'] = [
        'id' => $user['user_id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role']
    ];

    // Remember me
    if (!empty($_POST['remember_me'])) {
        setRememberMeCookie(true, $_db, $user_id);
    } else {
        setRememberMeCookie(false, $_db, $user_id);
    }
    
    // Redirect back to original page if set
    $redirect = $_SESSION['redirect_after_login'] ?? '/';
    unset($_SESSION['redirect_after_login']); // remove after login

    die(json_encode([
        'success' => true,
        'role' => $user['role'],
        'name' => $user['name'],
        'redirect' => $redirect,
        'message' => "Logged in successfully."
    ]));
}
