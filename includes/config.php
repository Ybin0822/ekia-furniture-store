<?php
// Load functions.php FIRST so getCookie() is available
require_once __DIR__ . '/functions.php';

// ============================================================================
// DB Configurations
// ============================================================================

// Global PDO object
try {
    $_db = new PDO(
        'mysql:dbname=ekia_db;host=localhost;port:3306',
        'root',
        '',
        [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ]
    );
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}

// $conn = null;

// ============================================================================
// Timezone Setting
// ============================================================================
date_default_timezone_set('Asia/Kuala_Lumpur');

// ============================================================================
// Theme Setting
// ============================================================================
$theme = getCookie('theme') ?? 'light';

// if theme is neither dark nor light, although less chance
if (!in_array($theme, ['light', 'dark'])) {
    $theme = 'light';
}

// ============================================================================
// Other Configurations
// ============================================================================
// session_start();
// Constants