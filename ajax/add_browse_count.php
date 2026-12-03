<?php
require_once '../includes/auth.php';
include '../functions/profileFunctions.php';

$user_id = getUserId();

header("Content-Type: application/json");

$data = json_decode(file_get_contents("php://input"), true);
$member_id = (int)($data['member_id'] ?? 0);
$product_id = (int)($data['product_id'] ?? 0);

if (!$member_id) {
    echo json_encode(["error" => "No member ID"]);
    exit;
}
if (!$product_id) {
    echo json_encode(["error" => "No product ID"]);
    exit;
}

recordBrowsedItem($_db, $member_id, $product_id);

echo json_encode(["success" => true]);
