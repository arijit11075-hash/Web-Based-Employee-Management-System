<?php
// Shared session, role guard, CSRF, and allow-list helpers

function startAppSession()
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
        session_set_cookie_params([
            "lifetime" => 0,
            "path"     => "/",
            "secure"   => $isHttps, // true on HTTPS; false allowed on local http://localhost
            "httponly" => true,
            "samesite" => "Lax"
        ]);
        session_start();
    }
}

function getCsrfToken()
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function checkCsrfToken($token)
{
    if (empty($_SESSION["csrf"]) || !is_string($token) || $token === "") {
        return false;
    }
    return hash_equals($_SESSION["csrf"], $token);
}

function requireLogin($redirectPath = "login.php")
{
    startAppSession();
    if (!isset($_SESSION["user_id"], $_SESSION["role"])) {
        header("Location: " . $redirectPath);
        exit();
    }
}

function requireRole($allowedRoles, $redirectPath = "login.php")
{
    requireLogin($redirectPath);
    if (!in_array($_SESSION["role"], $allowedRoles, true)) {
        http_response_code(403);
        echo "<h2>403 Forbidden</h2><p>You do not have permission to view this page.</p>";
        echo '<p><a href="' . htmlspecialchars($redirectPath) . '">Back to Login</a></p>';
        exit();
    }
}

function getAllowedDepartments()
{
    return ["Development", "UI/UX Design", "Marketing", "HR", "Finance", "Support"];
}

function getAllowedRoles()
{
    return ["manager", "supervisor", "employee"];
}
?>
