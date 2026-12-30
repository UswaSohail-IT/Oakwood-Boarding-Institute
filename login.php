
<?php

// ==============================================
// OAKWOOD BOARDING INSTITUTE
// LAB 11 - USER AUTHENTICATION
// LAB 15 - SECURITY IMPLEMENTATION
// ==============================================


// ==============================================
// 1. SECURE SESSION CONFIGURATION
// ==============================================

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

require_once "db.php";

$error = "";


// ==============================================
// 2. GENERATE CSRF TOKEN
// ==============================================

if (empty($_SESSION["csrf_token"])) {

    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

}


// ==============================================
// 3. INITIALIZE LOGIN ATTEMPT LIMIT
// ==============================================

if (!isset($_SESSION["login_attempts"])) {

    $_SESSION["login_attempts"] = 0;

}

if (!isset($_SESSION["login_lock_until"])) {

    $_SESSION["login_lock_until"] = 0;

}


// ==============================================
// 4. PROCESS LOGIN FORM
// ==============================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Check CSRF token

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["csrf_token"], $submittedToken)
    ) {

        $error = "Invalid request. Please refresh the page and try again.";

    } else {

        // Check whether login is temporarily locked

        if (time() < $_SESSION["login_lock_until"]) {

            $error = "Too many unsuccessful attempts. Please try again after 15 minutes.";

        } else {

            // Reset expired login lock

            if (time() >= $_SESSION["login_lock_until"]) {

                if ($_SESSION["login_lock_until"] > 0) {

                    $_SESSION["login_attempts"] = 0;
                    $_SESSION["login_lock_until"] = 0;

                }

            }


            // Collect login information

            $role = $_POST["role"] ?? "";
            $username = trim($_POST["username"] ?? "");
            $password = $_POST["password"] ?? "";


            // ==================================
            // 5. VALIDATE SELECTED ROLE
            // ==================================

            if (!in_array(
                $role,
                ["Student", "Parent", "Warden"],
                true
            )) {

                $error = "Please select a valid role.";

            } elseif ($username === "" || $password === "") {

                $error = "Please enter your username and password.";

            } else {


                // ==================================
                // 6. SELECT USER FROM DATABASE
                // ==================================

                try {

                    if ($role === "Student") {

                        $query = "
                            SELECT id, name, roll_no, password_hash
                            FROM students
                            WHERE roll_no = ?
                        ";

                    } elseif ($role === "Parent") {

                        $query = "
                            SELECT id, parent_name, email, password_hash
                            FROM parents
                            WHERE email = ?
                        ";

                    } else {

                        $query = "
                            SELECT id, warden_name, email, password_hash
                            FROM wardens
                            WHERE email = ?
                        ";

                    }


                    // ==================================
                    // 7. PREPARED STATEMENT
                    // ==================================

                    $stmt = $conn->prepare($query);

                    $stmt->bind_param("s", $username);

                    $stmt->execute();

                    $result = $stmt->get_result();


                    // ==================================
                    // 8. VERIFY USER PASSWORD
                    // ==================================

                    if ($result->num_rows === 1) {

                        $user = $result->fetch_assoc();

                        if (
                            !empty($user["password_hash"]) &&
                            password_verify(
                                $password,
                                $user["password_hash"]
                            )
                        ) {

                            // Reset unsuccessful attempts

                            $_SESSION["login_attempts"] = 0;
                            $_SESSION["login_lock_until"] = 0;


                            // Regenerate session ID after login

                            session_regenerate_id(true);


                            // Save user session information

                            $_SESSION["user_id"] = $user["id"];
                            $_SESSION["role"] = $role;


                            // ==================================
                            // 9. ROLE-BASED REDIRECTION
                            // ==================================

                            if ($role === "Student") {

                                $_SESSION["user_name"] = $user["name"];

                                $stmt->close();

                                header("Location: student-dashboard.php");

                                exit();

                            } elseif ($role === "Parent") {

                                $_SESSION["user_name"] = $user["parent_name"];

                                $stmt->close();

                                header("Location: parent-dashboard.php");

                                exit();

                            } else {

                                $_SESSION["user_name"] = $user["warden_name"];

                                $stmt->close();

                                header("Location: admin.php");

                                exit();

                            }

                        }

                    }


                    // Close database statement

                    $stmt->close();


                    // ==================================
                    // 10. HANDLE INVALID LOGIN
                    // ==================================

                    $error = "Invalid username or password.";

                    $_SESSION["login_attempts"]++;


                    // Lock login after five failures

                    if ($_SESSION["login_attempts"] >= 5) {

                        $_SESSION["login_lock_until"] = time() + 900;

                        $error = "Too many unsuccessful attempts. Please try again after 15 minutes.";

                    }


                } catch (Throwable $exception) {

                    // Save technical error privately

                    error_log(
                        "Oakwood login error: " .
                        $exception->getMessage()
                    );

                    // Do not expose database information

                    $error = "Unable to process login. Please try again later.";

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

    <title>Oakwood Login</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

<div class="container"
     style="max-width:450px; margin:60px auto; padding:30px;">

    <h1>Oakwood Login</h1>

    <p>Login to your account</p>


    <!-- ==================================
         DISPLAY ERROR MESSAGE
    =================================== -->

    <?php if ($error !== ""): ?>

        <p style="color:red;">

            <?php
            echo htmlspecialchars(
                $error,
                ENT_QUOTES,
                "UTF-8"
            );
            ?>

        </p>

    <?php endif; ?>


    <!-- ==================================
         LOGIN FORM
    =================================== -->

    <form method="POST" action="login.php">

        <!-- CSRF SECURITY TOKEN -->

        <input type="hidden"
               name="csrf_token"
               value="<?php echo htmlspecialchars(
                   $_SESSION["csrf_token"],
                   ENT_QUOTES,
                   "UTF-8"
               ); ?>">


        <label for="role">Select Your Role</label>

        <select name="role" id="role" required>

            <option value="">Choose Role</option>

            <option value="Student">Student</option>

            <option value="Parent">Parent</option>

            <option value="Warden">Warden</option>

        </select>


        <br><br>


        <label for="username" id="usernameLabel">

            Username / Email

        </label>

        <input type="text"
               name="username"
               id="username"
               placeholder="Enter your email"
               autocomplete="username"
               required>


        <br><br>


        <label for="password">Password</label>

        <input type="password"
               name="password"
               id="password"
               placeholder="Enter your password"
               autocomplete="current-password"
               required>


        <br>


        <!-- SHOW PASSWORD OPTION -->

        <label style="margin-top:10px;">

            <input type="checkbox"
                   onchange="toggleLoginPassword(this)">

            Show Password

        </label>


        <br><br>


        <button type="submit">Login</button>

    </form>


    <p>

        <a href="index.html">Back to Home</a>

    </p>

</div>


<!-- ==================================
     JAVASCRIPT
     ROLE FIELD AND PASSWORD VISIBILITY
=================================== -->

<script>

const roleSelect = document.getElementById("role");

const usernameLabel = document.getElementById("usernameLabel");

const usernameInput = document.getElementById("username");


function updateUsernameField() {

    if (roleSelect.value === "Student") {

        usernameLabel.textContent = "Student Roll Number";

        usernameInput.placeholder = "OAK-2023-001";

    } else {

        usernameLabel.textContent = "Username / Email";

        usernameInput.placeholder = "Enter your email";

    }

}


roleSelect.addEventListener("change", updateUsernameField);


function toggleLoginPassword(checkbox) {

    const passwordField = document.getElementById("password");

    passwordField.type = checkbox.checked ? "text" : "password";

}

</script>

</body>
</html>
