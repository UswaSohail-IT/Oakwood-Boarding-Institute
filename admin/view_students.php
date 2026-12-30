
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Warden") {
    header("Location: ../login.php");
    exit();
}

require_once "../db.php";

// Retrieve all registered students with hostel and room details
$sql = "SELECT
            students.id,
            students.name,
            students.roll_no,
            students.class,
            students.parent_email,
            hostels.hostel_name,
            students.room_no
        FROM students
        LEFT JOIN hostels
        ON students.hostel_no = hostels.id
        ORDER BY students.id DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Students | Oakwood Boarding Institute</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>
        .students-container {
            max-width: 1200px;
            margin: 45px auto;
            padding: 20px;
        }

        .students-container h1 {
            color: #142b45;
            margin-bottom: 10px;
        }

        .students-container > p {
            color: #777;
            margin-bottom: 25px;
        }

        .students-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #e5e5e5;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        .students-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        .students-table th,
        .students-table td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        .students-table th {
            background: #142b45;
            color: white;
        }

        .students-table tr:hover {
            background: #faf8f2;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #777;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #142b45;
            text-decoration: none;
            font-weight: bold;
        }

        @media (max-width: 600px) {
            .students-container {
                padding: 12px;
            }
        }
    </style>
</head>

<body>

<header class="site-header">
    <div class="container">
        <a href="../index.html" class="brand">
            <span class="brand-mark">O</span>
            <span>Oakwood Boarding Institute</span>
        </a>

        <nav>
            <a href="../index.html">Home</a>
            <a href="../admin.php">Dashboard</a>
            <a href="rooms.php">Room Management</a>
        </nav>
    </div>
</header>

<main class="students-container">

    <a href="../admin.php" class="back-link">
        &larr; Back to Warden Dashboard
    </a>

    <h1>Registered Students</h1>
    <p>View student admission and hostel allocation records.</p>

    <section class="students-card">

        <table class="students-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Student Name</th>
                    <th>Roll Number</th>
                    <th>Class</th>
                    <th>Parent Email</th>
                    <th>Hostel</th>
                    <th>Room Number</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($student = $result->fetch_assoc()): ?>

                        <tr>
                            <td><?php echo (int)$student["id"]; ?></td>

                            <td>
                                <?php echo htmlspecialchars($student["name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["roll_no"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["class"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["parent_email"] ?? ""); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["hostel_name"] ?? "Not Assigned"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["room_no"] ?? "Not Assigned"); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty-message">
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
