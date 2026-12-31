# Oakwood Boarding Institute Management System

A web-based management system developed for Oakwood Boarding Institute as a BS Information Technology Web Technologies project.

## Project Overview

The Oakwood Boarding Institute Management System helps manage student admissions, hostel rooms, attendance, fees, homework, and school notices through separate dashboards for students, parents, and wardens.

## Main Features

- **Online Admission:** Student registration with parent details and hostel preferences.
- **Role-Based Login:** Separate login access for Students, Parents, and Wardens.
- **Student Dashboard:** View student information, fees, notices, and homework.
- **Parent Dashboard:** View linked child's attendance, fee details, school notices, and weekly mess menu.
- **Warden Dashboard:** Manage student records and hostel room allocations.
- **Homework Management:** Upload homework PDFs and allow students to download and submit their work.
- **Attendance Management:** Parents can view their linked child's attendance.
- **Mess Menu:** Display the weekly breakfast, lunch, and dinner menu.
- **REST API:** JSON-based endpoints for notices and fee information.
- **Security:** Password hashing, prepared SQL statements, input validation, session protection, and role-based access control.

## Technologies Used

- HTML5
- CSS3
- Bootstrap 5
- JavaScript
- PHP
- MySQL
- AJAX
- JSON
- XAMPP
- Git and GitHub

## Installation and Setup

1. Install XAMPP and a MySQL database server.
2. Clone or download this repository.
3. Place the project folder inside the XAMPP `htdocs` directory.
4. Create a MySQL database named `oakwood_boarding`.
5. Import the clean database schema provided separately. It contains table structures only, so initial hostel, room, mess menu, and notice records may need to be added.
6. Copy `db.example.php` and rename the copy to `db.php`.
7. Open `db.php` and enter your own local database connection details. Do not upload this file to GitHub.
8. Create the local `uploads/homework` and `uploads/submissions` folders and allow PHP to write to them.
9. Start Apache and MySQL.
10. Open the following address in your browser:

`http://localhost/Oakwood/`

A Warden account must also be configured locally before using the Warden dashboard.

## Project Structure

- `admin/` – Warden room and student management pages
- `api/` – JSON API endpoints
- `css/` – Website stylesheets
- `images/` – Website images
- `js/` – JavaScript functionality
- `videos/` – Website video
- `uploads/` – Locally stored homework files and submissions (not included in this repository)
- PHP files – Admission, authentication, dashboards, and system functionality

## Security and Privacy

Database credentials and uploaded documents are excluded from this public repository. Passwords are stored using password hashing, and database operations use prepared statements where appropriate.

## Developer

**Developed by Uswa Sohail**

BS Information Technology