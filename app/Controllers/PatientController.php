<?php

class PatientController
{
    private $patientModel;

    public function __construct(Patient $patient)
    {
        $this->patientModel = $patient;
    }

    /**
     * Get all patients for logged in user
     * GET /api/patients
     */
    public function getAll($request)
    {
        // Get logged in user ID from JWT token
        $userId = $request['user']['user_id'];

        // Fetch only this user's patients
        $patients = $this->patientModel->getAll($userId);

        if ($patients === null) {
            Response::error('Failed to fetch patients', 500);
        }

        Response::success('Patients retrieved successfully', [
            'count'    => count($patients),
            'patients' => $patients
        ]);
    }

    /**
     * Get patient by ID for logged in user
     * GET /api/patients/{id}
     */
    public function getById($request, $id)
    {
        // Get logged in user ID from JWT token
        $userId = $request['user']['user_id'];

        // Fetch patient only if it belongs to this user
        $patient = $this->patientModel->getById($id, $userId);

        if (!$patient) {
            Response::notFound('Patient not found');
        }

        Response::success('Patient retrieved successfully', $patient);
    }

    /**
     * Create patient for logged in user
     * POST /api/patients
     */
    public function create($request)
    {
        // Get logged in user ID from JWT token
        $userId = $request['user']['user_id'];

        $body = $request['body'];

        // Validate required fields
        $errors = [];
        if (empty($body['name'] ?? '')) {
            $errors['name'] = 'Name is required';
        }
        if (empty($body['age'] ?? '')) {
            $errors['age'] = 'Age is required';
        }
        if (empty($body['gender'] ?? '')) {
            $errors['gender'] = 'Gender is required';
        }
        if (empty($body['phone'] ?? '')) {
            $errors['phone'] = 'Phone is required';
        }
        if (empty($body['address'] ?? '')) {
            $errors['address'] = 'Address is required';
        }

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // Create patient linked to logged in user
        $result = $this->patientModel->create(
            $userId,            // link to this user
            $body['name'],
            $body['age'],
            $body['gender'],
            $body['phone'],
            $body['address']
        );

        if (!$result['success']) {
            Response::error($result['message'], 400);
        }

        Response::success('Patient created successfully', [
            'patient_id' => $result['patient_id']
        ], 201);
    }

    /**
     * Update patient for logged in user
     * PUT /api/patients/{id}
     */
    public function update($request, $id)
    {
        // Get logged in user ID from JWT token
        $userId = $request['user']['user_id'];

        $body = $request['body'];

        // Check if patient belongs to this user
        $patient = $this->patientModel->getById($id, $userId);
        if (!$patient) {
            Response::notFound('Patient not found');
        }

        // Update patient
        $result = $this->patientModel->update(
            $id,
            $userId,                              // ensure user owns it
            $body['name']    ?? $patient['name'],
            $body['age']     ?? $patient['age'],
            $body['gender']  ?? $patient['gender'],
            $body['phone']   ?? $patient['phone'],
            $body['address'] ?? $patient['address']
        );

        if (!$result['success']) {
            Response::error($result['message'], 400);
        }

        Response::success('Patient updated successfully');
    }

    /**
     * Delete patient for logged in user
     * DELETE /api/patients/{id}
     */
    public function delete($request, $id)
    {
        // Get logged in user ID from JWT token
        $userId = $request['user']['user_id'];

        // Check if patient belongs to this user
        $patient = $this->patientModel->getById($id, $userId);
        if (!$patient) {
            Response::notFound('Patient not found');
        }

        // Delete patient
        $result = $this->patientModel->delete($id, $userId);

        if (!$result['success']) {
            Response::error($result['message'], 400);
        }

        Response::success('Patient deleted successfully');
    }
}