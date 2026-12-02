-- HOTEL MANAGEMENT DATABASE SYSTEM

DROP DATABASE IF EXISTS hotel_management;
CREATE DATABASE hotel_management;
USE hotel_management;

-- 1. HOTEL TABLE
CREATE TABLE Hotel (
    Hotel_ID INT PRIMARY KEY,
    Hotel_Name VARCHAR(100) NOT NULL,
    Address VARCHAR(255) NOT NULL,
    City VARCHAR(80) NOT NULL,
    Contact_Number VARCHAR(20) NOT NULL,
    Star_Rating INT NOT NULL,
    CONSTRAINT chk_hotel_star_rating CHECK (Star_Rating BETWEEN 1 AND 5)
);

-- 2. ROOM TABLE
CREATE TABLE Room (
    Room_ID INT PRIMARY KEY,
    Hotel_ID INT NOT NULL,
    Room_Number VARCHAR(10) NOT NULL,
    Room_Type VARCHAR(30) NOT NULL,
    Floor_Number INT NOT NULL,
    Capacity INT NOT NULL,
    Nightly_Rate DECIMAL(10,2) NOT NULL,
    Availability_Status VARCHAR(20) NOT NULL DEFAULT 'Available',
    CONSTRAINT uq_hotel_room_number UNIQUE (Hotel_ID, Room_Number),
    CONSTRAINT chk_room_capacity CHECK (Capacity > 0),
    CONSTRAINT chk_room_rate CHECK (Nightly_Rate >= 0),
    CONSTRAINT fk_room_hotel FOREIGN KEY (Hotel_ID)
        REFERENCES Hotel(Hotel_ID)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- 3. GUEST TABLE
CREATE TABLE Guest (
    Guest_ID INT PRIMARY KEY,
    Full_Name VARCHAR(100) NOT NULL,
    Phone_Number VARCHAR(20) NOT NULL,
    Email VARCHAR(100) UNIQUE NOT NULL,
    Address VARCHAR(255) NOT NULL,
    Nationality VARCHAR(50) NOT NULL,
    Identification_Number VARCHAR(50) UNIQUE NOT NULL
);

-- 4. EMPLOYEE TABLE
CREATE TABLE Employee (
    Employee_ID INT PRIMARY KEY,
    Hotel_ID INT NOT NULL,
    Full_Name VARCHAR(100) NOT NULL,
    Designation VARCHAR(50) NOT NULL,
    Salary DECIMAL(10,2) NOT NULL,
    Joining_Date DATE NOT NULL,
    Employment_Status VARCHAR(20) NOT NULL DEFAULT 'Active',
    CONSTRAINT chk_employee_salary CHECK (Salary >= 0),
    CONSTRAINT fk_employee_hotel FOREIGN KEY (Hotel_ID)
        REFERENCES Hotel(Hotel_ID)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- 5. RESERVATION TABLE
CREATE TABLE Reservation (
    Reservation_ID INT PRIMARY KEY,
    Guest_ID INT NOT NULL,
    Room_ID INT NOT NULL,
    Employee_ID INT NULL,
    Booking_Date DATE NOT NULL,
    Check_In_Date DATE NOT NULL,
    Check_Out_Date DATE NOT NULL,
    Reservation_Status VARCHAR(20) NOT NULL DEFAULT 'Confirmed',
    Number_of_Guests INT NOT NULL,
    CONSTRAINT chk_reservation_dates CHECK (Check_Out_Date >= Check_In_Date),
    CONSTRAINT chk_reservation_guests CHECK (Number_of_Guests > 0),
    CONSTRAINT fk_reservation_guest FOREIGN KEY (Guest_ID)
        REFERENCES Guest(Guest_ID)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_reservation_room FOREIGN KEY (Room_ID)
        REFERENCES Room(Room_ID)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_reservation_employee FOREIGN KEY (Employee_ID)
        REFERENCES Employee(Employee_ID)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

-- 6. SERVICE_RECORD TABLE (WEAK ENTITY)
CREATE TABLE Service_Record (
    Reservation_ID INT NOT NULL,
    Service_No INT NOT NULL,
    Service_Type VARCHAR(50) NOT NULL,
    Service_Date DATETIME NOT NULL,
    Quantity DECIMAL(8,2) NOT NULL,
    Charge DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (Reservation_ID, Service_No),
    CONSTRAINT chk_service_qty CHECK (Quantity > 0),
    CONSTRAINT chk_service_charge CHECK (Charge >= 0),
    CONSTRAINT fk_service_reservation FOREIGN KEY (Reservation_ID)
        REFERENCES Reservation(Reservation_ID)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- 7. BILL TABLE
CREATE TABLE Bill (
    Bill_ID INT PRIMARY KEY,
    Reservation_ID INT UNIQUE NOT NULL,
    Total_Amount DECIMAL(10,2) NOT NULL,
    Taxes DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    Discounts DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    Final_Amount DECIMAL(10,2) NOT NULL, -- Maintained by Trigger b
    Payment_Method VARCHAR(30) NOT NULL,
    Payment_Status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    CONSTRAINT fk_bill_reservation FOREIGN KEY (Reservation_ID)
        REFERENCES Reservation(Reservation_ID)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- SAMPLE DATA INSERTION
INSERT INTO Hotel VALUES
(1, 'Grand Hotel', 'Road 11, Banani', 'Dhaka', '01711111111', 5),
(2, 'City Inn', 'Agrabad Commercial Area', 'Chattogram', '01722222222', 4),
(3, 'Sea View Hotel', 'Marine Drive Road', 'Coxs Bazar', '01733333333', 5);

INSERT INTO Room VALUES
(101, 1, '101A', 'Standard', 1, 2, 4500.00, 'Available'),
(102, 1, '102A', 'Deluxe', 1, 2, 7500.00, 'Unavailable'),
(103, 1, '201A', 'Suite', 2, 4, 12000.00, 'Available'),
(104, 2, '104B', 'Standard', 1, 2, 3500.00, 'Available'),
(105, 2, '105B', 'Deluxe', 1, 3, 4800.00, 'Unavailable'),
(106, 3, '301C', 'Executive Suite', 3, 4, 15000.00, 'Available');

INSERT INTO Guest VALUES
(1001, 'Rahim Ahmed', '01811111111', 'rahim@gmail.com', 'Dhanmondi, Dhaka', 'Bangladeshi', 'NID1990123456'),
(1002, 'Masud Rana', '01822222222', 'rana@gmail.com', 'Uttara, Dhaka', 'Bangladeshi', 'NID1992654321'),
(1003, 'Nila Sultana', '01833333333', 'nila@gmail.com', 'Nasirabad, Chattogram', 'Bangladeshi', 'NID1995789012'),
(1004, 'Kamal Rana', '01844444444', 'kamal.rana@gmail.com', 'Mirpur, Dhaka', 'Bangladeshi', 'NID1988456123');

INSERT INTO Employee VALUES
(201, 1, 'Hasan Ali', 'Hotel Manager', 85000.00, '2020-01-15', 'Active'),
(202, 1, 'Nabila Islam', 'Receptionist', 35000.00, '2022-03-10', 'Active'),
(203, 2, 'Imran Hossain', 'Front Desk Supervisor', 55000.00, '2021-06-01', 'Active'),
(204, 3, 'Tania Akter', 'Housekeeping Staff', 28000.00, '2023-08-20', 'Active');

INSERT INTO Reservation VALUES
(5001, 1001, 102, 202, '2026-06-01', '2026-06-05', '2026-06-08', 'Checked-In', 2),
(5002, 1002, 105, 203, '2026-06-02', '2026-06-10', '2026-06-12', 'Confirmed', 2),
(5003, 1003, 101, 202, '2026-05-15', '2026-05-20', '2026-05-22', 'Completed', 1),
(5004, 1004, 106, 201, '2026-06-04', '2026-06-15', '2026-06-18', 'Confirmed', 3);

INSERT INTO Service_Record VALUES
(5001, 1, 'Laundry', '2026-06-06 10:30:00', 2.00, 600.00),
(5001, 2, 'Spa', '2026-06-06 16:00:00', 1.00, 2500.00),
(5002, 1, 'Transportation', '2026-06-10 14:00:00', 1.00, 1500.00),
(5003, 1, 'Room Service', '2026-05-21 20:00:00', 2.00, 1200.00);

INSERT INTO Bill VALUES
(9001, 5001, 25600.00, 2560.00, 1000.00, 27160.00, 'Credit Card', 'Paid'),
(9002, 5002, 11100.00, 1110.00, 500.00, 11710.00, 'Mobile Banking', 'Pending'),
(9003, 5003, 10200.00, 1020.00, 0.00, 11220.00, 'Cash', 'Paid'),
(9004, 5004, 45000.00, 4500.00, 2000.00, 47500.00, 'Online Payment', 'Paid');

-- SQL QUERIES (a - j)

-- a. Show guest name, phone number, and nationality for all guests.
SELECT Full_Name AS Guest_Name, Phone_Number, Nationality
FROM Guest;

-- b. Display employee name, designation, and salary for all employees.
SELECT Full_Name AS Employee_Name, Designation, Salary
FROM Employee;

-- c. Find guests whose names contain "Rana" and show their phone numbers.
SELECT Full_Name AS Guest_Name, Phone_Number
FROM Guest
WHERE Full_Name LIKE '%Rana%';

-- d. Show reservation ID, guest name, room number, and check-in date for all reservations.
SELECT R.Reservation_ID, G.Full_Name AS Guest_Name, RM.Room_Number, R.Check_In_Date
FROM Reservation R
JOIN Guest G ON R.Guest_ID = G.Guest_ID
JOIN Room RM ON R.Room_ID = RM.Room_ID;

-- e. Find employees whose salary is greater than the average salary of all employees.
SELECT Employee_ID, Full_Name AS Employee_Name, Designation, Salary
FROM Employee
WHERE Salary > (SELECT AVG(Salary) FROM Employee);

-- f. Display the total number of rooms available in each hotel branch.
SELECT H.Hotel_ID, H.Hotel_Name, COUNT(R.Room_ID) AS Available_Rooms
FROM Hotel H
LEFT JOIN Room R
    ON H.Hotel_ID = R.Hotel_ID
   AND R.Availability_Status = 'Available'
GROUP BY H.Hotel_ID, H.Hotel_Name;

-- g. Find hotel branches where the average room rate is greater than 5,000.
SELECT H.Hotel_ID, H.Hotel_Name, AVG(R.Nightly_Rate) AS Average_Room_Rate
FROM Hotel H
JOIN Room R ON H.Hotel_ID = R.Hotel_ID
GROUP BY H.Hotel_ID, H.Hotel_Name
HAVING AVG(R.Nightly_Rate) > 5000;

-- h. Show room number, room type, and nightly rate for all rooms.
SELECT Room_Number, Room_Type, Nightly_Rate
FROM Room;

-- i. Display guest name and check-in date for all active reservations.
SELECT G.Full_Name AS Guest_Name, R.Check_In_Date, R.Reservation_Status
FROM Reservation R
JOIN Guest G ON R.Guest_ID = G.Guest_ID
WHERE R.Reservation_Status IN ('Confirmed', 'Checked-In');

-- j. Find the total bill amount generated by each guest.
SELECT G.Guest_ID, G.Full_Name AS Guest_Name,
       COALESCE(SUM(B.Final_Amount), 0.00) AS Total_Bill_Amount
FROM Guest G
LEFT JOIN Reservation R ON G.Guest_ID = R.Guest_ID
LEFT JOIN Bill B ON R.Reservation_ID = B.Reservation_ID
GROUP BY G.Guest_ID, G.Full_Name;

-- SQL TRIGGERS (a - c)

-- a. Automatically check room availability before inserting a reservation.
DELIMITER $$

CREATE TRIGGER trg_check_room_availability
BEFORE INSERT ON Reservation
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM Room
        WHERE Room_ID = NEW.Room_ID
          AND Availability_Status <> 'Available'
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Room is already unavailable for reservation';
    END IF;
END$$

DELIMITER ;

-- Sample INSERT statement (Room 102 is Unavailable, so trigger prevents insert):
-- INSERT INTO Reservation VALUES (5005, 1001, 102, 202, '2026-06-20', '2026-06-22', '2026-06-24', 'Confirmed', 2);

-- b. Recalculate Final_Amount before updating a bill record.
DELIMITER $$

CREATE TRIGGER trg_calculate_final_bill
BEFORE UPDATE ON Bill
FOR EACH ROW
BEGIN
    SET NEW.Final_Amount = NEW.Total_Amount + NEW.Taxes - NEW.Discounts;
END$$

DELIMITER ;

-- Sample UPDATE statement:
-- UPDATE Bill
-- SET Total_Amount = 12000.00,
--     Taxes = 1200.00,
--     Discounts = 500.00
-- WHERE Bill_ID = 9002;

-- c. Store deleted reservation information in Reservation_Log table.
CREATE TABLE Reservation_Log (
    Log_ID INT AUTO_INCREMENT PRIMARY KEY,
    Reservation_ID INT,
    Guest_ID INT,
    Room_ID INT,
    Employee_ID INT,
    Booking_Date DATE,
    Check_In_Date DATE,
    Check_Out_Date DATE,
    Reservation_Status VARCHAR(20),
    Number_of_Guests INT,
    Deleted_At DATETIME
);

DELIMITER $$

CREATE TRIGGER trg_log_deleted_reservation
BEFORE DELETE ON Reservation
FOR EACH ROW
BEGIN
    INSERT INTO Reservation_Log (
        Reservation_ID,
        Guest_ID,
        Room_ID,
        Employee_ID,
        Booking_Date,
        Check_In_Date,
        Check_Out_Date,
        Reservation_Status,
        Number_of_Guests,
        Deleted_At
    )
    VALUES (
        OLD.Reservation_ID,
        OLD.Guest_ID,
        OLD.Room_ID,
        OLD.Employee_ID,
        OLD.Booking_Date,
        OLD.Check_In_Date,
        OLD.Check_Out_Date,
        OLD.Reservation_Status,
        OLD.Number_of_Guests,
        NOW()
    );
END$$

DELIMITER ;

-- Sample DELETE statement:
-- DELETE FROM Reservation WHERE Reservation_ID = 5004;

-- USER ACCESS CONTROL (MySQL)
CREATE USER IF NOT EXISTS 'hotel_admin'@'localhost' IDENTIFIED BY 'Admin@123';
CREATE USER IF NOT EXISTS 'hotel_receptionist'@'localhost' IDENTIFIED BY 'Recept@123';

-- Grant full privileges to hotel_admin on hotel_management
GRANT ALL PRIVILEGES ON hotel_management.* TO 'hotel_admin'@'localhost';

-- Grant limited operational privileges to hotel_receptionist
GRANT SELECT, INSERT, UPDATE ON hotel_management.Guest TO 'hotel_receptionist'@'localhost';
GRANT SELECT, INSERT, UPDATE ON hotel_management.Reservation TO 'hotel_receptionist'@'localhost';
GRANT SELECT ON hotel_management.Room TO 'hotel_receptionist'@'localhost';
GRANT SELECT, INSERT, UPDATE ON hotel_management.Service_Record TO 'hotel_receptionist'@'localhost';
GRANT SELECT, INSERT, UPDATE ON hotel_management.Bill TO 'hotel_receptionist'@'localhost';

-- Example REVOKE statement
REVOKE UPDATE ON hotel_management.Bill FROM 'hotel_receptionist'@'localhost';

FLUSH PRIVILEGES;
