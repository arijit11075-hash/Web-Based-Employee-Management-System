<?php
require_once "../model/session.php";
require_once "../model/userModel.php";
require_once "../model/employeeModel.php";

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

// Helper to verify CSRF header on state-changing requests
function requireApiCsrf()
{
    $token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
    if (!checkCsrfToken($token)) {
        http_response_code(403);
        echo json_encode(["error" => "Invalid CSRF token"]);
        exit();
    }
}

// Helper to send only needed employee fields (never user_id/password)
function formatEmployeeOutput($row)
{
    return [
        "id"              => (int)$row["id"],
        "emp_code"        => $row["emp_code"],
        "name"            => $row["name"],
        "email"           => $row["email"],
        "department"      => $row["department"],
        "supervisor_id"   => $row["supervisor_id"] !== null ? (int)$row["supervisor_id"] : null,
        "supervisor_name" => $row["supervisor_name"] ?? ""
    ];
}

try {
    // ---------- GET (Read all, search with ?q=, or read one with ?id=) ----------
    if ($method === "GET") {
        if (isset($_GET["id"])) {
            $id = (int)$_GET["id"];
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(["error" => "Invalid employee id"]);
                exit();
            }

            $emp = getEmployeeById($id);
            if (!$emp) {
                http_response_code(404);
                echo json_encode(["error" => "Employee not found"]);
                exit();
            }

            // Authorisation check (403)
            if ($role === "supervisor" && (int)$emp["supervisor_id"] !== $userId) {
                http_response_code(403);
                echo json_encode(["error" => "Not allowed"]);
                exit();
            }
            if ($role === "employee" && (int)$emp["user_id"] !== $userId) {
                http_response_code(403);
                echo json_encode(["error" => "Not allowed"]);
                exit();
            }

            echo json_encode(formatEmployeeOutput($emp));
            exit();
        }

        $q = trim($_GET["q"] ?? "");
        $out = [];

        if ($role === "employee") {
            $own = getEmployeeByUserId($userId);
            if ($own) {
                $out[] = formatEmployeeOutput($own);
            }
            echo json_encode($out);
            exit();
        }

        $supScope = ($role === "supervisor") ? $userId : null;
        if ($q !== "") {
            $rows = searchEmployees($q, $supScope);
        } elseif ($supScope !== null) {
            $rows = getEmployeesBySupervisor($supScope);
        } else {
            $rows = getEmployees();
        }

        foreach ($rows as $row) {
            $out[] = formatEmployeeOutput($row);
        }

        echo json_encode($out);
        exit();
    }

    // ---------- POST (Create employee) ----------
    if ($method === "POST") {
        if ($role !== "manager" && $role !== "supervisor") {
            http_response_code(403);
            echo json_encode(["error" => "Not allowed"]);
            exit();
        }
        requireApiCsrf();

        $data = json_decode(file_get_contents("php://input"), true);
        if (!is_array($data)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body"]);
            exit();
        }

        $name       = trim($data["name"] ?? "");
        $email      = trim($data["email"] ?? "");
        $department = trim($data["department"] ?? "");
        $password   = $data["password"] ?? "";
        $supId      = ($role === "supervisor") ? $userId : (isset($data["supervisor_id"]) && $data["supervisor_id"] !== "" ? (int)$data["supervisor_id"] : null);

        if ($name === "" || strlen($name) < 3 || strlen($name) > 100 || !preg_match("/^[a-zA-Z .'-]+$/", $name)) {
            http_response_code(400);
            echo json_encode(["error" => "Name must be 3 to 100 letters/spaces"]);
            exit();
        }
        if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid email address"]);
            exit();
        }
        if (emailExists($email)) {
            http_response_code(400);
            echo json_encode(["error" => "Email is already registered"]);
            exit();
        }
        if (!in_array($department, getAllowedDepartments(), true)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid department"]);
            exit();
        }
        if (strlen($password) < 6) {
            http_response_code(400);
            echo json_encode(["error" => "Password must be at least 6 characters"]);
            exit();
        }
        if ($role === "manager" && $supId !== null) {
            $validIds = [];
            foreach (getSupervisors() as $sup) {
                $validIds[] = (int)$sup["id"];
            }
            if (!in_array($supId, $validIds, true)) {
                http_response_code(400);
                echo json_encode(["error" => "Invalid supervisor_id"]);
                exit();
            }
        }

        $newId = addEmployee([
            "name"          => $name,
            "email"         => $email,
            "department"    => $department,
            "password"      => $password,
            "supervisor_id" => $supId
        ]);

        if (!$newId) {
            http_response_code(500);
            echo json_encode(["error" => "Could not create employee"]);
            exit();
        }

        $created = getEmployeeById($newId);
        http_response_code(201);
        echo json_encode(formatEmployeeOutput($created));
        exit();
    }

    // ---------- PUT (Update employee) ----------
    if ($method === "PUT") {
        if ($role !== "manager" && $role !== "supervisor") {
            http_response_code(403);
            echo json_encode(["error" => "Not allowed"]);
            exit();
        }
        requireApiCsrf();

        $id = (int)($_GET["id"] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid employee id"]);
            exit();
        }

        $existing = getEmployeeById($id);
        if (!$existing) {
            http_response_code(404);
            echo json_encode(["error" => "Employee not found"]);
            exit();
        }
        if ($role === "supervisor" && (int)$existing["supervisor_id"] !== $userId) {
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

        $name       = trim($data["name"] ?? "");
        $email      = trim($data["email"] ?? "");
        $department = trim($data["department"] ?? "");
        $supId      = ($role === "supervisor") ? $userId : (array_key_exists("supervisor_id", $data) && $data["supervisor_id"] !== "" && $data["supervisor_id"] !== null ? (int)$data["supervisor_id"] : null);

        if ($name === "" || strlen($name) < 3 || strlen($name) > 100 || !preg_match("/^[a-zA-Z .'-]+$/", $name)) {
            http_response_code(400);
            echo json_encode(["error" => "Name must be 3 to 100 letters/spaces"]);
            exit();
        }
        if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid email address"]);
            exit();
        }
        if (emailExists($email, (int)$existing["user_id"])) {
            http_response_code(400);
            echo json_encode(["error" => "Email is already registered"]);
            exit();
        }
        if (!in_array($department, getAllowedDepartments(), true)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid department"]);
            exit();
        }
        if ($role === "manager" && $supId !== null) {
            $validIds = [];
            foreach (getSupervisors() as $sup) {
                $validIds[] = (int)$sup["id"];
            }
            if (!in_array($supId, $validIds, true)) {
                http_response_code(400);
                echo json_encode(["error" => "Invalid supervisor_id"]);
                exit();
            }
        }

        updateEmployee([
            "id"            => $id,
            "name"          => $name,
            "email"         => $email,
            "department"    => $department,
            "supervisor_id" => $supId
        ]);

        $updated = getEmployeeById($id);
        echo json_encode(formatEmployeeOutput($updated));
        exit();
    }

    // ---------- DELETE (Remove employee) ----------
    if ($method === "DELETE") {
        if ($role !== "manager" && $role !== "supervisor") {
            http_response_code(403);
            echo json_encode(["error" => "Not allowed"]);
            exit();
        }
        requireApiCsrf();

        $id = (int)($_GET["id"] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid employee id"]);
            exit();
        }

        $existing = getEmployeeById($id);
        if (!$existing) {
            http_response_code(404);
            echo json_encode(["error" => "Employee not found"]);
            exit();
        }
        if ($role === "supervisor" && (int)$existing["supervisor_id"] !== $userId) {
            http_response_code(403);
            echo json_encode(["error" => "Not allowed"]);
            exit();
        }

        deleteEmployee($id);
        http_response_code(204);
        exit();
    }

    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Server error"]);
}
?>
