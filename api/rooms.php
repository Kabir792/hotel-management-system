<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user'])) {
    jsonResponse(401, ['success' => false, 'error' => 'Please log in to manage room records.']);
}

$method = $_SERVER['REQUEST_METHOD'];

// Fetch rooms, hotel branches, and summary statistics
if ($method === 'GET') {
    $q = trim($_GET['q'] ?? '');
    $status = trim($_GET['status'] ?? '');

    $sql = "
        SELECT r.Room_ID, r.Hotel_ID, h.Hotel_Name, h.City, r.Room_Number, r.Room_Type,
               r.Floor_Number, r.Capacity, r.Nightly_Rate, r.Availability_Status
        FROM Room r
        JOIN Hotel h ON r.Hotel_ID = h.Hotel_ID
        WHERE 1=1
    ";
    $types = '';
    $params = [];

    if ($q !== '') {
        $sql .= " AND (r.Room_Number LIKE ? OR r.Room_Type LIKE ? OR h.Hotel_Name LIKE ?)";
        $like = '%' . $q . '%';
        $types .= 'sss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if ($status !== '' && $status !== 'All') {
        $sql .= " AND r.Availability_Status = ?";
        $types .= 's';
        $params[] = $status;
    }

    $sql .= " ORDER BY r.Room_ID ASC";

    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();

    $rooms = [];
    while ($row = $res->fetch_assoc()) {
        $rooms[] = [
            'room_id' => (int)$row['Room_ID'],
            'hotel_id' => (int)$row['Hotel_ID'],
            'hotel_name' => $row['Hotel_Name'],
            'city' => $row['City'],
            'room_number' => $row['Room_Number'],
            'room_type' => $row['Room_Type'],
            'floor_number' => (int)$row['Floor_Number'],
            'capacity' => (int)$row['Capacity'],
            'nightly_rate' => (float)$row['Nightly_Rate'],
            'availability_status' => $row['Availability_Status']
        ];
    }
    $stmt->close();

    $hotels = [];
    $hRes = $conn->query("SELECT Hotel_ID, Hotel_Name, City FROM Hotel ORDER BY Hotel_ID ASC");
    while ($h = $hRes->fetch_assoc()) {
        $hotels[] = [
            'hotel_id' => (int)$h['Hotel_ID'],
            'hotel_name' => $h['Hotel_Name'],
            'city' => $h['City']
        ];
    }

    $statRes = $conn->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN Availability_Status = 'Available' THEN 1 ELSE 0 END) AS available_cnt,
            SUM(CASE WHEN Availability_Status IN ('Occupied', 'Unavailable') THEN 1 ELSE 0 END) AS occupied_cnt,
            SUM(CASE WHEN Availability_Status = 'Maintenance' THEN 1 ELSE 0 END) AS maintenance_cnt,
            COALESCE(AVG(Nightly_Rate), 0) AS avg_rate
        FROM Room
    ");
    $sRow = $statRes->fetch_assoc();

    jsonResponse(200, [
        'success' => true,
        'rooms' => $rooms,
        'hotels' => $hotels,
        'stats' => [
            'total' => (int)$sRow['total'],
            'available' => (int)$sRow['available_cnt'],
            'occupied' => (int)$sRow['occupied_cnt'],
            'maintenance' => (int)$sRow['maintenance_cnt'],
            'avgRate' => (float)$sRow['avg_rate']
        ]
    ]);
}

// Create a new room
if ($method === 'POST') {
    $data = getJsonBody();
    $hotelId = (int)($data['hotel_id'] ?? 1);
    $roomNumber = strtoupper(trim($data['room_number'] ?? ''));
    $roomType = trim($data['room_type'] ?? '');
    $floorNumber = isset($data['floor_number']) ? (int)$data['floor_number'] : null;
    $capacity = isset($data['capacity']) ? (int)$data['capacity'] : null;
    $nightlyRate = isset($data['nightly_rate']) ? (float)$data['nightly_rate'] : null;
    $status = trim($data['availability_status'] ?? 'Available');

    if ($roomNumber === '' || $roomType === '' || $floorNumber === null || $capacity === null || $nightlyRate === null) {
        jsonResponse(400, ['success' => false, 'error' => 'Please fill in all required room details.']);
    }

    $idRes = $conn->query("SELECT COALESCE(MAX(Room_ID), 100) + 1 AS next_id FROM Room");
    $nextId = (int)$idRes->fetch_assoc()['next_id'];

    try {
        $stmt = $conn->prepare("
            INSERT INTO Room (Room_ID, Hotel_ID, Room_Number, Room_Type, Floor_Number, Capacity, Nightly_Rate, Availability_Status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('iissiids', $nextId, $hotelId, $roomNumber, $roomType, $floorNumber, $capacity, $nightlyRate, $status);
        $stmt->execute();
        $stmt->close();

        jsonResponse(201, [
            'success' => true,
            'message' => "Room $roomNumber added successfully!",
            'room_id' => $nextId
        ]);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            jsonResponse(409, ['success' => false, 'error' => "Room $roomNumber already exists in this hotel branch."]);
        }
        jsonResponse(500, ['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
}

// Update an existing room
if ($method === 'PUT') {
    $roomId = (int)($_GET['id'] ?? 0);
    if ($roomId <= 0) {
        jsonResponse(400, ['success' => false, 'error' => 'Valid Room ID is required.']);
    }

    $data = getJsonBody();
    $hotelId = (int)($data['hotel_id'] ?? 1);
    $roomNumber = strtoupper(trim($data['room_number'] ?? ''));
    $roomType = trim($data['room_type'] ?? '');
    $floorNumber = (int)($data['floor_number'] ?? 1);
    $capacity = (int)($data['capacity'] ?? 1);
    $nightlyRate = (float)($data['nightly_rate'] ?? 0);
    $status = trim($data['availability_status'] ?? 'Available');

    try {
        $stmt = $conn->prepare("
            UPDATE Room
            SET Hotel_ID = ?, Room_Number = ?, Room_Type = ?, Floor_Number = ?,
                Capacity = ?, Nightly_Rate = ?, Availability_Status = ?
            WHERE Room_ID = ?
        ");
        $stmt->bind_param('issiidsi', $hotelId, $roomNumber, $roomType, $floorNumber, $capacity, $nightlyRate, $status, $roomId);
        $stmt->execute();
        $stmt->close();

        jsonResponse(200, ['success' => true, 'message' => "Room $roomNumber updated successfully!"]);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            jsonResponse(409, ['success' => false, 'error' => "Room number $roomNumber is already used in this hotel branch."]);
        }
        jsonResponse(500, ['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
}

// Quick status update
if ($method === 'PATCH') {
    $roomId = (int)($_GET['id'] ?? 0);
    $data = getJsonBody();
    $status = trim($data['availability_status'] ?? '');

    if ($roomId <= 0 || $status === '') {
        jsonResponse(400, ['success' => false, 'error' => 'Room ID and Availability Status are required.']);
    }

    $stmt = $conn->prepare("UPDATE Room SET Availability_Status = ? WHERE Room_ID = ?");
    $stmt->bind_param('si', $status, $roomId);
    $stmt->execute();
    $stmt->close();

    jsonResponse(200, ['success' => true, 'message' => "Room #$roomId marked as $status!"]);
}

// Delete a room
if ($method === 'DELETE') {
    $roomId = (int)($_GET['id'] ?? 0);
    if ($roomId <= 0) {
        jsonResponse(400, ['success' => false, 'error' => 'Valid Room ID is required.']);
    }

    try {
        $stmt = $conn->prepare("DELETE FROM Room WHERE Room_ID = ?");
        $stmt->bind_param('i', $roomId);
        $stmt->execute();
        if ($stmt->affected_rows === 0) {
            $stmt->close();
            jsonResponse(404, ['success' => false, 'error' => 'Room not found.']);
        }
        $stmt->close();

        jsonResponse(200, ['success' => true, 'message' => "Room #$roomId deleted permanently."]);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1451) {
            jsonResponse(409, [
                'success' => false,
                'error' => "Cannot delete Room #$roomId because it is linked to an existing guest reservation."
            ]);
        }
        jsonResponse(500, ['success' => false, 'error' => 'Failed to delete room: ' . $e->getMessage()]);
    }
}

jsonResponse(405, ['success' => false, 'error' => 'Method not supported.']);
