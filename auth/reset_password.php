<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';

$errors = [];

// POST Request (Submit new password)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Form Validation
    $token    = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';

    // Check Token
    if (!$token) {
        toast_msg("error", "Invalid request.");
        header("Location: /");
        exit;
    }

    // Validate password
    $error = validatePassword($password);
    if ($error) {
        $errors['password'] = $error;
        $_SESSION['reset_errors'] = $errors;
        header("Location: /auth/reset_password.php?token=" . urlencode($token));
        exit;
    }

    if (!empty($errors)) {
        $_SESSION['reset_errors'] = $errors;
        header("Location: /auth/reset_password.php?token=" . urlencode($token));
        exit;
    }

    // Check token
    $stmt = $_db->prepare("
    SELECT user_id 
    FROM user 
    WHERE reset_token = ? 
    AND reset_expiry > NOW()
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        toast_msg("error", "Invalid or expired reset link.");
        header("Location: /auth/reset_password.php");
        exit;
    }

    // Update password
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $_db->prepare("
        UPDATE user 
        SET password = ?, reset_token = NULL, reset_expiry = NULL
        WHERE reset_token = ?
    ");
    $stmt->execute([$hashed, $token]);

    // If logged in as same user, log out after resetting
    if (isLoggedIn()) {
        session_unset();
        session_destroy();
        session_start();
    }

    toast_msg("success", "Password has been reset. Please log in with your new password.");
    header("Location: /");
    exit;
}

// GET Request (Show reset form)
$token = $_GET['token'] ?? '';
$stmt = $_db->prepare("
    SELECT user_id 
    FROM user 
    WHERE reset_token = ? 
    AND reset_expiry > NOW()
");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    toast_msg("error", "Invalid or expired reset link.");
    header("Location: /");
    exit;
}

// If logged in as a different user, log out immediately
if (isLoggedIn() && getUserId() != $user['user_id']) {
    session_unset();
    session_destroy();
    session_start();
    toast_msg("error", "You have been logged out. Password reset account is not same as logged in account.");
    header("Location: /auth/reset_password.php?token=" . urlencode($token));
    exit;
}

include '../includes/header.php';
?>

<?php if (isLoggedIn() && getUserId() == $user['user_id']): ?>
    <div class="auth-warning">
        You are currently logged in. Resetting your password will log you out.
    </div>
<?php endif; ?>

<main class="auth-page">
    <div class="auth-card">
        <h2>Reset Password</h2>

        <form method="POST" action="/auth/reset_password.php">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

            <label>New Password</label>
            <input type="password" name="password">

            <?php if (!empty($_SESSION['reset_errors']['password'])): ?>
                <p class="error-text">
                    <?= htmlspecialchars($_SESSION['reset_errors']['password']) ?>
                </p>
            <?php endif; ?>

            <button type="submit">Update Password</button>
        </form>
    </div>
</main>

<?php unset($_SESSION['reset_errors']); ?>

<?php
include '../includes/footer.php';
