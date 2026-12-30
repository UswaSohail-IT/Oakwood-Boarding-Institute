
<?php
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

header("Content-Type: application/json; charset=UTF-8");

require_once "db.php";

// Check Parent login
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Parent"
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access."
    ]);

    exit();
}

// Get selected student ID
$studentId = filter_input(
    INPUT_GET,
    "student_id",
    FILTER_VALIDATE_INT
);

if (!$studentId || $studentId < 1) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid student ID."
    ]);

    exit();
}

// Verify that this student belongs to the logged-in parent
$parentId = $_SESSION["user_id"];

$check = $conn->prepare(
    "SELECT students.id
     FROM students
     INNER JOIN parents
        ON parents.student_id = students.id
     WHERE parents.id = ?
       AND students.id = ?"
);

$check->bind_param("ii", $parentId, $studentId);
$check->execute();

$ownership = $check->get_result();

if ($ownership->num_rows !== 1) {

    $check->close();

    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "You are not authorized to view this student's attendance."
    ]);

    exit();
}

$check->close();

// Retrieve attendance records
$stmt = $conn->prepare(
    "SELECT attendance_date, status
     FROM attendance
     WHERE student_id = ?
     ORDER BY attendance_date DESC"
);

$stmt->bind_param("i", $studentId);
$stmt->execute();

$result = $stmt->get_result();

$attendance = [];

while ($row = $result->fetch_assoc()) {

    $attendance[] = [
        "date" => $row["attendance_date"],
        "status" => $row["status"]
    ];
}

$stmt->close();

echo json_encode([
    "success" => true,
    "attendance" => $attendance
]);

exit();
?>
