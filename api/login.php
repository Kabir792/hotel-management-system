<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['success' => false, 'error' => 'Method not allowed']);
}

$data = getJsonBody();
$usernameOrEmail = trim($data['usernameOrEmail'] ?? '');
$password = $data['password'] ?? '';

if ($usernameOrEmail === '' || $password === '') {
    jsonResponse(400, ['success' => false, 'error' => 'Username/Email and Password are required.']);
}

$emailLower = strtolower($usernameOrEmail);
$stmt = $conn->prepare("SELECT User_ID, Username, Email, Password_Hash FROM Users WHERE Username = ? OR Email = ? LIMIT 1");
$stmt->bind_param('ss', $usernameOrEmail, $emailLower);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user['Password_Hash'])) {
    jsonResponse(401, ['success' => false, 'error' => 'Invalid username/email or password.']);
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'id' => (int)$user['User_ID'],
    'username' => $user['Username'],
    'email' => $user['Email']
];

jsonResponse(200, [
    'success' => true,
    'message' => 'Login successful!',
    'user' => $_SESSION['user']
]);
