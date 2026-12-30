
<?php

// ==============================================
// OAKWOOD BOARDING INSTITUTE
// LAB 14 & 15 - SCHOOL NOTICES API
// ==============================================

// Hide PHP errors from API users
error_reporting(E_ALL);
ini_set("display_errors", "0");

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

// JSON response header
header("Content-Type: application/json; charset=UTF-8");

// Database connection
require_once "../db.php";

// ==============================================
// 1. CHECK USER LOGIN AND ROLE
// ==============================================

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    !in_array(
        $_SESSION["role"],
        ["Student", "Parent", "Warden"],
        true
    )
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please log in to view notices."
    ]);

    exit();
}

// ==============================================
// 2. RETRIEVE NOTICES
// ==============================================

try {

    $sql = "SELECT id, title, message, created_at
            FROM notices
            ORDER BY created_at DESC";

    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception("Notice retrieval failed.");
    }

    $notices = [];

    while ($row = $result->fetch_assoc()) {

        $notices[] = [
            "id" => (int) $row["id"],
            "title" => $row["title"],
            "message" => $row["message"],
            "created_at" => $row["created_at"]
        ];
    }

    // ==============================================
    // 3. SEND SUCCESSFUL JSON RESPONSE
    // ==============================================

    echo json_encode([
        "success" => true,
        "notices" => $notices
    ]);

} catch (Throwable $error) {

    // Save technical error in server log
    error_log("Oakwood Notices API Error: " . $error->getMessage());

    http_response_code(500);

    // Send a safe error message
    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve notices."
    ]);
}

exit();

?>
