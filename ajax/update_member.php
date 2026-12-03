<?php
require_once '../includes/auth.php';

$user_id = getUserId();
if (!isLoggedIn() || role($_db, $user_id) != "admin") {
    toast_msg("error", "You don't have right to view this page");
    header("Location: ./index.php");
    exit;
}

// Get action
$action = post('action') ?? '';

// Get selected member IDs
$selectedMembers = post('member-checkbox') ?? [];

if (empty($selectedMembers)) {
    toast_msg("error", "No member selected.");
    header("Location: /profile.php");
    exit;
}

// Convert to integers for safety
$memberIds = array_map('intval', $selectedMembers);

try {
    if ($action === 'delete') {
        $in = implode(',', array_fill(0, count($memberIds), '?'));
        $sql = "
            DELETE FROM user 
            WHERE user_id IN ($in)
            AND EXISTS (
                SELECT 1 
                FROM member 
                WHERE member.member_id = user.user_id
            )
        ";
        $stmt = $_db->prepare($sql);
        $stmt->execute($memberIds);

        toast_msg("toast-msg", $stmt->rowCount() . " member(s) deleted successfully.");
    }
    elseif ($action === 'block') {
        $in = implode(',', array_fill(0, count($memberIds), '?'));
        $sql = "UPDATE member SET status = 'inactive' WHERE member_id IN ($in)";
        $stmt = $_db->prepare($sql);
        $stmt->execute($memberIds);

        toast_msg("toast-msg", count($memberIds) . " member(s) blocked successfully.");
    }
    elseif ($action === 'unblock') {
        $in = implode(',', array_fill(0, count($memberIds), '?'));
        $sql = "UPDATE member SET status = 'active' WHERE member_id IN ($in)";
        $stmt = $_db->prepare($sql);
        $stmt->execute($memberIds);

        toast_msg("toast-msg", count($memberIds) . " member(s) unblocked successfully.");
    }
    else {
        toast_msg("error", "Invalid action.");
    }
} catch (PDOException $e) {
    toast_msg("error", "Database error: " . $e->getMessage());
}

// Redirect back to profile page
header("Location: /profile.php");
exit;