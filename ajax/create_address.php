<?php
require_once '../includes/auth.php';
include '../functions/profileFunctions.php';
header('Content-Type: application/json');

$user_id = getUserId();
if (!isLoggedIn()) {
    echo json_encode(['success'=>false, 'error'=>'Not logged in']); exit;
}

$addr = trim($_POST['address'] ?? '');
if ($addr === '') {
    echo json_encode(['success'=>false, 'error'=>'Address empty']); exit;
}

// insert
$sql = "INSERT INTO delivery_address (member_id, address, status) VALUES (:mid, :address, 'not_selected')";
$stmt = $_db->prepare($sql);
$stmt->bindParam(':mid', $user_id, PDO::PARAM_INT);
$stmt->bindParam(':address', $addr, PDO::PARAM_STR);

if ($stmt->execute()) {
    $id = (int)$_db->lastInsertId();
    echo json_encode(['success'=>true, 'id'=>$id, 'address'=>$addr]);
} else {
    echo json_encode(['success'=>false, 'error'=>'DB error']);
}
