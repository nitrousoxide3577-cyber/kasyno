<?php
require 'config.php';

$data = json_decode(file_get_contents('php://input'), true);

// Validate input presence
if (!$data || !isset($data['username']) || !isset($data['email']) || !isset($data['password'])) {
    sendResponse(false, null, 'Missing required fields: username, email, password', 400);
}

// Validate username
$usernameValidation = validateUsername($data['username']);
if (!$usernameValidation['valid']) {
    sendResponse(false, null, $usernameValidation['error'], 400);
}
$username = $usernameValidation['value'];

// Validate email
$emailValidation = validateEmail($data['email']);
if (!$emailValidation['valid']) {
    sendResponse(false, null, $emailValidation['error'], 400);
}
$email = $emailValidation['value'];

// Validate password
$passwordValidation = validatePassword($data['password']);
if (!$passwordValidation['valid']) {
    sendResponse(false, null, $passwordValidation['error'], 400);
}
$password = password_hash($passwordValidation['value'], PASSWORD_DEFAULT);

// Check if username or email already exists
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}
$stmt->bind_param("ss", $username, $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    sendResponse(false, null, 'Username or email already exists', 409);
}
$stmt->close();

// Insert new user with starting balance
$stmt = $conn->prepare("INSERT INTO users (username, email, password, balance, role) VALUES (?, ?, ?, 100, 'user')");
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}
$stmt->bind_param("sss", $username, $email, $password);

if ($stmt->execute()) {
    sendResponse(true, ['message' => 'Registration successful. Please log in.']);
} else {
    sendResponse(false, null, 'Registration failed', 500);
}

$stmt->close();
$conn->close();
