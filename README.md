# Royal Grand Hotel — Management System

A web-based Hotel Management System built with **PHP**, **MySQL**, **HTML/CSS**, and **JavaScript**. It provides staff registration, session-based login authentication, and a room inventory dashboard supporting full CRUD operations across multiple hotel branches.

## Features

- **User Authentication:** Staff registration and login with `password_hash` (bcrypt) and PHP sessions.
- **Room Inventory Dashboard:** View all rooms in either card grid view or table view with real-time availability statistics.
- **Full CRUD Operations:**
  - Add new rooms linked to hotel branches (`Hotel_ID` foreign key).
  - Edit room details (branch, room number, suite type, floor, capacity, nightly rate, status).
  - Quick status toggle (`Available` / `Occupied` / `Maintenance`).
  - Delete unreserved rooms with confirmation and foreign-key protection.
- **Search & Filtering:** Live search by room number, suite type, or city, plus branch and status filters.

## Tech Stack

- **Backend:** PHP 8+ (MySQLi with prepared statements)
- **Database:** MySQL / MariaDB (XAMPP)
- **Frontend:** HTML5, CSS3, Vanilla JavaScript (Fetch API)

## Setup Instructions (XAMPP)

1. Start **Apache** and **MySQL** in the **XAMPP Control Panel**.
2. Open `http://localhost/phpmyadmin` and import:
   - `sql/hotel_management.sql`
   - `sql/task6_setup.sql`
3. Copy this project folder into `C:\xampp\htdocs\hotel_management`.
4. Open `http://localhost/hotel_management/` in your browser.

### Default Login
- **Username:** `admin`
- **Password:** `Admin@123`
