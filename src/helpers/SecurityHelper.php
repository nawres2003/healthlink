<?php
/**
 * ========================================
 * HealthLink - Security Helper
 * ========================================
 * CSRF protection, input sanitization, session hardening,
 * password management and audit logging.
 */

require_once __DIR__ . "/../classes/Database.php";

class SecurityHelper
{
    /**
     * Initialize secure session
     */
    public static function initSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set("session.cookie_httponly", 1);
            ini_set("session.cookie_secure", 0); // Set to 1 if HTTPS
            ini_set("session.use_strict_mode", 1);
            ini_set("session.gc_maxlifetime", SESSION_LIFETIME);
            session_start();

            // Regenerate session ID periodically
            if (!isset($_SESSION["created"])) {
                $_SESSION["created"] = time();
            } else if (time() - $_SESSION["created"] > 1800) {
                session_regenerate_id(true);
                $_SESSION["created"] = time();
            }
        }
    }

    /**
     * Generate or retrieve CSRF token
     */
    public static function getCsrfToken()
    {
        self::initSession();
        if (empty($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
        return $_SESSION["csrf_token"];
    }

    /**
     * Validate CSRF token from POST or GET request
     */
    public static function validateCsrf()
    {
        self::initSession();
        $token = $_POST["csrf_token"] ?? $_GET["csrf_token"] ?? "";
        if (empty($token) || !hash_equals($_SESSION["csrf_token"] ?? "", $token)) {
            http_response_code(403);
            die("❌ Erreur de sécurité : Token CSRF invalide. Veuillez rafraîchir la page.");
        }
    }

    /**
     * Sanitize input string
     */
    public static function sanitize($input)
    {
        return htmlspecialchars(trim($input), ENT_QUOTES, "UTF-8");
    }

    /**
     * Validate email format
     */
    public static function validateEmail($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    /**
     * Validate phone format (international)
     */
    public static function validatePhone($phone)
    {
        return preg_match("/^\+?[0-9\s\-\(\)]{8,20}$/", $phone);
    }

    /**
     * Hash password securely
     */
    public static function hashPassword($password)
    {
        return password_hash($password, PASSWORD_BCRYPT, ["cost" => 12]);
    }

    /**
     * Verify password
     */
    public static function verifyPassword($password, $hash)
    {
        return password_verify($password, $hash);
    }

    /**
     * Generate secure random string
     */
    public static function generateToken($length = 32)
    {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * Get client IP address
     */
    public static function getClientIp()
    {
        $headers = ["HTTP_CF_CONNECTING_IP", "HTTP_X_FORWARDED_FOR", "REMOTE_ADDR"];
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = $_SERVER[$header];
                if (strpos($ip, ",") !== false) {
                    $ips = explode(",", $ip);
                    $ip = trim($ips[0]);
                }
                return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : "0.0.0.0";
            }
        }
        return "0.0.0.0";
    }

    /**
     * Log action to audit log
     */
    public static function auditLog($action, $entityType = null, $entityId = null, $details = null)
    {
        try {
            $db = Database::getInstance()->connect();
            $userId = $_SESSION["user"]["id"] ?? null;
            $ip = self::getClientIp();
            $userAgent = $_SERVER["HTTP_USER_AGENT"] ?? "";

            $stmt = $db->prepare("
                INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address, user_agent)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $action, $entityType, $entityId, $details, $ip, $userAgent]);
        } catch (PDOException $e) {
            error_log("[Audit Log Error] " . $e->getMessage());
        }
    }

    /**
     * Require authentication
     */
    public static function requireAuth()
    {
        self::initSession();
        if (!isset($_SESSION["user"])) {
            header("Location: login.php");
            exit;
        }
        // Check session expiration
        if (isset($_SESSION["last_activity"]) && (time() - $_SESSION["last_activity"] > SESSION_LIFETIME)) {
            session_destroy();
            header("Location: login.php?expired=1");
            exit;
        }
        $_SESSION["last_activity"] = time();
    }

    /**
     * Check if user has required role
     */
    public static function requireRole($roles)
    {
        self::requireAuth();
        if (!is_array($roles)) {
            $roles = [$roles];
        }
        if (!in_array($_SESSION["user"]["role"] ?? "", $roles)) {
            http_response_code(403);
            die("❌ Accès refusé : Vous n'avez pas les permissions nécessaires.");
        }
    }

    /**
     * Format date to French format
     */
    public static function formatDate($date, $withTime = false)
    {
        $fmt = new IntlDateFormatter("fr_FR", IntlDateFormatter::LONG, IntlDateFormatter::SHORT);
        if (!$withTime) {
            $fmt = new IntlDateFormatter("fr_FR", IntlDateFormatter::LONG, IntlDateFormatter::NONE);
        }
        return $fmt->format(strtotime($date));
    }
}
