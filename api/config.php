<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database connection
// Use env vars on hosting when available; fallback to local defaults.
$dbHost = getenv('DB_HOST') ?: 'sql201.infinityfree.com';
$dbUser = getenv('DB_USER') ?: 'if0_41487300';
$dbPass = getenv('DB_PASS') ?: 'ZTXabhBEDAKWM';
$dbName = getenv('DB_NAME') ?: 'if0_41487300_kasyno';

mysqli_report(MYSQLI_REPORT_OFF);

if (!class_exists('mysqli')) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed. Check DB_HOST/DB_USER/DB_PASS/DB_NAME.']);
    exit();
}

$conn = @new mysqli($dbHost, $dbUser, $dbPass, $dbName);

if (!$conn || $conn->connect_errno) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed. Check DB_HOST/DB_USER/DB_PASS/DB_NAME.']);
    exit();
}

session_start();

// ==================== RESPONSE HELPER ====================
function sendResponse($success, $data = null, $error = null, $statusCode = 200) {
    http_response_code($statusCode);
    $response = ['success' => $success];
    if ($data) $response['data'] = $data;
    if ($error) $response['error'] = $error;
    echo json_encode($response);
    exit();
}

// ==================== AUTHENTICATION ====================
function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    global $conn;

    if (!isAuthenticated()) {
        return false;
    }

    // Fast path for valid admin session.
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        return true;
    }

    // Resolve role from DB when session role is missing or stale.
    $userId = getCurrentUserId();
    if (!$userId) {
        return false;
    }

    $userId = (int)$userId;
    $result = $conn->query("SELECT role FROM users WHERE id = {$userId} LIMIT 1");
    $row = $result ? $result->fetch_assoc() : null;

    if (!$row || !array_key_exists('role', $row)) {
        return false;
    }

    // Cache for next requests.
    $_SESSION['role'] = $row['role'];
    return $_SESSION['role'] === 'admin';
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// ==================== INPUT VALIDATION ====================
function validateString($value, $minLength = 1, $maxLength = 255, $fieldName = 'field') {
    if (!is_string($value)) {
        return ['valid' => false, 'error' => "$fieldName must be a string"];
    }
    $value = trim($value);
    if (strlen($value) < $minLength) {
        return ['valid' => false, 'error' => "$fieldName must be at least $minLength characters"];
    }
    if (strlen($value) > $maxLength) {
        return ['valid' => false, 'error' => "$fieldName must not exceed $maxLength characters"];
    }
    return ['valid' => true, 'value' => $value];
}

function validateEmail($email) {
    if (!is_string($email)) {
        return ['valid' => false, 'error' => 'Email must be a string'];
    }
    $email = trim($email);
    if (strlen($email) > 100) {
        return ['valid' => false, 'error' => 'Email must not exceed 100 characters'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['valid' => false, 'error' => 'Invalid email format'];
    }
    return ['valid' => true, 'value' => $email];
}

function validatePassword($password, $minLength = 6, $maxLength = 255) {
    $validation = validateString($password, $minLength, $maxLength, 'Password');
    if (!$validation['valid']) {
        return $validation;
    }
    // Password must contain at least one letter and one number
    if (!preg_match('/[a-zA-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return ['valid' => false, 'error' => 'Password must contain letters and numbers'];
    }
    return ['valid' => true, 'value' => $validation['value']];
}

function validateUsername($username) {
    $validation = validateString($username, 3, 50, 'Username');
    if (!$validation['valid']) {
        return $validation;
    }
    // Username: alphanumeric and underscore only
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $validation['value'])) {
        return ['valid' => false, 'error' => 'Username can only contain letters, numbers, and underscores'];
    }
    return ['valid' => true, 'value' => $validation['value']];
}

function validateAmount($value, $fieldName = 'Amount', $allowNegative = true) {
    if (!is_numeric($value)) {
        return ['valid' => false, 'error' => "$fieldName must be numeric"];
    }
    $amount = floatval($value);
    if (!$allowNegative && $amount < 0) {
        return ['valid' => false, 'error' => "$fieldName cannot be negative"];
    }
    if (abs($amount) > 999999.99) {
        return ['valid' => false, 'error' => "$fieldName is too large"];
    }
    return ['valid' => true, 'value' => $amount];
}

function validateInteger($value, $fieldName = 'ID') {
    if (!is_numeric($value)) {
        return ['valid' => false, 'error' => "$fieldName must be an integer"];
    }
    $int = intval($value);
    if ($int < 1) {
        return ['valid' => false, 'error' => "$fieldName must be greater than 0"];
    }
    return ['valid' => true, 'value' => $int];
}

// ==================== CSRF TOKEN ====================
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function getCSRFToken() {
    return $_SESSION['csrf_token'] ?? null;
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ==================== RATE LIMITING ====================
function checkRateLimit($action, $maxAttempts = 5, $timeWindow = 300) {
    $key = "ratelimit_" . $action . "_" . $_SERVER['REMOTE_ADDR'];
    $file = sys_get_temp_dir() . "/" . md5($key) . ".txt";
    
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        $now = time();
        
        // Clean old attempts
        $data['attempts'] = array_filter($data['attempts'], function($time) use ($now, $timeWindow) {
            return ($now - $time) < $timeWindow;
        });
        
        if (count($data['attempts']) >= $maxAttempts) {
            return false;
        }
        
        $data['attempts'][] = $now;
        file_put_contents($file, json_encode($data));
    } else {
        $data = ['attempts' => [time()]];
        file_put_contents($file, json_encode($data));
    }
    
    return true;
}
?>
