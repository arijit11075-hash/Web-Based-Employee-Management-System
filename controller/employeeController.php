<?php
require_once "../model/session.php";
require_once "../model/userModel.php";
require_once "../model/employeeModel.php";

// Only a manager or a supervisor may come here
requireRole(["manager", "supervisor"], "../view/login.php");

$role   = $_SESSION["role"];
$userId = (int)$_SESSION["user_id"];
$page   = ($role === "manager") ? "../view/manager.php" : "../view/supervisor.php";

// The form was not submitted, or it did not come from our own page
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !checkCsrfToken($_POST["csrf"] ?? "")) {
    $_SESSION["errors"] = ["Invalid request. Please try again."];
    header("Location: " . $page);
    exit();
}

$action = $_POST["action"] ?? "";
$id     = (int)($_POST["id"] ?? 0);
$old    = null;

// Update and delete need an employee that exists (a supervisor: only the own team)
if ($action === "update" || $action === "delete") {
    $old = getEmployeeById($id);
    if (!$old || ($role === "supervisor" && (int)$old["supervisor_id"] !== $userId)) {
        $_SESSION["errors"] = ["Employee not found."];
        header("Location: " . $page);
        exit();
    }
}

// ---------- DELETE ----------
if ($action === "delete") {
    if (deleteEmployee($old["user_id"])) {
        $_SESSION["success"] = "Employee deleted successfully!";
    } else {
        $_SESSION["errors"] = ["Could not delete the employee."];
    }
}

// ---------- ADD or UPDATE ----------
if ($action === "add" || $action === "update") {

    // Step 1: read and clean
    $name       = trim($_POST["name"] ?? "");
    $email      = trim($_POST["email"] ?? "");
    $department = trim($_POST["department"] ?? "");
    $password   = $_POST["password"] ?? "";

    if ($role === "supervisor") {
        $supervisorId = $userId;                              // own team
    } else {
        $supervisorId = (int)($_POST["supervisor_id"] ?? 0);
        if ($supervisorId === 0) {
            $supervisorId = null;                             // Unassigned
        }
    }

    // Step 2: validate
    $errors = [];
    if (!preg_match("/^[a-zA-Z .'-]{3,100}$/", $name)) {
        $errors[] = "Name must be 3 to 100 letters.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address.";
    } elseif (emailExists($email, $old["user_id"] ?? 0)) {
        $errors[] = "This email is already registered.";
    }
    if (!in_array($department, getAllowedDepartments())) {
        $errors[] = "Please select a valid department.";
    }
    if ($role === "manager" && $supervisorId !== null
        && !in_array($supervisorId, array_column(getSupervisors(), "id"))) {
        $errors[] = "Selected supervisor is invalid.";
    }
    if ($action === "add" && strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    // Step 3: save, or keep the errors in the session
    if ($errors) {
        $_SESSION["errors"] = $errors;
        if ($action === "update") {
            $page .= "?edit=" . $id;
        }
    } elseif ($action === "add") {
        if (addEmployee($name, $email, $department, $password, $supervisorId)) {
            $_SESSION["success"] = "Employee added successfully!";
        } else {
            $_SESSION["errors"] = ["Could not save the employee."];
        }
    } else {
        if (updateEmployee($id, $old["user_id"], $name, $email, $department, $supervisorId)) {
            $_SESSION["success"] = "Employee updated successfully!";
        } else {
            $_SESSION["errors"] = ["Could not update the employee."];
        }
    }
}

// Post / Redirect / Get
header("Location: " . $page);
exit();
?>
