<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'functions.php';
require_once 'config.php';

// setRememberMeCookie(true, $_db, 2);
// removeRememberMeCookie($_db, 1);

// session expired but cookie is active
if (!isLoggedIn() && getCookie('remember_token') != null) {

    $token = getCookie('remember_token');

    $sql = "SELECT user_id, remember_expire FROM user WHERE remember_me_cookie = :token";
    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_OBJ);

    // re-login session
    session('user_id', $user->user_id);

    if ($user && $user->user_id > time()) {
        session('user_id', $user->user_id);

        // generate new token everytime log in
        $newToken = bin2hex(random_bytes(32));
        $newExpiry = time() + 30 * 24 * 60 * 60;

        setCookieFunc("remember_token", $newToken, 30);

        $sql = "UPDATE user SET remember_me_cookie = :token, remember_expire = :exp WHERE user_id = :id";
        $stmt = $_db->prepare($sql);
        $stmt->bindParam(':token', $newToken);
        $stmt->bindParam(':exp', $newExpiry);
        $stmt->bindParam(':id', $user->user_id);
        $stmt->execute();
    } else {
        setCookieFunc("remember_token", '', -1);
    }
}

function getUserId()
{
    return session('user_id');
}

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function requireLogin()
{
    if (!isLoggedIn()) {
        toast_msg("error", "Please login to continue.");
        $_SESSION['showLoginModal'] = true;
        $_SESSION['toastMessage'] = "You must log in to access this feature.";
        return false;
    }
    return true;
}

function requireAdmin()
{
    if (!isLoggedIn() || $_SESSION['user']['role'] !== 'admin') {
        header("HTTP/1.1 403 Forbidden");
        echo "Access denied.";
        exit();
    }
}

function getFirstVariantForProduct($db, $product_id)
{
    $stmt = $db->prepare("SELECT variant_id, color FROM product_variant WHERE product_id = ? LIMIT 1");
    $stmt->execute([$product_id]);
    return $stmt->fetch();
}