<?php
require 'config.php';

// Rate limit login attempts
if (!checkRateLimit('login', 5, 300)) {
    sendResponse(false, null, 'Too many login attempts. Please try again later.', 429);
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['username']) || !isset($data['password'])) {
    sendResponse(false, null, 'Missing username or password', 400);
}

// Validate username format
$usernameValidation = validateString($data['username'], 1, 50, 'Username');
if (!$usernameValidation['valid']) {
    sendResponse(false, null, $usernameValidation['error'], 400);
}
$username = $usernameValidation['value'];

// Validate password format
$passwordValidation = validateString($data['password'], 1, 255, 'Password');
if (!$passwordValidation['valid']) {
    sendResponse(false, null, $passwordValidation['error'], 400);
}
$password = $passwordValidation['value'];

// Query user with prepared statement
$stmt = $conn->prepare("SELECT id, username, email, password, role, balance FROM users WHERE username = ?");
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->bind_result($id, $dbUsername, $dbEmail, $dbPassword, $dbRole, $dbBalance);
    $stmt->fetch();

    if (password_verify($password, $dbPassword)) {
        // Login successful - set session
        $_SESSION['user_id'] = $id;
        $_SESSION['username'] = $dbUsername;
        $_SESSION['role'] = $dbRole;
        $_SESSION['balance'] = $dbBalance;
        $_SESSION['login_time'] = time();

        sendResponse(true, [
            'user_id' => $id,
            'username' => $dbUsername,
            'email' => $dbEmail,
            'role' => $dbRole,
            'balance' => (float)$dbBalance
        ]);
    } else {
        sendResponse(false, null, 'Invalid credentials', 401);
    }
} else {
    sendResponse(false, null, 'Invalid credentials', 401);
}

$stmt->close();
$conn->close();
