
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

// Check Student login
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Student"
) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard - Oakwood</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        .student-container {
            max-width: 850px;
            margin: 60px auto;
            padding: 30px;
        }

        .dashboard-section {
            background: #ffffff;
            padding: 25px;
            margin-top: 30px;
            border: 1px solid #e5e0d7;
            border-radius: 10px;
        }

        .dashboard-section h2 {
            color: #172b46;
            margin-bottom: 15px;
        }

        .notice-card,
        .fee-card {
            background: #f8f6f1;
            padding: 18px;
            margin-bottom: 15px;
            border-radius: 7px;
            border-left: 4px solid #96743a;
        }

        .notice-card h3 {
            color: #172b46;
            margin-bottom: 8px;
        }

        .notice-date {
            font-size: 13px;
            color: #96743a;
        }

        .fee-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .fee-table th,
        .fee-table td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        .fee-table th {
            background: #172b46;
            color: white;
        }

        .paid {
            color: green;
            font-weight: bold;
        }

        .unpaid {
            color: red;
            font-weight: bold;
        }

        .dashboard-message {
            padding: 15px;
            background: #f8f6f1;
            border-radius: 6px;
        }

        .dashboard-link {
            display: inline-block;
            margin-top: 20px;
            margin-right: 15px;
            color: #96743a;
            font-weight: bold;
            text-decoration: none;
        }

    </style>

</head>

<body>

<main class="student-container">

    <h1>Student Dashboard</h1>

    <h3>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["user_name"]); ?>!
    </h3>

    <p>You are successfully logged in as a Student.</p>


    <!-- School Notices -->

    <section class="dashboard-section">

        <h2>School Notices</h2>

        <p>Latest announcements from Oakwood Boarding Institute.</p>

        <div id="noticesResult" class="dashboard-message">
            Loading notices...
        </div>

    </section>


    <!-- Student Fee Details -->

    <section class="dashboard-section">

        <h2>My Fee Details</h2>

        <p>View your current fee information.</p>

        <div id="feesResult" class="dashboard-message">
            Loading fee details...
        </div>

    </section>


    <!-- Dashboard Links -->

    <a href="student-homework.php" class="dashboard-link">
        View Homework
    </a>

    <a href="submit-homework.php" class="dashboard-link">
        Submit Homework
    </a>

    <a href="logout.php" class="dashboard-link">
        Logout
    </a>

</main>


<script>

// Load School Notices using Fetch API

const noticesResult = document.getElementById("noticesResult");

fetch("api/get_notices.php")

    .then(response => {
        if (!response.ok) {
            throw new Error("Unable to retrieve notices.");
        }
        return response.json();
    })

    .then(data => {

        noticesResult.replaceChildren();

        if (!data.success || !data.notices || data.notices.length === 0) {

            noticesResult.textContent = "No notices are available.";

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
            date.textContent = "Published: " + notice.created_at;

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


// Load Student Fee Details using Fetch API

const feesResult = document.getElementById("feesResult");

fetch("api/get_fees.php")

    .then(response => {
        if (!response.ok) {
            throw new Error("Unable to retrieve fee details.");
        }
        return response.json();
    })

    .then(data => {

        feesResult.replaceChildren();

        if (!data.success || !data.fees || data.fees.length === 0) {

            feesResult.textContent = "No fee records are available.";

            return;
        }

        const table = document.createElement("table");
        table.className = "fee-table";

        const thead = document.createElement("thead");
        const headingRow = document.createElement("tr");

        ["Month", "Amount (Rs.)", "Status"].forEach(label => {

            const th = document.createElement("th");
            th.textContent = label;
            headingRow.appendChild(th);

        });

        thead.appendChild(headingRow);
        table.appendChild(thead);

        const tbody = document.createElement("tbody");

        data.fees.forEach(fee => {

            const row = document.createElement("tr");

            const monthCell = document.createElement("td");
            monthCell.textContent = fee.month;

            const amountCell = document.createElement("td");
            amountCell.textContent =
                Number(fee.amount).toLocaleString("en-PK");

            const statusCell = document.createElement("td");
            statusCell.textContent = fee.status;

            const status = String(fee.status).toLowerCase();

            if (["paid", "unpaid"].includes(status)) {
                statusCell.className = status;
            }

            row.appendChild(monthCell);
            row.appendChild(amountCell);
            row.appendChild(statusCell);

            tbody.appendChild(row);

        });

        table.appendChild(tbody);
        feesResult.appendChild(table);

    })

    .catch(error => {

        feesResult.textContent =
            "Unable to load fee details. Please try again.";

        console.error(error);

    });

</script>

</body>
</html>
