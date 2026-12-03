<?php
require_once '../includes/auth.php';
include '../functions/profileFunctions.php';
header('Content-Type: application/json');

$user_id = getUserId();
if (!isLoggedIn()) {
    echo json_encode(['success'=>false, 'error'=>'Not logged in']); exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    echo json_encode(['success'=>false, 'error'=>'Invalid id']); exit;
}

// ensure the address belongs to user
$sql = "SELECT member_id FROM delivery_address WHERE delivery_addr_id = :id LIMIT 1";
$stmt = $_db->prepare($sql);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_OBJ);
if (!$row || $row->member_id != $user_id) {
    echo json_encode(['success'=>false, 'error'=>'Not authorized']); exit;
}

// delete
$sql = "DELETE FROM delivery_address WHERE delivery_addr_id = :id";
$stmt = $_db->prepare($sql);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);

if ($stmt->execute()) {
    echo json_encode(['success'=>true]);
} else {
    echo json_encode(['success'=>false, 'error'=>'DB error']);
}
