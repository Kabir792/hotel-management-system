<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['success' => false, 'error' => 'Method not allowed']);
}

$data = getJsonBody();
$username = trim($data['username'] ?? '');
$email = strtolower(trim($data['email'] ?? ''));
$password = $data['password'] ?? '';

if ($username === '' || $email === '' || $password === '') {
    jsonResponse(400, ['success' => false, 'error' => 'All fields are required.']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(400, ['success' => false, 'error' => 'Please enter a valid email address.']);
}

if (strlen($password) < 6) {
    jsonResponse(400, ['success' => false, 'error' => 'Password must be at least 6 characters.']);
}

// Check duplicate username or email
$check = $conn->prepare("SELECT User_ID FROM Users WHERE Username = ? OR Email = ?");
$check->bind_param('ss', $username, $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    $check->close();
    jsonResponse(409, ['success' => false, 'error' => 'Username or email already exists.']);
}
$check->close();

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO Users (Username, Email, Password_Hash) VALUES (?, ?, ?)");
$stmt->bind_param('sss', $username, $email, $passwordHash);

if ($stmt->execute()) {
    $stmt->close();
    jsonResponse(201, ['success' => true, 'message' => 'Account registered successfully! You can now sign in.']);
} else {
    $stmt->close();
    jsonResponse(500, ['success' => false, 'error' => 'Registration failed. Please try again.']);
}
