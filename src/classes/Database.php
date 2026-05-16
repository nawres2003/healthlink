<?php
/**
 * ========================================
 * HealthLink - Database Class
 * ========================================
 * Connexion PDO avec gestion avancée des erreurs
 * et support des transactions.
 */

require_once __DIR__ . "/../config/config.php";

class Database
{
    private static $instance = null;
    private $conn;

    private function __construct()
    {
        try {
            $this->conn = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_general_ci"
                ]
            );
        } catch (PDOException $e) {
            error_log("[HealthLink DB Error] " . $e->getMessage());
            die("❌ Erreur de connexion à la base de données. Veuillez contacter l'administrateur.");
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function connect()
    {
        return $this->conn;
    }

    public function beginTransaction()
    {
        return $this->conn->beginTransaction();
    }

    public function commit()
    {
        return $this->conn->commit();
    }

    public function rollback()
    {
        return $this->conn->rollBack();
    }

    public function lastInsertId()
    {
        return $this->conn->lastInsertId();
    }
}
