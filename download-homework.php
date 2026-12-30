
<?php
session_start();

require_once "db.php";

// Only logged-in students can download homework
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Student"
) {
    header("Location: login.php");
    exit();
}

// Validate homework ID
$homeworkId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$homeworkId || $homeworkId < 1) {
    http_response_code(400);
    exit("Invalid homework request.");
}

// Get homework file path from database
$stmt = $conn->prepare(
    "SELECT title, file_path FROM homework WHERE id = ?"
);

$stmt->bind_param("i", $homeworkId);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    http_response_code(404);
    exit("Homework not found.");
}

$homework = $result->fetch_assoc();
$stmt->close();

// Only allow files stored in the homework upload folder
$filename = basename($homework["file_path"]);

if ($filename === "" || !preg_match('/^[a-f0-9]{32}\.pdf$/', $filename)) {
    http_response_code(400);
    exit("Invalid file path.");
}

$filePath = __DIR__ . "/uploads/homework/" . $filename;

// Check that the file exists
if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit("Homework file is unavailable.");
}

// Send PDF to student's browser
$safeTitle = preg_replace('/[^a-zA-Z0-9_-]/', '_', $homework["title"]);
$downloadName = ($safeTitle ?: "homework") . ".pdf";

header("Content-Type: application/pdf");
header("Content-Disposition: attachment; filename=\"" . $downloadName . "\"");
header("Content-Length: " . filesize($filePath));
header("X-Content-Type-Options: nosniff");

readfile($filePath);
exit();
?>
