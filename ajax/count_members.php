<?php
require_once '../includes/auth.php';
include '../functions/profileFunctions.php';
$user_id = getUserId();
if (!isLoggedIn() || role($_db, $user_id) != "admin") {
    toast_msg("error", "You don't have right to view this page");
    header("Location: /index.php");
    exit;
}
$search = isset($_GET['search']) ? trim(get('search')) : "";
$filter = isset($_GET['filter']) ? trim(get('filter')) : "";
echo (getMemberCounts($_db, $search, $filter));
