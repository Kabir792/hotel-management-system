<?php
// MySQLi database connection and initial Users table setup
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'hotel_management';

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed. Please ensure MySQL is running and the hotel_management database exists.'
    ]);
    exit;
}

// Create Users table if it does not exist yet
$conn->query("
    CREATE TABLE IF NOT EXISTS Users (
        User_ID INT AUTO_INCREMENT PRIMARY KEY,
        Username VARCHAR(50) NOT NULL UNIQUE,
        Email VARCHAR(100) NOT NULL UNIQUE,
        Password_Hash VARCHAR(255) NOT NULL,
        Created_At DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// Seed default admin user if table is empty
$res = $conn->query("SELECT COUNT(*) AS cnt FROM Users");
$row = $res->fetch_assoc();
if ((int)$row['cnt'] === 0) {
    $defaultHash = password_hash('Admin@123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO Users (Username, Email, Password_Hash) VALUES (?, ?, ?)");
    $u = 'admin';
    $em = 'admin@hotel.com';
    $stmt->bind_param('sss', $u, $em, $defaultHash);
    $stmt->execute();
    $stmt->close();
}

function jsonResponse(int $statusCode, array $payload): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}
