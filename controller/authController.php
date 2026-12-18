<?php
require_once "../model/session.php";
require_once "../model/userModel.php";

startAppSession();

// ---------- LOGOUT (POST with CSRF token) ----------
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "logout") {
    if (!checkCsrfToken($_POST["csrf"] ?? "")) {
        http_response_code(403);
        die("Invalid request token.");
    }
    session_unset();
    session_destroy();
    header("Location: ../view/login.php");
    exit();
}

// ---------- LOGIN ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!checkCsrfToken($_POST["csrf"] ?? "")) {
        $_SESSION["errors"] = ["Invalid form token. Please try again."];
        header("Location: ../view/login.php");
        exit();
    }

    // Server-side lockout check (3 failed attempts -> 60 seconds)
    $lockUntil = (int)($_SESSION["lock_until"] ?? 0);
    if ($lockUntil > time()) {
        $remaining = $lockUntil - time();
        $_SESSION["errors"] = ["Too many wrong attempts. Try again in " . $remaining . " seconds."];
        header("Location: ../view/login.php");
        exit();
    }

    $role     = trim($_POST["role"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $errors = [];

    if (!in_array($role, getAllowedRoles(), true)) {
        $errors[] = "Please select a valid role.";
    }
    if ($email === "") {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if ($password === "") {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    if (empty($errors)) {
        $user = checkLogin($email, $password, $role);

        if ($user) {
            // Reset failed login counter and rotate session ID
            unset($_SESSION["login_attempts"], $_SESSION["lock_until"]);
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["name"]    = $user["name"];
            $_SESSION["email"]   = $user["email"];
            $_SESSION["role"]    = $user["role"];

            // Remember last email in a harmless cookie for 7 days (never store password/role)
            $isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
            setcookie("last_email", $user["email"], [
                "expires"  => time() + (7 * 24 * 60 * 60),
                "path"     => "/",
                "secure"   => $isHttps,
                "httponly" => true,
                "samesite" => "Lax"
            ]);

            if ($user["role"] === "manager") {
                header("Location: ../view/manager.php");
            } elseif ($user["role"] === "supervisor") {
                header("Location: ../view/supervisor.php");
            } else {
                header("Location: ../view/employee.php");
            }
            exit();
        } else {
            $attempts = (int)($_SESSION["login_attempts"] ?? 0) + 1;
            $_SESSION["login_attempts"] = $attempts;

            if ($attempts >= 3) {
                $_SESSION["lock_until"] = time() + 60;
                $_SESSION["login_attempts"] = 0;
                $errors[] = "Too many wrong attempts. Account locked for 60 seconds.";
            } else {
                // One generic message for wrong email, password, or role
                $errors[] = "Wrong email, password, or role. Attempt " . $attempts . " of 3.";
            }
        }
    }

    $_SESSION["errors"] = $errors;
}

header("Location: ../view/login.php");
exit();
?>
