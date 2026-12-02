-- Additional setup for web authentication and sample unreserved rooms
USE hotel_management;

CREATE TABLE IF NOT EXISTS Users (
    User_ID INT AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(50) NOT NULL UNIQUE,
    Email VARCHAR(100) NOT NULL UNIQUE,
    Password_Hash VARCHAR(255) NOT NULL,
    Created_At DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO Room (Room_ID, Hotel_ID, Room_Number, Room_Type, Floor_Number, Capacity, Nightly_Rate, Availability_Status) VALUES
(107, 1, '202A', 'Deluxe', 2, 2, 8200.00, 'Available'),
(108, 3, '302C', 'Presidential', 3, 6, 25000.00, 'Available');
