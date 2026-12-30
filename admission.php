
<?php

// ==============================================
// OAKWOOD BOARDING INSTITUTE
// LAB 09 - PHP AND MYSQL ADMISSION SYSTEM
// LAB 15 - SECURITY IMPLEMENTATION
// ==============================================

error_reporting(E_ALL);
ini_set("display_errors", 0);

require_once "db.php";


// ==============================================
// 1. DISPLAY RESULT MESSAGE
// ==============================================

function showMessage($title, $message, $success = false) {

    $safeTitle = htmlspecialchars($title, ENT_QUOTES, "UTF-8");
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, "UTF-8");

    $color = $success ? "#287a50" : "#a33b3b";

    echo '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . $safeTitle . ' | Oakwood</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background: #f5f2eb;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
            }

            .result-box {
                background: white;
                padding: 40px;
                border-radius: 12px;
                max-width: 550px;
                width: 85%;
                text-align: center;
                box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            }

            h1 {
                color: ' . $color . ';
            }

            p {
                color: #555;
                line-height: 1.7;
            }

            a {
                display: inline-block;
                margin-top: 20px;
                padding: 13px 25px;
                background: #14243a;
                color: white;
                text-decoration: none;
                border-radius: 5px;
            }
        </style>
    </head>
    <body>
        <div class="result-box">
            <h1>' . $safeTitle . '</h1>
            <p>' . $safeMessage . '</p>
            <a href="admission.html">Return to Admissions</a>
        </div>
    </body>
    </html>';

}


// ==============================================
// 2. ACCEPT POST REQUEST ONLY
// ==============================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    showMessage(
        "Invalid Request",
        "Please submit the admission form first."
    );

    exit;
}


// ==============================================
// 3. COLLECT FORM DATA
// ==============================================

$rollNo = trim($_POST["rollNo"] ?? "");
$studentName = trim($_POST["studentName"] ?? "");
$age = filter_var($_POST["age"] ?? null, FILTER_VALIDATE_INT);
$studentClass = trim($_POST["class"] ?? "");
$previousSchool = trim($_POST["previousSchool"] ?? "");

$parentName = trim($_POST["parentName"] ?? "");
$parentEmail = trim($_POST["parentEmail"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$parentPassword = $_POST["parentPassword"] ?? "";

$hostel = trim($_POST["hostel"] ?? "");

$medicalHistory = trim($_POST["medicalHistory"] ?? "");
$motivation = trim($_POST["motivation"] ?? "");

$password = $_POST["password"] ?? "";


// ==============================================
// 4. SERVER-SIDE VALIDATION
// ==============================================

$errors = [];

if (!preg_match('/^OAK-[0-9]{4}-[0-9]{3}$/', $rollNo)) {
    $errors[] = "Invalid student roll number.";
}

if ($studentName === "") {
    $errors[] = "Student name is required.";
}

if ($age === false || $age < 8 || $age > 18) {
    $errors[] = "Student age must be between 8 and 18.";
}

if (!in_array($studentClass, ["5", "6", "7", "8", "9", "10"], true)) {
    $errors[] = "Please select a valid class.";
}

if ($previousSchool === "") {
    $errors[] = "Previous school is required.";
}

if ($parentName === "") {
    $errors[] = "Parent name is required.";
}

if (!filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Please enter a valid parent email address.";
}

if (strlen($parentPassword) < 8) {
    $errors[] = "Parent password must contain at least 8 characters.";
}

if (!preg_match('/^03[0-9]{9}$/', $phone)) {
    $errors[] = "Please enter a valid Pakistani mobile number.";
}

if ($medicalHistory === "") {
    $errors[] = "Medical history is required.";
}

if ($motivation === "" || mb_strlen($motivation) > 200) {
    $errors[] = "Motivation must contain 1 to 200 characters.";
}

if (strlen($password) < 8) {
    $errors[] = "Password must contain at least 8 characters.";
}


// ==============================================
// 5. HOSTEL ID MAPPING
// ==============================================

$hostelIds = [
    "Cedar Hostel" => 1,
    "Pine Hostel" => 2,
    "Maple Hostel" => 3
];

if (!isset($hostelIds[$hostel])) {
    $errors[] = "Please select a valid hostel.";
}


// Display validation errors

if (!empty($errors)) {

    showMessage(
        "Admission Validation Failed",
        implode(" ", $errors)
    );

    exit;
}


// ==============================================
// 6. CALCULATE MONTHLY FEE
// ==============================================

$tuitionFees = [
    "5" => 15000,
    "6" => 16000,
    "7" => 17000,
    "8" => 18000,
    "9" => 19000,
    "10" => 20000
];

$hostelFees = [
    "Cedar Hostel" => 8000,
    "Pine Hostel" => 9000,
    "Maple Hostel" => 10000
];

$messFee = 5000;

$totalFee =
    $tuitionFees[$studentClass] +
    $hostelFees[$hostel] +
    $messFee;


// ==============================================
// 7. HASH PASSWORDS
// ==============================================

$passwordHash = password_hash(
    $password,
    PASSWORD_DEFAULT
);

$parentPasswordHash = password_hash(
    $parentPassword,
    PASSWORD_DEFAULT
);

if ($passwordHash === false || $parentPasswordHash === false) {

    showMessage(
        "Password Error",
        "Unable to secure the password. Please try again."
    );

    exit;
}


// ==============================================
// 8. SAVE ADMISSION USING TRANSACTION
// ==============================================

try {

    // Start database transaction

    $conn->begin_transaction();

    $hostelId = $hostelIds[$hostel];


    // ==========================================
    // 9. FIND AN AVAILABLE ROOM
    // ==========================================

    $roomQuery = "
        SELECT id, room_no
        FROM rooms
        WHERE hostel_id = ?
        AND occupied < capacity
        ORDER BY room_no ASC
        LIMIT 1
        FOR UPDATE
    ";

    $roomStmt = $conn->prepare($roomQuery);

    $roomStmt->bind_param("i", $hostelId);

    $roomStmt->execute();

    $roomStmt->bind_result($roomId, $roomNo);

    $roomFound = $roomStmt->fetch();

    $roomStmt->close();


    if (!$roomFound) {

        throw new Exception(
            "Sorry, no rooms are currently available in " . $hostel . "."
        );

    }


    // ==========================================
    // 10. UPDATE ROOM OCCUPANCY
    // ==========================================

    $updateRoomQuery = "
        UPDATE rooms
        SET occupied = occupied + 1
        WHERE id = ?
        AND occupied < capacity
    ";

    $updateStmt = $conn->prepare($updateRoomQuery);

    $updateStmt->bind_param("i", $roomId);

    $updateStmt->execute();

    if ($updateStmt->affected_rows !== 1) {

        throw new Exception(
            "Room allocation failed. Please try again."
        );

    }

    $updateStmt->close();


    // ==========================================
    // 11. INSERT STUDENT INFORMATION
    // ==========================================

    $studentQuery = "
        INSERT INTO students
        (
            name,
            class,
            roll_no,
            hostel_no,
            room_no,
            parent_email,
            password_hash,
            age,
            previous_school,
            medical_history,
            motivation
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $studentStmt = $conn->prepare($studentQuery);

    $studentStmt->bind_param(
        "sssisssisss",
        $studentName,
        $studentClass,
        $rollNo,
        $hostelId,
        $roomNo,
        $parentEmail,
        $passwordHash,
        $age,
        $previousSchool,
        $medicalHistory,
        $motivation
    );

    $studentStmt->execute();

    $studentId = $conn->insert_id;

    $studentStmt->close();


    // ==========================================
    // 12. INSERT PARENT INFORMATION
    // ==========================================

    $parentQuery = "
        INSERT INTO parents
        (
            student_id,
            parent_name,
            email,
            phone,
            password_hash
        )
        VALUES (?, ?, ?, ?, ?)
    ";

    $parentStmt = $conn->prepare($parentQuery);

    $parentStmt->bind_param(
        "issss",
        $studentId,
        $parentName,
        $parentEmail,
        $phone,
        $parentPasswordHash
    );

    $parentStmt->execute();

    $parentStmt->close();


    // ==========================================
    // 13. INSERT MONTHLY FEE RECORD
    // ==========================================

    $month = date("F Y");
    $feeStatus = "Unpaid";

    $feeQuery = "
        INSERT INTO fees
        (
            student_id,
            month,
            amount,
            status
        )
        VALUES (?, ?, ?, ?)
    ";

    $feeStmt = $conn->prepare($feeQuery);

    $feeStmt->bind_param(
        "isds",
        $studentId,
        $month,
        $totalFee,
        $feeStatus
    );

    $feeStmt->execute();

    $feeStmt->close();


    // ==========================================
    // 14. COMMIT TRANSACTION
    // ==========================================

    $conn->commit();


    // ==========================================
    // 15. DISPLAY SUCCESS MESSAGE
    // ==========================================

    showMessage(
        "Admission Submitted Successfully!",
        "Welcome to Oakwood, " . $studentName .
        "! Your roll number is " . $rollNo .
        ". Your allocated hostel is " . $hostel .
        ", Room " . $roomNo .
        ". Your estimated monthly fee is Rs. " .
        number_format($totalFee) . ".",
        true
    );


} catch (Throwable $error) {

    // ==========================================
    // 16. SECURE ERROR HANDLING
    // ==========================================

    // Undo incomplete database operations

    $conn->rollback();

    // Save technical details in server error log

    error_log("Oakwood admission error: " . $error->getMessage());

    if (
        $error instanceof mysqli_sql_exception &&
        $error->getCode() == 1062
    ) {

        showMessage(
            "Duplicate Roll Number",
            "This roll number is already registered. Please use a different roll number."
        );

    } elseif (
        $error instanceof Exception &&
        !($error instanceof mysqli_sql_exception)
    ) {

        // Display controlled messages generated by our admission code

        showMessage(
            "Admission Could Not Be Completed",
            $error->getMessage()
        );

    } else {

        // Hide unexpected technical errors

        showMessage(
            "Admission Could Not Be Completed",
            "Something went wrong. Please try again later."
        );

    }

}

$conn->close();

?>
