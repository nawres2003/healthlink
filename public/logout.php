<?php
/**
 * ========================================
 * HealthLink - Logout
 * ========================================
 */

session_start();
require_once "../src/helpers/SecurityHelper.php";

if (isset($_SESSION["user"])) {
    SecurityHelper::auditLog("LOGOUT", "user", $_SESSION["user"]["id"] ?? null, "Déconnexion utilisateur");
}

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

header("Location: login.php");
exit;
