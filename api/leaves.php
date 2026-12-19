<?php
require_once "../model/session.php";
require_once "../model/employeeModel.php";
require_once "../model/leaveModel.php";

startAppSession();
header("Content-Type: application/json");

// 1. Authentication check (401)
if (!isset($_SESSION["user_id"], $_SESSION["role"])) {
    http_response_code(401);
    echo json_encode(["error" => "Please log in"]);
    exit();
}

$role   = $_SESSION["role"];
$userId = (int)$_SESSION["user_id"];
$method = $_SERVER["REQUEST_METHOD"];

function requireLeaveApiCsrf()
{
    $token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
    if (!checkCsrfToken($token)) {
        http_response_code(403);
        echo json_encode(["error" => "Invalid CSRF token"]);
        exit();
    }
}

try {
    // ---------- GET (Role-filtered leave list or one leave with ?id=) ----------
    if ($method === "GET") {
        if (isset($_GET["id"])) {
            $id = (int)$_GET["id"];
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(["error" => "Invalid leave id"]);
                exit();
            }

            $leave = getLeaveById($id);
            if (!$leave) {
                http_response_code(404);
                echo json_encode(["error" => "Leave request not found"]);
                exit();
            }

            if ($role === "supervisor" && (int)$leave["supervisor_id"] !== $userId) {
                http_response_code(403);
                echo json_encode(["error" => "Not allowed"]);
                exit();
            }
            if ($role === "employee" && (int)$leave["user_id"] !== $userId) {
                http_response_code(403);
                echo json_encode(["error" => "Not allowed"]);
                exit();
            }

            echo json_encode([
                "id"            => (int)$leave["id"],
                "employee_code" => $leave["emp_code"],
                "employee_name" => $leave["employee_name"],
                "days"          => (int)$leave["days"],
                "reason"        => $leave["reason"],
                "document_name" => $leave["document_name"],
                "status"        => $leave["status"]
            ]);
            exit();
        }

        if ($role === "manager") {
            $rows = getAllLeaves();
        } elseif ($role === "supervisor") {
            $rows = getLeavesBySupervisor($userId);
        } else {
            $emp = getEmployeeByUserId($userId);
            $rows = $emp ? getLeavesByEmployee((int)$emp["id"]) : [];
        }

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                "id"            => (int)$row["id"],
                "employee_name" => $row["employee_name"] ?? $_SESSION["name"],
                "days"          => (int)$row["days"],
                "reason"        => $row["reason"],
                "document_name" => $row["document_name"],
                "status"        => $row["status"]
            ];
        }

        echo json_encode($out);
        exit();
    }

    // ---------- POST (Employee submits leave via JSON) ----------
    if ($method === "POST") {
        if ($role !== "employee") {
            http_response_code(403);
            echo json_encode(["error" => "Only employees can apply for leave"]);
            exit();
        }
        requireLeaveApiCsrf();

        $emp = getEmployeeByUserId($userId);
        if (!$emp) {
            http_response_code(404);
            echo json_encode(["error" => "Employee profile not found"]);
            exit();
        }

        $data = json_decode(file_get_contents("php://input"), true);
        if (!is_array($data)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body"]);
            exit();
        }

        $days   = $data["days"] ?? "";
        $reason = trim($data["reason"] ?? "");

        if (filter_var($days, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 30]]) === false) {
            http_response_code(400);
            echo json_encode(["error" => "Days must be a whole number from 1 to 30"]);
            exit();
        }
        if (strlen($reason) < 5 || strlen($reason) > 200) {
            http_response_code(400);
            echo json_encode(["error" => "Reason must be 5 to 200 characters"]);
            exit();
        }

        $newId = addLeaveRequest([
            "employee_id"   => (int)$emp["id"],
            "days"          => (int)$days,
            "reason"        => $reason,
            "document_name" => ""
        ]);

        if (!$newId) {
            http_response_code(500);
            echo json_encode(["error" => "Could not create leave request"]);
            exit();
        }

        http_response_code(201);
        echo json_encode([
            "id"     => (int)$newId,
            "days"   => (int)$days,
            "reason" => $reason,
            "status" => "Pending"
        ]);
        exit();
    }

    // ---------- PUT (Manager or owning Supervisor approves/rejects leave) ----------
    if ($method === "PUT") {
        if ($role !== "manager" && $role !== "supervisor") {
            http_response_code(403);
            echo json_encode(["error" => "Not allowed"]);
            exit();
        }
        requireLeaveApiCsrf();

        $id = (int)($_GET["id"] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid leave id"]);
            exit();
        }

        $leave = getLeaveById($id);
        if (!$leave) {
            http_response_code(404);
            echo json_encode(["error" => "Leave request not found"]);
            exit();
        }
        if ($role === "supervisor" && (int)$leave["supervisor_id"] !== $userId) {
            http_response_code(403);
            echo json_encode(["error" => "Not allowed"]);
            exit();
        }

        $data = json_decode(file_get_contents("php://input"), true);
        if (!is_array($data)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body"]);
            exit();
        }

        $status = trim($data["status"] ?? "");
        if (!in_array($status, ["Approved", "Rejected"], true)) {
            http_response_code(400);
            echo json_encode(["error" => "Status must be Approved or Rejected"]);
            exit();
        }

        updateLeaveStatus($id, $status);

        $supScope = ($role === "supervisor") ? $userId : null;
        $stats = getDashboardStats($supScope);

        echo json_encode([
            "id"             => $id,
            "status"         => $status,
            "pending_leaves" => $stats["pending_leaves"]
        ]);
        exit();
    }

    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Server error"]);
}
?>
