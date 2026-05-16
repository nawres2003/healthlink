<?php
/**
 * ========================================
 * HealthLink - Doctor Controller
 * ========================================
 */

require_once __DIR__ . "/../models/Doctor.php";

class DoctorController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new Doctor($db);
    }

    public function add($data)
    {
        return $this->model->create($data);
    }

    public function list($search = "")
    {
        return $this->model->getAll($search);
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

    public function getSpecialties()
    {
        return $this->model->getSpecialties();
    }

    public function getStats()
    {
        return $this->model->getStats();
    }
}
