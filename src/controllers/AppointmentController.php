<?php
/**
 * ========================================
 * HealthLink - Appointment Controller
 * ========================================
 */

require_once __DIR__ . "/../models/Appointment.php";
require_once __DIR__ . "/../services/SlotService.php";

class AppointmentController
{
    private $model;

    public function __construct($db)
    {
        $slotService = new SlotService($db);
        $this->model = new Appointment($db, $slotService);
    }

    public function add($patient_id, $doctor_id, $date)
    {
        return $this->model->create($patient_id, $doctor_id, $date);
    }

    public function list($filters = [])
    {
        return $this->model->getAll(
            $filters["status"] ?? null,
            $filters["doctor_id"] ?? null,
            $filters["date_from"] ?? null,
            $filters["date_to"] ?? null
        );
    }

    public function get($id)
    {
        return $this->model->getById($id);
    }

    public function updateStatus($id, $status, $notes = null)
    {
        return $this->model->updateStatus($id, $status, $notes);
    }

    public function delete($id)
    {
        return $this->model->delete($id);
    }

    public function getToday()
    {
        return $this->model->getTodayAppointments();
    }

    public function getUpcoming($limit = 5)
    {
        return $this->model->getUpcomingAppointments($limit);
    }

    public function getStats()
    {
        return $this->model->getStats();
    }
}
