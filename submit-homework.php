
<?php
session_start();
require_once "db.php";

// Only logged-in students can submit homework
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Student"
) {
    header("Location: login.php");
    exit();
}

$message = "";
$messageType = "";

// Get available homework
$homeworkQuery = $conn->query(
    "SELECT id, title FROM homework ORDER BY uploaded_at DESC"
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $homeworkId = filter_input(
        INPUT_POST,
        "homework_id",
        FILTER_VALIDATE_INT
    );

    if (!$homeworkId || $homeworkId < 1) {

        $message = "Please select a valid homework assignment.";
        $messageType = "error";

    } elseif (
        !isset($_FILES["submission_file"]) ||
        $_FILES["submission_file"]["error"] !== UPLOAD_ERR_OK
    ) {

        $message = "Please select your PDF assignment.";
        $messageType = "error";

    } else {

        $file = $_FILES["submission_file"];

        // Maximum file size: 2 MB
        $maxSize = 2 * 1024 * 1024;

        if ($file["size"] > $maxSize) {

            $message = "File size must not exceed 2 MB.";
            $messageType = "error";

        } else {

            // Verify PDF file type
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($file["tmp_name"]);

            if ($mimeType !== "application/pdf") {

                $message = "Only PDF files are allowed.";
                $messageType = "error";

            } else {

                // Confirm homework exists
                $check = $conn->prepare(
                    "SELECT id FROM homework WHERE id = ?"
                );

                $check->bind_param("i", $homeworkId);
                $check->execute();

                $homeworkExists = $check->get_result()->num_rows === 1;
                $check->close();

                if (!$homeworkExists) {

                    $message = "Selected homework was not found.";
                    $messageType = "error";

                } else {

                    $uploadDirectory = __DIR__ . "/uploads/submissions/";

                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }

                    $newFileName = bin2hex(random_bytes(16)) . ".pdf";

                    $destination = $uploadDirectory . $newFileName;

                    $relativePath = "uploads/submissions/" . $newFileName;

                    if (
                        move_uploaded_file(
                            $file["tmp_name"],
                            $destination
                        )
                    ) {

                        $studentId = $_SESSION["user_id"];

                        $stmt = $conn->prepare(
                            "INSERT INTO submissions
                            (homework_id, student_id, file_path)
                            VALUES (?, ?, ?)"
                        );

                        if ($stmt) {

                            $stmt->bind_param(
                                "iis",
                                $homeworkId,
                                $studentId,
                                $relativePath
                            );

                            if ($stmt->execute()) {

                                $message = "Homework submitted successfully!";
                                $messageType = "success";

                            } else {

                                unlink($destination);

                                $message = "Database error. Please try again.";
                                $messageType = "error";
                            }

                            $stmt->close();

                        } else {

                            unlink($destination);

                            $message = "Unable to prepare database query.";
                            $messageType = "error";
                        }

                    } else {

                        $message = "Unable to save your uploaded file.";
                        $messageType = "error";
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Submit Homework | Oakwood Boarding Institute</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        .submission-container {
            max-width: 750px;
            margin: 60px auto;
            padding: 35px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .submission-container h1 {
            color: #172b46;
            margin-bottom: 10px;
        }

        .submission-form {
            margin-top: 25px;
        }

        .submission-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .submission-form select,
        .submission-form input[type="file"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #dddddd;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .submission-form input[type="file"] {
            background: #f8f6f1;
        }

        .upload-message {
            padding: 13px;
            margin-top: 20px;
            border-radius: 6px;
        }

        .success {
            background: #e8f5e9;
            color: #246b35;
        }

        .error {
            background: #ffebee;
            color: #a12626;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #96743a;
            text-decoration: none;
            font-weight: 600;
        }

    </style>

</head>

<body>

    <header class="site-header">

        <a href="index.html" class="brand">

            <span class="brand-mark">O</span>

            <span>
                <strong>OAKWOOD</strong>
                <small>BOARDING INSTITUTE</small>
            </span>

        </a>

        <nav class="main-nav">

            <a href="student-dashboard.php">Dashboard</a>

            <a href="student-homework.php">Homework</a>

            <a href="logout.php">Logout</a>

        </nav>

    </header>


    <main>

        <section class="submission-container">

            <span class="eyebrow">STUDENT PORTAL</span>

            <h1>Submit Your Homework</h1>

            <p>
                Select your assigned homework and upload
                your completed work in PDF format.
            </p>


            <?php if ($message !== ""): ?>

                <div class="upload-message <?php echo htmlspecialchars($messageType); ?>">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>


            <form class="submission-form"
                  method="POST"
                  action="submit-homework.php"
                  enctype="multipart/form-data">

                <label for="homework_id">
                    Select Homework
                </label>

                <select name="homework_id"
                        id="homework_id"
                        required>

                    <option value="">Choose Homework</option>

                    <?php while ($item = $homeworkQuery->fetch_assoc()): ?>

                        <option value="<?php echo (int)$item["id"]; ?>"
                            <?php
                            if (
                                isset($_POST["homework_id"]) &&
                                (int)$_POST["homework_id"] === (int)$item["id"]
                            ) {
                                echo "selected";
                            }
                            ?>>

                            <?php echo htmlspecialchars($item["title"]); ?>

                        </option>

                    <?php endwhile; ?>

                </select>


                <label for="submission_file">
                    Upload Your Completed Homework
                </label>

                <input type="file"
                       id="submission_file"
                       name="submission_file"
                       accept=".pdf,application/pdf"
                       required>

                <small>
                    Only PDF files are allowed.
                    Maximum file size: 2 MB.
                </small>

                <br><br>

                <button type="submit" class="primary-button">
                    Submit Homework
                </button>

            </form>


            <a href="student-homework.php" class="back-link">
                ← Back to Homework
            </a>

        </section>

    </main>

</body>

</html>
