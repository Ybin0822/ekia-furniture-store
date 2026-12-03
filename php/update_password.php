<?php
require_once '../includes/auth.php';
// --------------------------------------------------
// Check POST
// --------------------------------------------------
if (!is_post()) {
    toast_msg("error", "Invalid request.");
    header("Location: /index.php");
    exit;
}
$user_id = getUserId();
if (!$user_id) {
    toast_msg("error", "Please login to continue.");
    header("Location: /index.php");
    exit();
}
// --------------------------------------------------
// Get form values
// --------------------------------------------------
$current_pw = post("current-pw");
$new_pw = post("new_pw");
$confirm_pw = post("confirm_pw");

// --------------------------------------------------
// Fetch actual password from database
// --------------------------------------------------
$sql = "SELECT password FROM user WHERE user_id = :uid LIMIT 1";
$stmt = $_db->prepare($sql);
$stmt->bindParam(':uid', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_OBJ);

$actual_pw = $user->password;

// --------------------------------------------------
// Backend Validation
// --------------------------------------------------

// Empty current password
if (empty($current_pw)) {
    toast_msg("error", "Current password cannot be empty.");
    header("Location: /profile.php");
    exit;
}

// Check if current password is correct
if (!password_verify($current_pw, $actual_pw)) {
    toast_msg("error", "Current password is incorrect.");
    header("Location: /profile.php");
    exit;
}

// New password cannot be empty
if (empty($new_pw)) {
    toast_msg("error", "New password cannot be empty.");
    header("Location: /profile.php");
    exit;
}

// New password min length
if (strlen($new_pw) < 6) {
    toast_msg("error", "New password must be at least 6 characters.");
    header("Location: /profile.php");
    exit;
}

// Cannot same as old
if (password_verify($new_pw, $actual_pw)) {
    toast_msg("error", "New password cannot be the same as current password.");
    header("Location: /profile.php");
    exit;
}

// Confirm password must match
if ($new_pw !== $confirm_pw) {
    toast_msg("error", "Passwords do not match.");
    header("Location: /profile.php");
    exit;
}

// --------------------------------------------------
// Update password
// --------------------------------------------------
$update = $_db->prepare("UPDATE user SET password = :pw WHERE user_id = :uid");
$hashed_password = password_hash($new_pw, PASSWORD_DEFAULT);
$update->bindParam(':pw', $hashed_password);
$update->bindParam(':uid', $user_id);
$update->execute();

toast_msg("toast-msg", "Password Updated");
header("Location: /profile.php");
exit;
?>