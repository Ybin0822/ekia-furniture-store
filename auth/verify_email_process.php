<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/config.php';

$token = $_GET['token'] ?? '';

if (!$token) {
    header("Location: /?verify=invalid");
    exit;
}

// Find user by token
$stmt = $_db->prepare("SELECT user_id FROM user WHERE verify_token = ?");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: /?verify=invalid");
    exit;
}

// Mark user as verified
$stmt = $_db->prepare("UPDATE user SET is_verified = 1, verify_token = NULL WHERE user_id = ?");
$stmt->execute([$user['user_id']]);

header("Location: /?verify=success");
exit;
