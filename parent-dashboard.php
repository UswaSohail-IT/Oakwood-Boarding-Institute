
<?php

// Secure session configuration

ini_set("session.use_strict_mode", "1");

$isSecure = (
    !empty($_SERVER["HTTPS"]) &&
    $_SERVER["HTTPS"] !== "off"
);

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "secure" => $isSecure,
    "httponly" => true,
    "samesite" => "Lax"
]);

session_start();

require_once "db.php";
require_once "db.php";

// Check parent login
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Parent"
) {
    header("Location: login.php");
    exit();
}

// Get only students linked to this parent
$parentId = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT students.id, students.name, students.roll_no
     FROM parents
     INNER JOIN students ON parents.student_id = students.id
     WHERE parents.id = ?"
);

$stmt->bind_param("i", $parentId);
$stmt->execute();
$students = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Parent Dashboard - Oakwood</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        .parent-container {
            max-width: 850px;
            margin: 60px auto;
            padding: 30px;
        }

        .dashboard-section {
            margin-top: 30px;
            padding: 25px;
            background: #ffffff;
            border: 1px solid #e5e0d7;
            border-radius: 10px;
        }

        .dashboard-section h2 {
            color: #172b46;
        }

        .dashboard-section select {
            width: 100%;
            max-width: 400px;
            padding: 12px;
            margin: 12px 0 20px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .attendance-table,
        .mess-table,
        .fees-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .attendance-table th,
        .attendance-table td,
        .mess-table th,
        .mess-table td,
        .fees-table th,
        .fees-table td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        .attendance-table th,
        .mess-table th,
        .fees-table th {
            background: #172b46;
            color: white;
        }

        .attendance-message,
        .mess-message,
        .notices-message,
        .fees-message {
            padding: 15px;
            background: #f8f6f1;
            border-radius: 6px;
            margin-top: 15px;
        }

        .notice-card {
            padding: 15px;
            margin-top: 15px;
            background: #f8f6f1;
            border-left: 4px solid #96743a;
            border-radius: 5px;
        }

        .notice-card h3 {
            color: #172b46;
            margin-top: 0;
        }

        .notice-date {
            color: #777;
            font-size: 13px;
        }

        .present {
            color: green;
            font-weight: bold;
        }

        .absent {
            color: red;
            font-weight: bold;
        }

        .late {
            color: #96743a;
            font-weight: bold;
        }

        .logout-link {
            display: inline-block;
            margin-top: 25px;
            color: #96743a;
            font-weight: bold;
            text-decoration: none;
        }

        .table-wrapper {
            overflow-x: auto;
        }
    </style>
</head>

<body>

<main class="parent-container">

    <h1>Parent Dashboard</h1>

    <h3>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["user_name"]); ?>!
    </h3>

    <p>You are successfully logged in as a Parent.</p>


    <!-- Student Attendance Section -->

    <section class="dashboard-section">

        <h2>Student Attendance</h2>

        <p>Select your child to view their attendance record.</p>

        <?php if ($students->num_rows > 0): ?>

            <label for="studentSelect">Select Student</label>

            <select id="studentSelect">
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

            <div id="attendanceResult" class="attendance-message">
                Please select a student to view attendance.
            </div>

        <?php else: ?>

            <div class="attendance-message">
                No student is linked to your parent account.
                Please contact the Warden.
            </div>

        <?php endif; ?>

    </section>


    <!-- Weekly Mess Menu Section -->

    <section class="dashboard-section">

        <h2>Weekly Mess Menu</h2>

        <p>Select a day to view the meals available at Oakwood.</p>

        <label for="daySelect">Select Day</label>

        <select id="daySelect">

            <option value="">Choose Day</option>
            <option value="Monday">Monday</option>
            <option value="Tuesday">Tuesday</option>
            <option value="Wednesday">Wednesday</option>
            <option value="Thursday">Thursday</option>
            <option value="Friday">Friday</option>
            <option value="Saturday">Saturday</option>
            <option value="Sunday">Sunday</option>

        </select>

        <div id="messResult" class="mess-message">
            Please select a day to view the mess menu.
        </div>

    </section>


    <!-- School Notices REST API Section -->

    <section class="dashboard-section">

        <h2>School Notices</h2>

        <p>View the latest announcements from Oakwood Boarding Institute.</p>

        <div id="noticesResult" class="notices-message">
            Loading school notices...
        </div>

    </section>


    <!-- Fee Details REST API Section -->

    <section class="dashboard-section">

        <h2>Student Fee Details</h2>

        <p>View the fee records of students linked to your parent account.</p>

        <div id="feesResult" class="fees-message">
            Loading fee details...
        </div>

    </section>


    <a href="logout.php" class="logout-link">Logout</a>

</main>


<script>

// =====================================
// Attendance AJAX
// =====================================

const studentSelect = document.getElementById("studentSelect");
const attendanceResult = document.getElementById("attendanceResult");

if (studentSelect) {

    studentSelect.addEventListener("change", function () {

        const studentId = this.value;

        if (!studentId) {
            attendanceResult.textContent =
                "Please select a student to view attendance.";
            return;
        }

        attendanceResult.textContent = "Loading attendance...";

        fetch("get_attendance.php?student_id=" + encodeURIComponent(studentId))

            .then(response => {
                if (!response.ok) {
                    throw new Error("Attendance request failed.");
                }
                return response.json();
            })

            .then(data => {

                attendanceResult.replaceChildren();

                if (!data.success) {
                    attendanceResult.textContent =
                        data.message || "Unable to load attendance.";
                    return;
                }

                if (!data.attendance || data.attendance.length === 0) {
                    attendanceResult.textContent =
                        "No attendance records are available yet.";
                    return;
                }

                const table = document.createElement("table");
                table.className = "attendance-table";

                const thead = document.createElement("thead");
                const headingRow = document.createElement("tr");

                ["Date", "Status"].forEach(label => {
                    const th = document.createElement("th");
                    th.textContent = label;
                    headingRow.appendChild(th);
                });

                thead.appendChild(headingRow);
                table.appendChild(thead);

                const tbody = document.createElement("tbody");

                data.attendance.forEach(record => {

                    const row = document.createElement("tr");

                    const dateCell = document.createElement("td");
                    dateCell.textContent = record.date;

                    const statusCell = document.createElement("td");
                    statusCell.textContent = record.status;

                    const status = String(record.status).toLowerCase();

                    if (["present", "absent", "late"].includes(status)) {
                        statusCell.className = status;
                    }

                    row.appendChild(dateCell);
                    row.appendChild(statusCell);
                    tbody.appendChild(row);

                });

                table.appendChild(tbody);
                attendanceResult.appendChild(table);

            })

            .catch(error => {
                attendanceResult.textContent =
                    "Unable to load attendance. Please try again.";
                console.error(error);
            });

    });

}


// =====================================
// Weekly Mess Menu AJAX
// =====================================

const daySelect = document.getElementById("daySelect");
const messResult = document.getElementById("messResult");

daySelect.addEventListener("change", function () {

    const selectedDay = this.value;

    if (!selectedDay) {
        messResult.textContent =
            "Please select a day to view the mess menu.";
        return;
    }

    messResult.textContent = "Loading mess menu...";

    fetch("get_mess.php?day=" + encodeURIComponent(selectedDay))

        .then(response => {
            if (!response.ok) {
                throw new Error("Mess menu request failed.");
            }
            return response.json();
        })

        .then(data => {

            messResult.replaceChildren();

            if (!data.success) {
                messResult.textContent =
                    data.message || "No menu available.";
                return;
            }

            const table = document.createElement("table");
            table.className = "mess-table";

            const headingRow = document.createElement("tr");

            ["Meal", "Menu"].forEach(label => {
                const th = document.createElement("th");
                th.textContent = label;
                headingRow.appendChild(th);
            });

            const thead = document.createElement("thead");
            thead.appendChild(headingRow);
            table.appendChild(thead);

            const tbody = document.createElement("tbody");

            const meals = [
                ["Breakfast", data.menu.breakfast],
                ["Lunch", data.menu.lunch],
                ["Dinner", data.menu.dinner]
            ];

            meals.forEach(meal => {

                const row = document.createElement("tr");

                const mealCell = document.createElement("td");
                mealCell.textContent = meal[0];

                const menuCell = document.createElement("td");
                menuCell.textContent = meal[1] || "Not available";

                row.appendChild(mealCell);
                row.appendChild(menuCell);
                tbody.appendChild(row);

            });

            table.appendChild(tbody);
            messResult.appendChild(table);

        })

        .catch(error => {
            messResult.textContent =
                "Unable to load the mess menu. Please try again.";
            console.error(error);
        });

});


// =====================================
// School Notices REST API
// =====================================

const noticesResult = document.getElementById("noticesResult");

fetch("api/get_notices.php")

    .then(response => {
        if (!response.ok) {
            throw new Error("Notices request failed.");
        }
        return response.json();
    })

    .then(data => {

        noticesResult.replaceChildren();

        if (!data.success) {
            noticesResult.textContent =
                data.message || "Unable to load school notices.";
            return;
        }

        if (!data.notices || data.notices.length === 0) {
            noticesResult.textContent = "No school notices are available.";
            return;
        }

        data.notices.forEach(notice => {

            const card = document.createElement("div");
            card.className = "notice-card";

            const title = document.createElement("h3");
            title.textContent = notice.title;

            const message = document.createElement("p");
            message.textContent = notice.message;

            const date = document.createElement("p");
            date.className = "notice-date";
            date.textContent = "Posted: " + notice.created_at;

            card.appendChild(title);
            card.appendChild(message);
            card.appendChild(date);

            noticesResult.appendChild(card);

        });

    })

    .catch(error => {
        noticesResult.textContent =
            "Unable to load school notices. Please try again.";
        console.error(error);
    });


// =====================================
// Student Fee Details REST API
// =====================================

const feesResult = document.getElementById("feesResult");

fetch("api/get_fees.php")

    .then(response => {
        if (!response.ok) {
            throw new Error("Fee details request failed.");
        }
        return response.json();
    })

    .then(data => {

        feesResult.replaceChildren();

        if (!data.success) {
            feesResult.textContent =
                data.message || "Unable to load fee details.";
            return;
        }

        if (!data.fees || data.fees.length === 0) {
            feesResult.textContent =
                "No fee records are available yet.";
            return;
        }

        const wrapper = document.createElement("div");
        wrapper.className = "table-wrapper";

        const table = document.createElement("table");
        table.className = "fees-table";

        const thead = document.createElement("thead");
        const headingRow = document.createElement("tr");

        ["Student", "Roll Number", "Month", "Amount (Rs.)", "Status"]
            .forEach(label => {

                const th = document.createElement("th");
                th.textContent = label;
                headingRow.appendChild(th);

            });

        thead.appendChild(headingRow);
        table.appendChild(thead);

        const tbody = document.createElement("tbody");

        data.fees.forEach(fee => {

            const row = document.createElement("tr");

            const values = [
                fee.student_name || "Student",
                fee.roll_no || "N/A",
                fee.month,
                fee.amount,
                fee.status
            ];

            values.forEach(value => {

                const cell = document.createElement("td");
                cell.textContent = value ?? "N/A";
                row.appendChild(cell);

            });

            tbody.appendChild(row);

        });

        table.appendChild(tbody);
        wrapper.appendChild(table);
        feesResult.appendChild(wrapper);

    })

    .catch(error => {
        feesResult.textContent =
            "Unable to load fee details. Please try again.";
        console.error(error);
    });

</script>

</body>
</html>

<?php
$stmt->close();
?>
