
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

require_once "../db.php";

// Check login
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    !in_array($_SESSION["role"], ["Student", "Parent", "Warden"], true)
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please log in to view fee information."
    ]);

    exit();
}

$role = $_SESSION["role"];
$userId = (int) $_SESSION["user_id"];

// Warden can view all students' fee records
if ($role === "Warden") {

    $stmt = $conn->prepare(
        "SELECT fees.id, students.name, students.roll_no,
                fees.month, fees.amount, fees.status
         FROM fees
         INNER JOIN students ON fees.student_id = students.id
         ORDER BY fees.id DESC"
    );

// Student can view only their own fees
} elseif ($role === "Student") {

    $stmt = $conn->prepare(
        "SELECT fees.id, students.name, students.roll_no,
                fees.month, fees.amount, fees.status
         FROM fees
         INNER JOIN students ON fees.student_id = students.id
         WHERE students.id = ?
         ORDER BY fees.id DESC"
    );

    $stmt->bind_param("i", $userId);

// Parent can view only their linked child's fees
} else {

    $stmt = $conn->prepare(
        "SELECT fees.id, students.name, students.roll_no,
                fees.month, fees.amount, fees.status
         FROM fees
         INNER JOIN students ON fees.student_id = students.id
         INNER JOIN parents ON parents.student_id = students.id
         WHERE parents.id = ?
         ORDER BY fees.id DESC"
    );

    $stmt->bind_param("i", $userId);
}

if (!$stmt || !$stmt->execute()) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve fee information."
    ]);

    exit();
}

$result = $stmt->get_result();

$fees = [];

while ($row = $result->fetch_assoc()) {
    $fees[] = $row;
}

echo json_encode([
    "success" => true,
    "fees" => $fees
]);

$stmt->close();
exit();
?>
