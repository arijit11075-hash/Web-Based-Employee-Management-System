<?php
require_once "../model/session.php";
require_once "../model/employeeModel.php";
require_once "../model/leaveModel.php";

requireLogin("../view/login.php");

$role = $_SESSION["role"];
$userId = (int)$_SESSION["user_id"];

if ($role === "manager") {
    $redirect = "../view/manager.php#leaves";
} elseif ($role === "supervisor") {
    $redirect = "../view/supervisor.php#leaves";
} else {
    $redirect = "../view/employee.php#leaves";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!checkCsrfToken($_POST["csrf"] ?? "")) {
        $_SESSION["errors"] = ["Invalid form token. Please try again."];
        header("Location: " . $redirect);
        exit();
    }

    $action = $_POST["action"] ?? "";

    // ---------- APPLY FOR LEAVE (Employee only) ----------
    if ($action === "apply") {
        if ($role !== "employee") {
            $_SESSION["errors"] = ["Only employees can submit leave requests."];
            header("Location: " . $redirect);
            exit();
        }

        $emp = getEmployeeByUserId($userId);
        if (!$emp) {
            $_SESSION["errors"] = ["Employee profile not found."];
            header("Location: " . $redirect);
            exit();
        }

        $days   = trim($_POST["days"] ?? "");
        $reason = trim($_POST["reason"] ?? "");
        $errors = [];
        $docName = "";

        if ($days === "" || filter_var($days, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 30]]) === false) {
            $errors[] = "Days must be a whole number from 1 to 30.";
        }
        if ($reason === "") {
            $errors[] = "Reason is required.";
        } elseif (strlen($reason) < 5 || strlen($reason) > 200) {
            $errors[] = "Reason must be 5 to 200 characters.";
        }

        // Optional supporting document upload (same rules as basicformvalidationstructure example)
        $hasFile = isset($_FILES["document"]) && $_FILES["document"]["error"] !== UPLOAD_ERR_NO_FILE;
        $tmpPath = "";
        $targetPath = "";

        if ($hasFile) {
            if ($_FILES["document"]["error"] !== UPLOAD_ERR_OK) {
                $errors[] = "Document upload failed.";
            } else {
                $origName = basename($_FILES["document"]["name"]);
                $fileSize = (int)$_FILES["document"]["size"];
                $fileType = $_FILES["document"]["type"];
                $tmpPath  = $_FILES["document"]["tmp_name"];
                $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

                $allowedTypes = ["application/pdf", "image/jpeg", "image/png"];
                $allowedExts  = ["pdf", "jpg", "jpeg", "png"];

                if (!in_array($fileType, $allowedTypes, true) || !in_array($ext, $allowedExts, true)) {
                    $errors[] = "Only PDF, JPG, and PNG documents are allowed.";
                }
                if ($fileSize > 2 * 1024 * 1024) {
                    $errors[] = "Document size must be less than 2 MB.";
                }

                if (empty($errors)) {
                    $safeName = preg_replace("/[^a-zA-Z0-9._-]/", "_", $origName);
                    $docName = time() . "_" . $safeName;
                    $targetPath = "../uploads/" . $docName;
                }
            }
        }

        if (!empty($errors)) {
            $_SESSION["errors"] = $errors;
        } else {
            if ($hasFile && !move_uploaded_file($tmpPath, $targetPath)) {
                $_SESSION["errors"] = ["Could not save uploaded document."];
            } else {
                $leave = [
                    "employee_id"   => (int)$emp["id"],
                    "days"          => (int)$days,
                    "reason"        => $reason,
                    "document_name" => $docName
                ];
                if (addLeaveRequest($leave)) {
                    $_SESSION["success"] = "Leave request submitted successfully!";
                } else {
                    $_SESSION["errors"] = ["Could not submit leave request."];
                }
            }
        }
    }

    // ---------- APPROVE / REJECT (Manager or owning Supervisor) ----------
    elseif ($action === "approve" || $action === "reject") {
        if ($role !== "manager" && $role !== "supervisor") {
            $_SESSION["errors"] = ["You are not allowed to update leave requests."];
            header("Location: " . $redirect);
            exit();
        }

        $id = (int)($_POST["id"] ?? 0);
        $leave = ($id > 0) ? getLeaveById($id) : null;
        $newStatus = ($action === "approve") ? "Approved" : "Rejected";

        if (!$leave) {
            $_SESSION["errors"] = ["Leave request not found."];
        } elseif ($role === "supervisor" && (int)$leave["supervisor_id"] !== $userId) {
            $_SESSION["errors"] = ["You can only review leave requests for your own team."];
        } elseif (updateLeaveStatus($id, $newStatus)) {
            $_SESSION["success"] = "Leave request marked as " . $newStatus . ".";
        } else {
            $_SESSION["errors"] = ["Could not update leave request."];
        }
    }

    // ---------- CANCEL OWN PENDING LEAVE (Employee only) ----------
    elseif ($action === "delete") {
        if ($role !== "employee") {
            $_SESSION["errors"] = ["Only employees can cancel their own pending leave requests."];
            header("Location: " . $redirect);
            exit();
        }

        $id = (int)($_POST["id"] ?? 0);
        $leave = ($id > 0) ? getLeaveById($id) : null;

        if (!$leave || (int)$leave["user_id"] !== $userId) {
            $_SESSION["errors"] = ["Leave request not found."];
        } elseif (deleteLeaveRequest($id)) {
            $_SESSION["success"] = "Pending leave request cancelled.";
        } else {
            $_SESSION["errors"] = ["Only pending leave requests can be cancelled."];
        }
    }
}

header("Location: " . $redirect);
exit();
?>
