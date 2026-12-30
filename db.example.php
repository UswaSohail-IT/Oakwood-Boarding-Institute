
<?php

$host = "localhost";
$username = "root";
$password = "YOUR_DATABASE_PASSWORD";
$database = "oakwood_boarding";

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database
);

if ($conn->connect_error) {
    die("Database connection failed.");
}

$conn->set_charset("utf8mb4");

?>
