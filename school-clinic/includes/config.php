<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'school_clinic');

// Create connection with error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Connection failed: " . $e->getMessage());
}

// Set timezone
date_default_timezone_set('Asia/Manila');

// Site configuration
define('SITE_NAME', 'School Clinic Management System');
define('SITE_URL', 'http://localhost/school-clinic/');
define('SITE_EMAIL', 'clinic@school.edu');

// File upload configuration
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/school-clinic/assets/uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Create upload directory if it doesn't exist
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0777, true);
}

// Error reporting for development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to sanitize input data
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(trim($data)));
}

// Function to redirect with message
function redirect($url, $message = null, $type = 'success') {
    if ($message) {
        $_SESSION[$type] = $message;
    }
    header("Location: $url");
    exit();
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to check user role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] == $role;
}

// Function to get current user ID
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Function to format date
function formatDate($date, $format = 'F j, Y') {
    return date($format, strtotime($date));
}

// Function to format time
function formatTime($time, $format = 'g:i A') {
    return date($format, strtotime($time));
}

// Function to generate random string
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length));
}
?>