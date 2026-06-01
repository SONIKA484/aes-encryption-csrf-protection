<?php

class Database
{
    private $pdo;

    public function __construct()
    {
        // Load config
        $config = require dirname(__DIR__, 2) . '/config/config.php';

        $host = $config['db']['host'];
        $name = $config['db']['name'];
        $user = $config['db']['user'];
        $pass = $config['db']['pass'];

        try {
            $this->pdo = new PDO(
                "mysql:host=$host;dbname=$name",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
        } catch (PDOException $e) {
            die("Database Connection Failed: " . $e->getMessage());
        }
    }

    public function getConnection()
    {
        return $this->pdo;
    }
}