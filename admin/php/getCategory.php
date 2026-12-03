<?php
require_once '../../includes/auth.php';
require_once '../includes/function_admin.php';

header('Content-Type: application/json');

$result = getAllCategoriesAdmin($_db);
echo json_encode($result);
?>