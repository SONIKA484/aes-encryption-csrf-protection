<?php

class Patient
{
    private $pdo;

    public function __construct(Database $db)
    {
        $this->pdo = $db->getConnection();
    }

    // Get all patients for a user
    // Decrypt sensitive fields before returning
    public function getAll($userId)
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT id, name, age, gender, phone, address, created_at
                 FROM patients
                 WHERE user_id = :user_id
                 ORDER BY created_at DESC"
            );
            $stmt->execute([':user_id' => $userId]);
            $patients = $stmt->fetchAll();

            // Decrypt sensitive fields
            return array_map(function($patient) {
                $patient['name']    = AES::decrypt($patient['name']);
                $patient['phone']   = AES::decrypt($patient['phone']);
                $patient['address'] = AES::decrypt($patient['address']);
                return $patient;
            }, $patients);

        } catch (PDOException $e) {
            return null;
        }
    }

    // Get patient by ID
    // Decrypt sensitive fields before returning
    public function getById($id, $userId)
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT * FROM patients
                 WHERE id = :id
                 AND user_id = :user_id"
            );
            $stmt->execute([
                ':id'      => $id,
                ':user_id' => $userId
            ]);
            $patient = $stmt->fetch();

            if (!$patient) return null;

            // Decrypt sensitive fields
            $patient['name']    = AES::decrypt($patient['name']);
            $patient['phone']   = AES::decrypt($patient['phone']);
            $patient['address'] = AES::decrypt($patient['address']);

            return $patient;

        } catch (PDOException $e) {
            return null;
        }
    }

    // Create patient
    // Encrypt sensitive fields before storing
    public function create($userId, $name, $age, $gender, $phone, $address)
    {
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO patients
                 (user_id, name, age, gender, phone, address, created_at, updated_at)
                 VALUES
                 (:user_id, :name, :age, :gender, :phone, :address, NOW(), NOW())"
            );
            $stmt->execute([
                ':user_id' => $userId,
                ':name'    => AES::encrypt($name),      // encrypted ✅
                ':age'     => $age,
                ':gender'  => $gender,
                ':phone'   => AES::encrypt($phone),     // encrypted ✅
                ':address' => AES::encrypt($address)    // encrypted ✅
            ]);

            return [
                'success'    => true,
                'patient_id' => $this->pdo->lastInsertId()
            ];

        } catch (PDOException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // Update patient
    // Encrypt sensitive fields before storing
    public function update($id, $userId, $name, $age, $gender, $phone, $address)
    {
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE patients
                 SET name = :name, age = :age, gender = :gender,
                     phone = :phone, address = :address, updated_at = NOW()
                 WHERE id = :id
                 AND user_id = :user_id"
            );
            $stmt->execute([
                ':id'      => $id,
                ':user_id' => $userId,
                ':name'    => AES::encrypt($name),      // encrypted ✅
                ':age'     => $age,
                ':gender'  => $gender,
                ':phone'   => AES::encrypt($phone),     // encrypted ✅
                ':address' => AES::encrypt($address)    // encrypted ✅
            ]);

            return $stmt->rowCount() > 0
                ? ['success' => true]
                : ['success' => false, 'message' => 'Patient not found'];

        } catch (PDOException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // Delete patient
    public function delete($id, $userId)
    {
        try {
            $stmt = $this->pdo->prepare(
                "DELETE FROM patients
                 WHERE id = :id
                 AND user_id = :user_id"
            );
            $stmt->execute([
                ':id'      => $id,
                ':user_id' => $userId
            ]);

            return $stmt->rowCount() > 0
                ? ['success' => true]
                : ['success' => false, 'message' => 'Patient not found'];

        } catch (PDOException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}