<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
include __DIR__ . "/../auth/login.php";
include __DIR__ . "/../auth/register.php";
include __DIR__ . "/../auth/reset_password_request.php";
include __DIR__ . "/../auth/verify_email.php"
?>

<?php
$needs_login_modal = false;

if (isset($logged_in) && $logged_in === false) {
    $needs_login_modal = true;
} elseif (!empty($_SESSION['needs_login_modal'])) {
    $needs_login_modal = true;
}

$currentUserId = isLoggedIn() ? getUserId() : null;
$currentUserRole = $currentUserId ? role($_db, $currentUserId) : 'guest';
?>

<?php if ($needs_login_modal): ?>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const loginModal = document.getElementById('loginModal');
            if (loginModal) {
                loginModal.classList.remove('hidden');
                loginModal.classList.add('show');
            }
        });
    </script>
    <?php unset($_SESSION['needs_login_modal']); ?>
<?php endif; ?>

<!DOCTYPE html>
<html lang="en" data-theme="<?= htmlspecialchars($theme) ?>">
<?php
// Determine path prefix so header works from admin/ and root pages
$pathPrefix = '';
if (isset($currentUserRole) && $currentUserRole === 'admin') {
    $pathPrefix = '../';
}
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $_title ?? 'Untitled' ?></title>
    <link rel="icon" type="image/png" sizes="256x256" href="<?= $pathPrefix ?>/images/ekia_favicon_256.png">
    <link rel="stylesheet" href="<?= $pathPrefix ?>/css/layout.css">
    <link rel="stylesheet" href="<?= $pathPrefix ?>/css/style.css">
    <!-- <link rel="stylesheet" href="<?= $pathPrefix ?>/css/profile(LJQ)css/profileLayout.css">
    <link rel="stylesheet" href="<?= $pathPrefix ?>/css/profile(LJQ)css/profileStyle.css"> -->
    <link rel="stylesheet" href="<?= $pathPrefix ?>/css/ordercss(LYS)/orderDetail.css">
    <link rel="stylesheet" href="<?= $pathPrefix ?>/css/ordercss(LYS)/orderHistory.css">
    <link rel="stylesheet" href="<?= $pathPrefix ?>/css/cart(LYS).css">
    <link rel="stylesheet" href="<?= $pathPrefix ?>/css/order.css">
    <link rel="stylesheet" href="<?= $pathPrefix ?>/css/payment.css">
    <link rel="stylesheet" href="<?= $pathPrefix ?>/css/checkout.css">
    <link rel="stylesheet" href="<?= $pathPrefix ?>/css/product(YB).css">
    <link rel="stylesheet" href="<?= $pathPrefix ?>/admin/css/product_admin(YB).css">
    <link rel="stylesheet" href="<?= $pathPrefix ?>/admin/css/order(LYS).css">
    <link rel="stylesheet" href="<?= $pathPrefix ?>/css/securityLayout.css">
       <link rel="stylesheet" href="<?= $pathPrefix ?>/css/index.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <script src="<?= $pathPrefix ?>/js/app.js"></script>
    <script src="<?= $pathPrefix ?>/js/searchSuggestions.js"></script>
    <script src="<?= $pathPrefix ?>/js/security_modal.js"></script>
</head>

<body>
    <div class="page-wrapper">
        <header class="site-header">

            <!-- Row 1: Logo + Search + User Actions -->
            <div class="header-top">
                <div class="logo">
                    <a href="/"><img src="<?= $pathPrefix ?>/images/EKIA_LOGO.png" alt="Ekia Logo" width="90%"></a>
                </div>

                <div class="search-bar">
                    <form method="GET" action="/product.php" id="search-form">
                        <input 
                            type="text" 
                            name="search" 
                            id="search-input"
                            placeholder="Search products..." 
                            value="<?= htmlspecialchars(get('search', '')) ?>"
                            autocomplete="off"
                        >
                        <button type="button" class="search-clear-btn" id="search-clear-btn" style="display: none;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </button>
                        <button type="submit" class="search-btn">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"></circle>
                                <path d="m21 21-4.35-4.35"></path>
                            </svg>
                        </button>
                    </form>
                
                    <div class="search-suggestions" id="search-suggestions" style="display: none;">
                        <div class="suggestions-list" id="suggestions-list"></div>
                    </div>
                </div>

                <div id="theme-toggle" class="no-select">
                    <?= $theme == "light" ? '☀️' : '🌙' ?>
                </div>

                <div class="user-actions">
                    <?php if ($currentUserRole === 'member'): ?>
                        <a href="/wishlist.php" class="wishlist-link" title="My Wishlist">
                            <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                            </svg>
                        </a>
                        <a href="/cart.php" class="action">Cart</a>
                    <?php endif; ?>
                    <a href="<?= $pathPrefix ?>/order_history.php" class="action">Order</a>
                    <div class="profile-wrapper">
                        <?php if (!isLoggedIn()): ?>
                            <a href="#" class="action login-btn">Login</a>
                        <?php else: ?>
                            <div class='action toggle-option-btn'>Profile</div>
                        <?php endif ?>

                        <div class="profile-option-card hidden">
                            <a href="<?= $pathPrefix ?>/profile.php" class="action profile-option">Profile</a>
                            <a href="<?= $pathPrefix ?>/auth/logout.php" class="action profile-option">Logout</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile Dropdown (Profile / Logout) -->
            <script>
                const dropdown = document.querySelector('.profile-option-card');
                const profileBtn = document.querySelector('.toggle-option-btn');

                if (profileBtn) {
                    profileBtn.onclick = () => dropdown.classList.toggle('hidden');
                }
            </script>

            <!-- Row 2: Nav -->
            <nav class="main-nav">
                <ul>
                    <li><a href="<?= $pathPrefix ?>/product.php">Product</a></li>
                    <li><a href="<?= $pathPrefix ?>/contact_us.php">Contact Us</a></li>
                </ul>
            </nav>

        </header>

        <div id="toast"><?= toast_msg('toast-msg') ?></div>
        <div id="error-toast"><?= toast_msg('error') ?></div>