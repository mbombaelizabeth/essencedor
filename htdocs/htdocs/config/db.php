<?php
/**
 * Essence d'Or — Database Singleton (PDO / MySQL)
 */

require_once __DIR__ . '/config.php';

final class Database {

    private static ?Database $instance = null;
    private PDO $pdo;

    private function __construct() {
        $dsn  = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        $opts = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);
        } catch (PDOException $e) {
            error_log('[DB] Connection failed: ' . $e->getMessage());
            http_response_code(503);
            die('Database unavailable. Please try again shortly.');
        }
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO {
        return $this->pdo;
    }
}

/** Convenience shorthand */
function db(): PDO {
    return Database::getInstance()->getConnection();
}
