
<?php
session_start();

require_once "db.php";

// Only logged-in students can access this page
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Student"
) {
    header("Location: login.php");
    exit();
}

// Get all uploaded homework
$stmt = $conn->prepare(
    "SELECT id, title, description, uploaded_at
     FROM homework
     ORDER BY uploaded_at DESC"
);

$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Student Homework | Oakwood Boarding Institute</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        .homework-container {
            max-width: 1000px;
            margin: 60px auto;
            padding: 30px;
        }

        .homework-heading {
            margin-bottom: 30px;
        }

        .homework-heading h1 {
            color: #172b46;
            margin-bottom: 10px;
        }

        .homework-card {
            background: #ffffff;
            padding: 25px;
            margin-bottom: 20px;
            border-radius: 10px;
            border: 1px solid #e5e0d7;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .homework-card h2 {
            color: #172b46;
            margin-bottom: 12px;
        }

        .homework-card p {
            color: #666666;
            line-height: 1.6;
        }

        .homework-date {
            font-size: 13px;
            color: #96743a;
            margin: 12px 0;
        }

        .download-button {
            display: inline-block;
            padding: 11px 20px;
            background: #172b46;
            color: #ffffff;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            margin-top: 10px;
        }

        .download-button:hover {
            background: #96743a;
        }

        .empty-message {
            background: #f8f6f1;
            padding: 25px;
            border-radius: 8px;
            color: #666666;
        }

        .back-link {
            display: inline-block;
            margin-top: 25px;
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

            <a href="student-dashboard.php">Dashboard</a>

            <a href="student-homework.php">Homework</a>

            <a href="logout.php">Logout</a>

        </nav>

    </header>


    <!-- HOMEWORK CONTENT -->

    <main>

        <section class="homework-container">

            <div class="homework-heading">

                <span class="eyebrow">STUDENT PORTAL</span>

                <h1>My Homework</h1>

                <p>
                    View your assignments and download the
                    homework documents uploaded by your Warden.
                </p>

            </div>


            <?php if ($result->num_rows > 0): ?>

                <?php while ($homework = $result->fetch_assoc()): ?>

                    <div class="homework-card">

                        <h2>
                            <?php echo htmlspecialchars($homework["title"]); ?>
                        </h2>

                        <p>
                            <?php
                            echo nl2br(
                                htmlspecialchars(
                                    $homework["description"] ?? ""
                                )
                            );
                            ?>
                        </p>

                        <div class="homework-date">

                            Uploaded on:

                            <?php
                            echo date(
                                "d M Y, h:i A",
                                strtotime($homework["uploaded_at"])
                            );
                            ?>

                        </div>

                        <a class="download-button"
                           href="download-homework.php?id=<?php echo (int)$homework["id"]; ?>">

                            Download Homework

                        </a>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty-message">

                    <h3>No Homework Available</h3>

                    <p>
                        Your Warden has not uploaded any homework yet.
                        Please check again later.
                    </p>

                </div>

            <?php endif; ?>

            <a href="student-dashboard.php" class="back-link">
                ← Back to Student Dashboard
            </a>

        </section>

    </main>

</body>

</html>

<?php
$stmt->close();
?>

