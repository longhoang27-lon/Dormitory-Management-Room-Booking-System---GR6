<?php
/**
 * Database - Singleton wrapper around ONE shared PDO connection.
 *
 * Singleton = the class allows only one object of itself.
 * Every Model calls Database::getInstance()->getConnection(),
 * so the whole request reuses the same connection.
 */
class Database
{
    private static ?Database $instance = null; // the only object
    private PDO $pdo;

    // private: nobody can write "new Database()" outside this class
    private function __construct()
    {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors become exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows as ['column' => value]
            PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
        ]);
    }

    // Block copying the object (would create a second instance)
    private function __clone() {}

    public static function getInstance(): Database
    {
        if (self::$instance === null) {      // first call: create it
            self::$instance = new Database();
        }
        return self::$instance;             // later calls: reuse it
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }
}
