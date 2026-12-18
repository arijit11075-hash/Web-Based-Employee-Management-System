<?php
require_once "../model/session.php";
require_once "../model/userModel.php";
require_once "../model/employeeModel.php";

requireRole(["manager", "supervisor"], "../view/login.php");

$role = $_SESSION["role"];
$userId = (int)$_SESSION["user_id"];
$redirect = ($role === "manager") ? "../view/manager.php" : "../view/supervisor.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!checkCsrfToken($_POST["csrf"] ?? "")) {
        $_SESSION["errors"] = ["Invalid form token. Please try again."];
        header("Location: " . $redirect);
        exit();
    }

    $action = $_POST["action"] ?? "";

    // ---------- DELETE ----------
    if ($action === "delete") {
        $id = (int)($_POST["id"] ?? 0);
        $target = ($id > 0) ? getEmployeeById($id) : null;

        if (!$target) {
            $_SESSION["errors"] = ["Employee not found."];
        } elseif ($role === "supervisor" && (int)$target["supervisor_id"] !== $userId) {
            http_response_code(403);
            $_SESSION["errors"] = ["You can only delete employees in your own team."];
        } elseif (deleteEmployee($id)) {
            $_SESSION["success"] = "Employee deleted successfully!";
        } else {
            $_SESSION["errors"] = ["Could not delete the employee."];
        }
    }

    // ---------- ADD or UPDATE ----------
    elseif ($action === "add" || $action === "update") {
        $id = (int)($_POST["id"] ?? 0);
        $existing = null;

        if ($action === "update") {
            $existing = ($id > 0) ? getEmployeeById($id) : null;
            if (!$existing) {
                $_SESSION["errors"] = ["Employee not found."];
                header("Location: " . $redirect);
                exit();
            }
            if ($role === "supervisor" && (int)$existing["supervisor_id"] !== $userId) {
                http_response_code(403);
                $_SESSION["errors"] = ["You can only update employees in your own team."];
                header("Location: " . $redirect);
                exit();
            }
        }

        $name       = trim($_POST["name"] ?? "");
        $email      = trim($_POST["email"] ?? "");
        $department = trim($_POST["department"] ?? "");
        $password   = $_POST["password"] ?? "";

        // Supervisor can only assign to self; Manager chooses from valid supervisors
        $supervisorId = null;
        if ($role === "supervisor") {
            $supervisorId = $userId;
        } else {
            $rawSup = trim($_POST["supervisor_id"] ?? "");
            if ($rawSup !== "") {
                $supervisorId = (int)$rawSup;
            }
        }

        $errors = [];

        if ($name === "") {
            $errors[] = "Employee name is required.";
        } elseif (!preg_match("/^[a-zA-Z .'-]+$/", $name)) {
            $errors[] = "Name can contain only letters, spaces, dots, hyphens, and apostrophes.";
        } elseif (strlen($name) < 3 || strlen($name) > 100) {
            $errors[] = "Name must be 3 to 100 characters.";
        }

        if ($email === "") {
            $errors[] = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email address.";
        } else {
            $excludeId = ($action === "update" && $existing) ? (int)$existing["user_id"] : 0;
            if (emailExists($email, $excludeId)) {
                $errors[] = "This email is already registered.";
            }
        }

        if (!in_array($department, getAllowedDepartments(), true)) {
            $errors[] = "Please select a valid department.";
        }

        if ($action === "add" && strlen($password) < 6) {
            $errors[] = "Initial password must be at least 6 characters.";
        }

        if ($role === "manager" && $supervisorId !== null) {
            $validIds = [];
            foreach (getSupervisors() as $sup) {
                $validIds[] = (int)$sup["id"];
            }
            if (!in_array($supervisorId, $validIds, true)) {
                $errors[] = "Selected supervisor is invalid.";
            }
        }

        if (!empty($errors)) {
            $_SESSION["errors"] = $errors;
            if ($action === "update") {
                $redirect .= "?edit=" . $id . "#empFormPanel";
            }
        } elseif ($action === "add") {
            $newEmp = [
                "name"          => $name,
                "email"         => $email,
                "department"    => $department,
                "password"      => $password,
                "supervisor_id" => $supervisorId
            ];
            if (addEmployee($newEmp)) {
                $_SESSION["success"] = "Employee added successfully!";
            } else {
                $_SESSION["errors"] = ["Could not save the employee."];
            }
        } else {
            if (
                $existing["name"] === $name &&
                $existing["email"] === $email &&
                $existing["department"] === $department &&
                (int)($existing["supervisor_id"] ?? 0) === (int)($supervisorId ?? 0)
            ) {
                $_SESSION["errors"] = ["No changes were made. Edit a field before clicking Update."];
                $redirect .= "?edit=" . $id . "#empFormPanel";
            } else {
                $updatedEmp = [
                    "id"            => $id,
                    "name"          => $name,
                    "email"         => $email,
                    "department"    => $department,
                    "supervisor_id" => $supervisorId
                ];
                if (updateEmployee($updatedEmp)) {
                    $_SESSION["success"] = "Employee updated successfully!";
                } else {
                    $_SESSION["errors"] = ["Could not update the employee."];
                    $redirect .= "?edit=" . $id . "#empFormPanel";
                }
            }
        }
    }
}

header("Location: " . $redirect);
exit();
?>
