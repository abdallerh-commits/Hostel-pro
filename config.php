<?php
/**
 * HOSTEL PRO - Core Configuration & Security Engine
 * Production-Ready | CSRF Protected | PDO Secure
 */
session_start();
date_default_timezone_set('Africa/Lagos');

// ==================== DATABASE CONFIGURATION ====================
define('DB_HOST', 'localhost');
define('DB_NAME', 'hostel_pro');
define('DB_USER', 'root');
define('DB_PASS', '');
define('UPLOAD_DIR', __DIR__ . '/uploads');

// Create uploads directory if not exists
if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);

// ==================== PDO CONNECTION ====================
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// ==================== CSRF TOKEN MANAGEMENT ====================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ==================== HELPER FUNCTIONS ====================

function esc($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function verify_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
}

function isStudent() {
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'student';
}

function requireAuth($role = null) {
    if (!isLoggedIn()) {
        header("Location: index.php");
        exit;
    }
    if ($role && $_SESSION['role'] !== $role) {
        header("Location: dashboard.php");
        exit;
    }
}

function jsonResponse($success, $message, $data = []) {
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

function sendNotification($pdo, $user_id, $title, $message) {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
    return $stmt->execute([$user_id, $title, $message]);
}

function logActivity($pdo, $user_id, $action, $details = null, $admin_id = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, admin_id, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$user_id, $admin_id, $action, $details, $ip]);
}

function isApplicationsOpen($pdo) {
    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'applications_open'");
    $open = $stmt->fetchColumn();
    if ($open != '1') return false;
    
    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'application_deadline'");
    $deadline = $stmt->fetchColumn();
    if ($deadline && strtotime($deadline) < time()) return false;
    
    return true;
}

function getCurrentSession($pdo) {
    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'current_session'");
    return $stmt->fetchColumn() ?: '2025/2026';
}

function sendMail($to, $subject, $body) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Hostel Pro <noreply@hostelpro.com>" . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    return mail($to, $subject, $body, $headers);
}
?>