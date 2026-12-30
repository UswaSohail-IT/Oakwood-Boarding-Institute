
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Warden") {
    header("Location: login.php");
    exit();
}

require_once "db.php";

// Create a security token for form submissions
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";

// Delete student record
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_student"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";
    } else {
        $studentId = (int) $_POST["student_id"];

        try {
            $conn->begin_transaction();

            // Get the student's room allocation
            $stmt = $conn->prepare(
                "SELECT hostel_no, room_no FROM students WHERE id = ?"
            );
            $stmt->bind_param("i", $studentId);
            $stmt->execute();
            $stmt->bind_result($hostelId, $roomNo);

            if (!$stmt->fetch()) {
                throw new Exception("Student record not found.");
            }

            $stmt->close();

            // Delete related fee records
            $stmt = $conn->prepare(
                "DELETE FROM fees WHERE student_id = ?"
            );
            $stmt->bind_param("i", $studentId);
            $stmt->execute();
            $stmt->close();

            // Delete related parent records
            $stmt = $conn->prepare(
                "DELETE FROM parents WHERE student_id = ?"
            );
            $stmt->bind_param("i", $studentId);
            $stmt->execute();
            $stmt->close();

            // Update room occupancy
            if ($hostelId !== null && $roomNo !== null) {
                $stmt = $conn->prepare(
                    "UPDATE rooms
                     SET occupied = GREATEST(occupied - 1, 0)
                     WHERE hostel_id = ? AND room_no = ?"
                );
                $stmt->bind_param("is", $hostelId, $roomNo);
                $stmt->execute();
                $stmt->close();
            }

            // Delete student
            $stmt = $conn->prepare(
                "DELETE FROM students WHERE id = ?"
            );
            $stmt->bind_param("i", $studentId);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

            $message = "Student record deleted successfully.";
            $messageType = "success";

        } catch (Throwable $error) {
            $conn->rollback();
            error_log("Student deletion error: " . $error->getMessage());

            $message = "Unable to delete the student record.";
            $messageType = "error";
        }
    }
}

// Dashboard statistics
function getCount($conn, $sql) {
    $result = $conn->query($sql);
    $row = $result->fetch_row();
    return (int) $row[0];
}

$totalStudents = getCount($conn, "SELECT COUNT(*) FROM students");
$totalHostels = getCount($conn, "SELECT COUNT(*) FROM hostels");
$totalRooms = getCount($conn, "SELECT COUNT(*) FROM rooms");
$totalOccupied = getCount($conn, "SELECT COALESCE(SUM(occupied), 0) FROM rooms");

// Get registered students
$students = $conn->query(
    "SELECT
        s.id,
        s.name,
        s.roll_no,
        s.class,
        s.parent_email,
        s.room_no,
        h.hostel_name
     FROM students s
     LEFT JOIN hostels h ON s.hostel_no = h.id
     ORDER BY s.id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Warden Dashboard | Oakwood Boarding Institute</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        .admin-container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 20px;
        }

        .admin-heading {
            margin-bottom: 30px;
        }

        .admin-heading h1 {
            color: #142b45;
            margin-bottom: 8px;
        }

        .admin-heading p {
            color: #777;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #e5e5e5;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .stat-card h3 {
            color: #777;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .stat-card p {
            color: #142b45;
            font-size: 30px;
            font-weight: bold;
        }

        .student-section {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #e5e5e5;
            overflow-x: auto;
        }

        .student-section h2 {
            color: #142b45;
            margin-bottom: 20px;
        }

        .student-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        .student-table th,
        .student-table td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 13px;
        }

        .student-table th {
            background: #142b45;
            color: white;
        }

        .student-table tr:hover {
            background: #faf8f2;
        }

        .delete-button {
            background: #a33b3b;
            color: white;
            border: none;
            padding: 8px 13px;
            border-radius: 5px;
            cursor: pointer;
        }

        .delete-button:hover {
            background: #812d2d;
        }

        .message {
            padding: 13px;
            margin-bottom: 20px;
            border-radius: 6px;
        }

        .success {
            background: #e7f5e9;
            color: #216b32;
        }

        .error {
            background: #fdeaea;
            color: #9b2525;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #777;
        }

        @media (max-width: 800px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .admin-container {
                margin: 20px auto;
                padding: 12px;
            }
        }
    </style>
</head>

<body>

<header class="site-header">
    <div class="container">
        <a href="index.html" class="brand">
            <span class="brand-mark">O</span>
            <span>Oakwood Boarding Institute</span>
        </a>

        <nav>
            <a href="index.html">Home</a>
            <a href="about.html">Our Life</a>
            <a href="admission.html">Admissions</a>
        </nav>
    </div>
</header>

<main class="admin-container">

    <section class="admin-heading">
        <h1>Warden Dashboard</h1>
        <p>Manage student admissions, hostels and room information.</p>
    </section>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <section class="stats-grid">

        <div class="stat-card">
            <h3>Total Students</h3>
            <p><?php echo $totalStudents; ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Hostels</h3>
            <p><?php echo $totalHostels; ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Rooms</h3>
            <p><?php echo $totalRooms; ?></p>
        </div>

        <div class="stat-card">
            <h3>Occupied Beds</h3>
            <p><?php echo $totalOccupied; ?></p>
        </div>

    </section>

    <section class="student-section">

        <h2>Registered Students</h2>

        <table class="student-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Roll Number</th>
                    <th>Student Name</th>
                    <th>Class</th>
                    <th>Parent Email</th>
                    <th>Hostel</th>
                    <th>Room</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($students->num_rows > 0): ?>

                    <?php while ($student = $students->fetch_assoc()): ?>

                        <tr>
                            <td><?php echo (int) $student["id"]; ?></td>

                            <td>
                                <?php echo htmlspecialchars($student["roll_no"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["class"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["parent_email"] ?? ""); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["hostel_name"] ?? "Not assigned"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["room_no"] ?? "Not assigned"); ?>
                            </td>

                            <td>
                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to delete this student?');">

                                    <input type="hidden"
                                           name="student_id"
                                           value="<?php echo (int) $student["id"]; ?>">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                    <button type="submit"
                                            name="delete_student"
                                            class="delete-button">
                                        Delete
                                    </button>

                                </form>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty-message">
                            No student records found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </section>

</main>

<footer class="site-footer">
    <p>© 2026 Oakwood Boarding Institute. All Rights Reserved.</p>
    <p>Developed by Uswa Sohail</p>
</footer>

</body>
</html>

<?php
$conn->close();
?>
