<?php
require_once "../model/session.php";
require_once "../model/employeeModel.php";
require_once "../model/attendanceModel.php";

requireRole(["employee"], "../view/login.php");

$userId = (int)$_SESSION["user_id"];
$emp = getEmployeeByUserId($userId);

if (!$emp) {
    $_SESSION["errors"] = ["Employee profile not found."];
    header("Location: ../view/employee.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!checkCsrfToken($_POST["csrf"] ?? "")) {
        $_SESSION["errors"] = ["Invalid form token. Please try again."];
        header("Location: ../view/employee.php");
        exit();
    }

    $action = $_POST["action"] ?? "";
    $empId = (int)$emp["id"];
    $today = getTodayAttendance($empId);

    // Check in
    if ($action === "checkin") {
        if ($today) {
            $_SESSION["errors"] = ["You have already checked in today."];
        } elseif (checkInEmployee($empId)) {
            $_SESSION["success"] = "Checked in successfully!";
        } else {
            $_SESSION["errors"] = ["Could not record check-in."];
        }
    // Check out
    } elseif ($action === "checkout") {
        if (!$today) {
            $_SESSION["errors"] = ["Please check in first."];
        } elseif ($today["check_out"] !== null) {
            $_SESSION["errors"] = ["You have already checked out today."];
        } elseif (checkOutEmployee($empId)) {
            $_SESSION["success"] = "Checked out successfully!";
        } else {
            $_SESSION["errors"] = ["Could not record check-out."];
        }
    }
}

header("Location: ../view/employee.php#attendance");
exit();
?>
