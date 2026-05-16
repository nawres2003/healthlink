<?php
/**
 * ========================================
 * HealthLink - Patient Controller
 * ========================================
 */

require_once __DIR__ . "/../models/Patient.php";

class PatientController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new Patient($db);
    }

    public function add($data)
    {
        return $this->model->create($data);
    }

    public function list($search = "", $limit = 50, $offset = 0)
    {
        return $this->model->getAll($search, $limit, $offset);
    }

    public function count($search = "")
    {
        return $this->model->count($search);
    }

    public function get($id)
    {
        return $this->model->getById($id);
    }

    public function update($id, $data)
    {
        return $this->model->update($id, $data);
    }

    public function delete($id)
    {
        return $this->model->delete($id);
    }

    public function getMedicalHistory($patientId)
    {
        return $this->model->getMedicalHistory($patientId);
    }

    public function getAppointments($patientId)
    {
        return $this->model->getAppointments($patientId);
    }

    public function getStats()
    {
        return $this->model->getStats();
    }
}
