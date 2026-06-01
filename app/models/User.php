<?php

class User
{
    private $pdo;

    public function __construct(Database $db)
    {
        $this->pdo = $db->getConnection();
    }

    // Create new user
    public function create($name, $email, $password)
    {
        // Check duplicate email
        if ($this->emailExists($email)) {
            return ['success' => false, 'message' => 'Email already registered'];
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO users (name, email, password, created_at, updated_at)
                 VALUES (:name, :email, :password, NOW(), NOW())"
            );
            $stmt->execute([
                ':name'     => $name,
                ':email'    => $email,
                ':password' => $hashedPassword
            ]);

            return ['success' => true, 'user_id' => $this->pdo->lastInsertId()];

        } catch (PDOException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // Find user by email
    public function findByEmail($email)
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT id, name, email, password FROM users WHERE email = :email"
            );
            $stmt->execute([':email' => $email]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }

    // Save refresh token to DB
    public function saveRefreshToken($userId, $refreshToken)
    {
        try {
            $config = require dirname(__DIR__, 2) . '/config/config.php';
            $expiry = date('Y-m-d H:i:s', time() + $config['refresh_token_expiry']);

            $stmt = $this->pdo->prepare(
                "UPDATE users
                 SET refresh_token = :token,
                     refresh_token_expiry = :expiry
                 WHERE id = :id"
            );
            $stmt->execute([
                ':token'  => $refreshToken,
                ':expiry' => $expiry,
                ':id'     => $userId
            ]);

            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    // Find user by refresh token
    // Also checks if token is not expired
    public function findByRefreshToken($refreshToken)
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT id, name, email
                 FROM users
                 WHERE refresh_token = :token
                 AND refresh_token_expiry > NOW()"

                //   AND absolute_token_expiry > NOW()
            );
            $stmt->execute([':token' => $refreshToken]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }

    // Clear refresh token on logout
    public function clearRefreshToken($userId)
    {
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE users
                 SET refresh_token = NULL,
                     refresh_token_expiry = NULL
                 WHERE id = :id"
            );
            $stmt->execute([':id' => $userId]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    // Verify password
    public function verifyPassword($password, $hashedPassword)
    {
        return password_verify($password, $hashedPassword);
    }

    // Check email exists
    private function emailExists($email)
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) as count FROM users WHERE email = :email"
        );
        $stmt->execute([':email' => $email]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
}