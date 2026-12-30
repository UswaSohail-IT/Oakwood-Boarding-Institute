
<?php
session_start();

require_once "db.php";

// Only logged-in Wardens can upload homework
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Warden"
) {
    header("Location: login.php");
    exit();
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");

    // Check homework title
    if ($title === "") {

        $message = "Please enter the homework title.";
        $messageType = "error";

    } elseif (
        !isset($_FILES["homework_file"]) ||
        $_FILES["homework_file"]["error"] !== UPLOAD_ERR_OK
    ) {

        $message = "Please select a PDF file to upload.";
        $messageType = "error";

    } else {

        $file = $_FILES["homework_file"];

        // Maximum file size: 2 MB
        $maxSize = 2 * 1024 * 1024;

        if ($file["size"] > $maxSize) {

            $message = "File size must not exceed 2 MB.";
            $messageType = "error";

        } else {

            // Verify actual file type
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($file["tmp_name"]);

            if ($mimeType !== "application/pdf") {

                $message = "Only PDF files are allowed.";
                $messageType = "error";

            } else {

                // Homework upload folder
                $uploadDirectory = __DIR__ . "/uploads/homework/";

                if (!is_dir($uploadDirectory)) {

                    mkdir($uploadDirectory, 0755, true);
                }

                // Generate a unique file name
                $newFileName = bin2hex(random_bytes(16)) . ".pdf";

                $destination = $uploadDirectory . $newFileName;

                $relativePath = "uploads/homework/" . $newFileName;

                // Move uploaded file into the folder
                if (
                    move_uploaded_file(
                        $file["tmp_name"],
                        $destination
                    )
                ) {

                    // Get logged-in Warden ID
                    $wardenId = $_SESSION["user_id"];

                    // Save homework information in database
                    $stmt = $conn->prepare(
                        "INSERT INTO homework
                        (title, description, file_path, uploaded_by)
                        VALUES (?, ?, ?, ?)"
                    );

                    if ($stmt) {

                        $stmt->bind_param(
                            "sssi",
                            $title,
                            $description,
                            $relativePath,
                            $wardenId
                        );

                        if ($stmt->execute()) {

                            $message = "Homework uploaded successfully!";
                            $messageType = "success";

                        } else {

                            // Remove file if database insertion fails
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

                    $message = "Unable to save the uploaded file.";
                    $messageType = "error";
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

    <title>Upload Homework | Oakwood Boarding Institute</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        .upload-container {
            max-width: 750px;
            margin: 60px auto;
            padding: 35px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .upload-container h1 {
            color: #172b46;
            margin-bottom: 10px;
        }

        .upload-container p {
            color: #666666;
        }

        .upload-form {
            margin-top: 25px;
        }

        .upload-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .upload-form input[type="text"],
        .upload-form textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #dddddd;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .upload-form input[type="file"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 10px;
            background: #f8f6f1;
            border: 1px solid #dddddd;
            border-radius: 6px;
            box-sizing: border-box;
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

    <!-- HEADER -->

    <header class="site-header">

        <a href="index.html" class="brand">

            <span class="brand-mark">O</span>

            <span>
                <strong>OAKWOOD</strong>
                <small>BOARDING INSTITUTE</small>
            </span>

        </a>

        <nav class="main-nav">

            <a href="index.html">Home</a>

            <a href="admin.php">Warden Dashboard</a>

            <a href="logout.php">Logout</a>

        </nav>

    </header>


    <!-- MAIN CONTENT -->

    <main>

        <section class="upload-container">

            <span class="eyebrow">WARDEN PORTAL</span>

            <h1>Upload Homework</h1>

            <p>
                Upload homework assignments in PDF format
                for Oakwood students.
            </p>


            <!-- SUCCESS OR ERROR MESSAGE -->

            <?php if ($message !== ""): ?>

                <div class="upload-message <?php echo htmlspecialchars($messageType); ?>">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>


            <!-- HOMEWORK UPLOAD FORM -->

            <form class="upload-form"
                  action="upload-homework.php"
                  method="POST"
                  enctype="multipart/form-data">

                <label for="title">
                    Homework Title
                </label>

                <input type="text"
                       id="title"
                       name="title"
                       placeholder="Enter homework title"
                       maxlength="150"
                       required>


                <label for="description">
                    Description
                </label>

                <textarea id="description"
                          name="description"
                          rows="4"
                          placeholder="Enter homework instructions"></textarea>


                <label for="homework_file">
                    Select Homework PDF
                </label>

                <input type="file"
                       id="homework_file"
                       name="homework_file"
                       accept=".pdf,application/pdf"
                       required>

                <small>
                    Only PDF files are allowed.
                    Maximum file size: 2 MB.
                </small>

                <br><br>

                <button type="submit" class="primary-button">
                    Upload Homework
                </button>

            </form>


            <a href="admin.php" class="back-link">
                ← Back to Warden Dashboard
            </a>

        </section>

    </main>

</body>

</html>
