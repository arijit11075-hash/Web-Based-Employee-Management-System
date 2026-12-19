<?php
// Database connection (MySQLi procedural style)
function connectDB()
{
    $host = "localhost";
    $user = "root";
    $pass = "";
    $db   = "ems_db";

    try {
        $conn = mysqli_connect($host, $user, $pass, $db);
        mysqli_set_charset($conn, "utf8mb4");
        return $conn;
    } catch (mysqli_sql_exception $e) {
        die("Database connection failed.");
    }
}
?>
