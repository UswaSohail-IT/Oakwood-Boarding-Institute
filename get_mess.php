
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

// Allow only logged-in users
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    !in_array($_SESSION["role"], ["Student", "Parent", "Warden"], true)
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please log in to view the mess menu."
    ]);

    exit();
}

// Get selected day
$day = trim($_GET["day"] ?? "");

$allowedDays = [
    "Monday",
    "Tuesday",
    "Wednesday",
    "Thursday",
    "Friday",
    "Saturday",
    "Sunday"
];

if (!in_array($day, $allowedDays, true)) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Please select a valid day."
    ]);

    exit();
}

// Retrieve menu for selected day
$stmt = $conn->prepare(
    "SELECT day, breakfast, lunch, dinner
     FROM mess_menu
     WHERE LOWER(day) = LOWER(?)
     LIMIT 1"
);

$stmt->bind_param("s", $day);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 1) {

    $menu = $result->fetch_assoc();

    echo json_encode([
        "success" => true,
        "menu" => $menu
    ]);

} else {

    echo json_encode([
        "success" => false,
        "message" => "No mess menu is available for this day."
    ]);
}

$stmt->close();
exit();
?>
