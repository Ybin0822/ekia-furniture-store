<?php
require_once '../includes/auth.php';
include '../functions/profileFunctions.php';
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
// ==============================================================================
// Update Avatar
// ==============================================================================

// Fetch old avatar from DB
$oldAvatar = fetchAvatar($_db, $user_id);
$filename = null;

//=====================================================================
// CASE 1: User uploaded a new file
//=====================================================================
if (is_post() && isset($_FILES['avatar_url']) && $_FILES['avatar_url']['error'] === 0) {

    $allowedTypes = ['image/jpeg', 'image/png'];
    if (!in_array($_FILES['avatar_url']['type'], $allowedTypes)) {
        die("Invalid file type");
    }

    // Save new file
    $uploadDir = '../images/avatar/';
    $newname = time() . '_' . basename($_FILES['avatar_url']['name']);
    $targetPath = $uploadDir . $newname;

    if (!move_uploaded_file($_FILES['avatar_url']['tmp_name'], $targetPath)) {
        die("Upload failed!");
    }

    // Set filename to save in DB
    $filename = "images/avatar/" . $newname;

    // -------------------------
    // AUTO CHECK AND DELETE OLD AVATAR
    // -------------------------
    deleteAvatar($oldAvatar);
}
//=====================================================================
// CASE 2: User selected existing preset avatar
//=====================================================================
elseif (!empty(post('selected_avatar'))) {

    $selected = basename(post('selected_avatar'));
    $filename = "images/avatar/" . urldecode($selected);
    $decodedFilename = urldecode($filename);
    
    deleteAvatar($oldAvatar, $decodedFilename);
}
//=====================================================================
// CASE 3: No change > keep old avatar
//=====================================================================
else {
    $filename = $oldAvatar ?: "images/avatar/default-avatar.jpg";
}

// ==============================================================================
// Update name, phone, address
// ==============================================================================

$member_name = trim(post('name'));
$phone = trim(post('phone_number'));
$addr_id = trim(post('address_id'));
$dob = trim(post('dob'));

// ==============================================================================
// Database Update
// ==============================================================================
// 1. delivery address
$sql1 = "UPDATE delivery_address 
            SET status = 'not_selected'
            WHERE member_id = :mid";

$stmt = $_db->prepare($sql1);
$stmt->bindParam(':mid', $user_id, PDO::PARAM_INT);
$stmt->execute();

// set the address status to selected
$sql2 = "UPDATE delivery_address 
            SET status = 'selected'
            WHERE delivery_addr_id = :aid
            AND member_id = :mid";

$stmt = $_db->prepare($sql2);
$stmt->bindParam(':mid', $user_id, PDO::PARAM_INT);
$stmt->bindParam(':aid', $addr_id, PDO::PARAM_INT);
$stmt->execute();

// 2. member & admin
$sql = "UPDATE user 
        SET avatar_url = :avatar,
            name = :name,
            phone_number = :phone
        WHERE user_id = :id LIMIT 1";

$stmt = $_db->prepare($sql);

$stmt->bindParam(':avatar', $filename);
$stmt->bindParam(':name', $member_name);
$stmt->bindParam(':phone', $phone);
// $stmt->bindParam(':address', $address);
$stmt->bindParam(':id', $user_id);
$stmt->execute();

// 3. dob
$sql2 = "UPDATE member
            SET dob = :dob
            WHERE member_id = :mid";

$stmt = $_db->prepare($sql2);
$stmt->bindParam(':mid', $user_id, PDO::PARAM_INT);
$stmt->bindParam(':dob', $dob);
$stmt->execute();

toast_msg('toast-msg', 'Profile Updated');
header("Location: ../profile.php");
exit;
?>