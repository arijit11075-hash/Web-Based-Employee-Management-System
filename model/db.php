<?php
// Database connection
function connectDB()
{
    $host = "localhost";
    $user = "root";
    $pass = "";
    $db   = "ems_db";

    try {
        $conn = new mysqli($host, $user, $pass, $db);
        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (mysqli_sql_exception $e) {
        die("Database connection failed.");
    }
}
?>
