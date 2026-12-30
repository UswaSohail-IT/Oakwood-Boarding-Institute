
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Warden") {
    header("Location: ../login.php");
    exit();
}

require_once "../db.php";

$message = "";
$messageType = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// CREATE A NEW ROOM
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["create_room"])) {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";
    } else {
        $hostelId = (int) $_POST["hostel_id"];
        $roomNo = trim($_POST["room_no"] ?? "");
        $capacity = (int) ($_POST["capacity"] ?? 0);

        if ($hostelId <= 0 || $roomNo === "" || $capacity <= 0) {
            $message = "Please enter valid room details.";
            $messageType = "error";
        } else {
            $check = $conn->prepare(
                "SELECT id FROM rooms WHERE hostel_id = ? AND room_no = ?"
            );
            $check->bind_param("is", $hostelId, $roomNo);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $message = "This room already exists in the selected hostel.";
                $messageType = "error";
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO rooms (hostel_id, room_no, capacity, occupied)
                     VALUES (?, ?, ?, 0)"
                );
                $stmt->bind_param("isi", $hostelId, $roomNo, $capacity);

                if ($stmt->execute()) {
                    $message = "New room created successfully.";
                    $messageType = "success";
                } else {
                    $message = "Unable to create the room.";
                    $messageType = "error";
                }

                $stmt->close();
            }

            $check->close();
        }
    }
}

// ASSIGN A STUDENT TO A ROOM
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["assign_student"])) {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";
    } else {
        $studentId = (int) $_POST["student_id"];
        $roomId = (int) $_POST["room_id"];

        try {
            $conn->begin_transaction();

            // Find and lock the student record
            $stmt = $conn->prepare(
                "SELECT hostel_no, room_no FROM students
                 WHERE id = ? FOR UPDATE"
            );
            $stmt->bind_param("i", $studentId);
            $stmt->execute();
            $student = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$student) {
                throw new Exception("Student record not found.");
            }

            // Find and lock the selected room
            $stmt = $conn->prepare(
                "SELECT id, hostel_id, room_no, capacity, occupied
                 FROM rooms WHERE id = ? FOR UPDATE"
            );
            $stmt->bind_param("i", $roomId);
            $stmt->execute();
            $room = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$room) {
                throw new Exception("Selected room does not exist.");
            }

            if ((int)$room["occupied"] >= (int)$room["capacity"]) {
                throw new Exception("Room Full! Please select another room.");
            }

            // Check whether student is already assigned to this room
            $sameRoom =
                (int)$student["hostel_no"] === (int)$room["hostel_id"]
                && (string)$student["room_no"] === (string)$room["room_no"];

            if ($sameRoom) {
                throw new Exception("This student is already assigned to this room.");
            }

            // Release the student's previous room, if any
            if ($student["hostel_no"] !== null && $student["room_no"] !== null) {
                $oldHostel = (int)$student["hostel_no"];
                $oldRoom = (string)$student["room_no"];

                $stmt = $conn->prepare(
                    "UPDATE rooms
                     SET occupied = occupied - 1
                     WHERE hostel_id = ? AND room_no = ? AND occupied > 0"
                );
                $stmt->bind_param("is", $oldHostel, $oldRoom);
                $stmt->execute();
                $stmt->close();
            }

            // Occupy a bed in the new room
            $stmt = $conn->prepare(
                "UPDATE rooms
                 SET occupied = occupied + 1
                 WHERE id = ? AND occupied < capacity"
            );
            $stmt->bind_param("i", $roomId);
            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new Exception("Room is full. Please select another room.");
            }

            $stmt->close();

            // Update the student's room allocation
            $stmt = $conn->prepare(
                "UPDATE students
                 SET hostel_no = ?, room_no = ?
                 WHERE id = ?"
            );

            $stmt->bind_param(
                "isi",
                $room["hostel_id"],
                $room["room_no"],
                $studentId
            );

            $stmt->execute();
            $stmt->close();

            $conn->commit();

            $message = "Student assigned to the selected room successfully.";
            $messageType = "success";

        } catch (Throwable $error) {
            $conn->rollback();
            $message = $error->getMessage();
            $messageType = "error";
        }
    }
}

// GET HOSTELS
$hostels = $conn->query(
    "SELECT id, hostel_name FROM hostels ORDER BY hostel_name"
);

// GET STUDENTS
$students = $conn->query(
    "SELECT id, name, roll_no, hostel_no, room_no
     FROM students ORDER BY name"
);

// GET ROOMS WITH HOSTEL DETAILS
$rooms = $conn->query(
    "SELECT rooms.id, rooms.room_no, rooms.capacity, rooms.occupied,
            hostels.hostel_name
     FROM rooms
     INNER JOIN hostels ON rooms.hostel_id = hostels.id
     ORDER BY hostels.hostel_name, rooms.room_no"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Room Management | Oakwood Boarding Institute</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>
        .room-container {
            max-width: 1100px;
            margin: 45px auto;
            padding: 20px;
        }

        .room-heading {
            margin-bottom: 25px;
        }

        .room-heading h1 {
            color: #142b45;
        }

        .management-card {
            background: white;
            padding: 25px;
            margin-bottom: 30px;
            border-radius: 10px;
            border: 1px solid #e5e5e5;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .management-card h2 {
            color: #142b45;
            margin-bottom: 20px;
        }

        .management-form {
            display: grid;
            gap: 15px;
        }

        .management-form label {
            font-weight: 600;
            color: #333;
        }

        .management-form input,
        .management-form select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
        }

        .management-form button {
            background: #142b45;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .management-form button:hover {
            background: #b49a62;
        }

        .room-table {
            width: 100%;
            border-collapse: collapse;
        }

        .room-table th,
        .room-table td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .room-table th {
            background: #142b45;
            color: white;
        }

        .room-full {
            color: #a33b3b;
            font-weight: bold;
        }

        .room-available {
            color: #287443;
            font-weight: bold;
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

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #142b45;
            text-decoration: none;
            font-weight: bold;
        }

        @media (max-width: 650px) {
            .management-card {
                overflow-x: auto;
            }

            .room-table {
                min-width: 550px;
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
            <a href="view_students.php">Students</a>
        </nav>
    </div>
</header>

<main class="room-container">

    <a href="../admin.php" class="back-link">
        &larr; Back to Warden Dashboard
    </a>

    <section class="room-heading">
        <h1>Room Management</h1>
        <p>Create hostel rooms and manage student room allocations.</p>
    </section>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- CREATE ROOM -->
    <section class="management-card">

        <h2>Create New Room</h2>

        <form method="POST" class="management-form">

            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

            <label for="hostel_id">Select Hostel</label>

            <select name="hostel_id" id="hostel_id" required>
                <option value="">Choose Hostel</option>

                <?php while ($hostel = $hostels->fetch_assoc()): ?>
                    <option value="<?php echo (int)$hostel["id"]; ?>">
                        <?php echo htmlspecialchars($hostel["hostel_name"]); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="room_no">Room Number</label>
            <input type="text" id="room_no" name="room_no"
                   placeholder="Example: 103" required>

            <label for="capacity">Room Capacity</label>
            <input type="number" id="capacity" name="capacity"
                   min="1" required>

            <button type="submit" name="create_room">
                Create Room
            </button>

        </form>

    </section>

    <!-- ASSIGN STUDENT -->
    <section class="management-card">

        <h2>Assign Student to Room</h2>

        <?php if ($students->num_rows > 0): ?>

            <form method="POST" class="management-form">

                <input type="hidden" name="csrf_token"
                       value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                <label for="student_id">Select Student</label>

                <select name="student_id" id="student_id" required>
                    <option value="">Choose Student</option>

                    <?php while ($student = $students->fetch_assoc()): ?>
                        <option value="<?php echo (int)$student["id"]; ?>">
                            <?php
                            echo htmlspecialchars(
                                $student["name"] . " (" . $student["roll_no"] . ")"
                            );
                            ?>
                        </option>
                    <?php endwhile; ?>

                </select>

                <label for="room_id">Select Room</label>

                <select name="room_id" id="room_id" required>
                    <option value="">Choose Room</option>

                    <?php
                    $roomOptions = $conn->query(
                        "SELECT rooms.id, rooms.room_no, rooms.capacity,
                                rooms.occupied, hostels.hostel_name
                         FROM rooms
                         INNER JOIN hostels ON rooms.hostel_id = hostels.id
                         ORDER BY hostels.hostel_name, rooms.room_no"
                    );
                    ?>

                    <?php while ($room = $roomOptions->fetch_assoc()): ?>

                        <?php $isFull = $room["occupied"] >= $room["capacity"]; ?>

                        <option
                            value="<?php echo (int)$room["id"]; ?>"
                            <?php echo $isFull ? "disabled" : ""; ?>>

                            <?php
                            echo htmlspecialchars(
                                $room["hostel_name"] . " - Room " . $room["room_no"]
                            );
                            ?>

                            (<?php echo (int)$room["occupied"]; ?>/<?php echo (int)$room["capacity"]; ?>)

                            <?php echo $isFull ? " - Room Full" : " - Available"; ?>

                        </option>

                    <?php endwhile; ?>

                </select>

                <button type="submit" name="assign_student">
                    Assign Student
                </button>

            </form>

        <?php else: ?>

            <p>No registered students are available for allocation.</p>

        <?php endif; ?>

    </section>

    <!-- ROOM DETAILS -->
    <section class="management-card">

        <h2>Room Availability</h2>

        <table class="room-table">

            <thead>
                <tr>
                    <th>Hostel</th>
                    <th>Room Number</th>
                    <th>Capacity</th>
                    <th>Occupied</th>
                    <th>Availability</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($rooms->num_rows > 0): ?>

                    <?php while ($room = $rooms->fetch_assoc()): ?>

                        <?php $isFull = $room["occupied"] >= $room["capacity"]; ?>

                        <tr>
                            <td><?php echo htmlspecialchars($room["hostel_name"]); ?></td>

                            <td><?php echo htmlspecialchars($room["room_no"]); ?></td>

                            <td><?php echo (int)$room["capacity"]; ?></td>

                            <td><?php echo (int)$room["occupied"]; ?></td>

                            <td>
                                <?php if ($isFull): ?>
                                    <span class="room-full">Room Full</span>
                                <?php else: ?>
                                    <span class="room-available">
                                        <?php echo (int)($room["capacity"] - $room["occupied"]); ?>
                                        Seats Available
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">No rooms found.</td>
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

<?php $conn->close(); ?>
