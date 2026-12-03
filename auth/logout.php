<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/functions.php';
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Delete remember-me cookie if exists
$user_id = getUserId();
if ($user_id) {
    removeRememberMeCookie($_db, $user_id);
}

// Destroy ALL session data
$_SESSION = [];
session_unset();
session_destroy();

// Delete PHP session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 3600,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

header("Location: ../index.php");
exit;
