<?php
// config.php - Database Configuration

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Change to your MySQL username
define('DB_PASS', '');           // Change to your MySQL password
define('DB_NAME', 'simple inventory system');
define('APP_NAME', 'InvenTrack');

// Create database connection
function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die('<div style="font-family:monospace;background:#1a1a2e;color:#e94560;padding:30px;text-align:center;">
            <h2>⚠ Database Connection Failed</h2>
            <p>' . $conn->connect_error . '</p>
            <p style="color:#aaa;font-size:13px;">Check your config.php settings and ensure MySQL is running.</p>
        </div>');
    }
    
    $conn->set_charset('utf8mb4');
    return $conn;
}

$test = getDB();
$result = $test->query("SELECT 1 FROM users");
if (!$result) {
    die("DB Error: " . $test->error);
}

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auth helper
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit();
    }
}

function getCurrentUser() {
    return [
        'id'       => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? '',
        'email'    => $_SESSION['email'] ?? '',
    ];
}

// Flash message helpers
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Sanitize input
function clean($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>
