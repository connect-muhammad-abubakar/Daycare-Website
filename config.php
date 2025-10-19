<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'daycare_db');

// Create database connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to utf8
    $conn->set_charset("utf8");
    
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

// Security settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS

// Upload directory
define('UPLOAD_DIR', 'uploads/');
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// Helper functions
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function check_login() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function redirect_if_not_logged_in() {
    if (!check_login()) {
        header("Location: login.php");
        exit();
    }
}

function check_role($allowed_roles) {
    if (!check_login()) {
        return false;
    }
    
    if (is_string($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    
    return in_array($_SESSION['role'], $allowed_roles);
}

function log_activity($action, $meta = null) {
    global $conn;
    
    if (!check_login()) return;
    
    $user_id = $_SESSION['user_id'];
    $meta_json = $meta ? json_encode($meta) : null;
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, meta) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $action, $meta_json);
    $stmt->execute();
    $stmt->close();
}

function upload_file($file, $allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'png']) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload error occurred'];
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_types)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }
    
    $filename = uniqid() . '_' . basename($file['name']);
    $filepath = UPLOAD_DIR . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'path' => $filepath];
    } else {
        return ['success' => false, 'message' => 'Failed to move uploaded file'];
    }
}

// Set timezone
date_default_timezone_set('America/New_York');
?>