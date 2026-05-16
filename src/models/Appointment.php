<?php
/**
 * ========================================
 * HealthLink - Appointment Model
 * ========================================
 * Gestion avancée des rendez-vous avec logique anti-conflits.
 */

class Appointment
{
    private $conn;
    private $slotService;

    public function __construct($db, $slotService)
    {
        $this->conn = $db;
        $this->slotService = $slotService;
    }

    public function create($patient_id, $doctor_id, $dateTime)
    {
        // Vérifier les conflits de planning ( Booking.com style )
        $conflict = $this->checkConflicts($patient_id, $doctor_id, $dateTime);
        if ($conflict) {
            return ["status" => "CONFLICT", "message" => $conflict];
        }

        $slot = $this->slotService->reserveSlot($doctor_id, $dateTime);
        if ($slot === "NO_SLOT") {
            return ["status" => "NO_SLOT", "message" => "Le créneau n'est plus disponible"];
        }

        $stmt = $this->conn->prepare("
            INSERT INTO appointments (patient_id, doctor_id, appointment_date, status)
            VALUES (?, ?, ?, 'confirmed')
        ");
        $stmt->execute([$patient_id, $doctor_id, $dateTime]);

        return ["status" => "CREATED", "id" => $this->conn->lastInsertId()];
    }

    private function checkConflicts($patient_id, $doctor_id, $dateTime)
    {
        // Vérifier si le patient a déjà un RDV à la même heure
        $stmt = $this->conn->prepare("
            SELECT id FROM appointments 
            WHERE patient_id = ? 
            AND appointment_date = ? 
            AND status IN ('pending', 'confirmed')
        ");
        $stmt->execute([$patient_id, $dateTime]);
        if ($stmt->rowCount() > 0) {
            return "Ce patient a déjà un rendez-vous à cette heure.";
        }

        // Vérifier si le médecin a déjà 3 RDV consécutifs (fatigue)
        $hour = date("H", strtotime($dateTime));
        $date = date("Y-m-d", strtotime($dateTime));
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) FROM appointments 
            WHERE doctor_id = ? 
            AND DATE(appointment_date) = ? 
            AND HOUR(appointment_date) = ?
            AND status IN ('pending', 'confirmed')
        ");
        $stmt->execute([$doctor_id, $date, $hour]);
        if ($stmt->fetchColumn() >= 3) {
            return "Le médecin a atteint sa limite de rendez-vous pour cette heure.";
        }

        return null;
    }

    public function getAll($status = null, $doctorId = null, $dateFrom = null, $dateTo = null)
    {
        $sql = "
            SELECT 
                a.id,
                p.full_name AS patient,
                p.id AS patient_id,
                d.full_name AS doctor,
                d.id AS doctor_id,
                d.specialty,
                a.appointment_date,
                a.status,
                a.notes,
                a.created_at
            FROM appointments a
            LEFT JOIN patients p ON p.id = a.patient_id
            LEFT JOIN doctors d ON d.id = a.doctor_id
            WHERE 1=1
        ";
        $params = [];

        if ($status) {
            $sql .= " AND a.status = ?";
            $params[] = $status;
        }
        if ($doctorId) {
            $sql .= " AND a.doctor_id = ?";
            $params[] = $doctorId;
        }
        if ($dateFrom) {
            $sql .= " AND DATE(a.appointment_date) >= ?";
            $params[] = $dateFrom;
        }
        if ($dateTo) {
            $sql .= " AND DATE(a.appointment_date) <= ?";
            $params[] = $dateTo;
        }

        $sql .= " ORDER BY a.appointment_date DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->conn->prepare("
            SELECT 
                a.*,
                p.full_name AS patient_name,
                d.full_name AS doctor_name,
                d.specialty
            FROM appointments a
            LEFT JOIN patients p ON p.id = a.patient_id
            LEFT JOIN doctors d ON d.id = a.doctor_id
            WHERE a.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function updateStatus($id, $status, $notes = null)
    {
        $sql = "UPDATE appointments SET status = ?";
        $params = [$status];
        if ($notes !== null) {
            $sql .= ", notes = ?";
            $params[] = $notes;
        }
        $sql .= " WHERE id = ?";
        $params[] = $id;

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM appointments WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getTodayAppointments()
    {
        $stmt = $this->conn->prepare("
            SELECT 
                a.*,
                p.full_name AS patient,
                d.full_name AS doctor,
                d.specialty
            FROM appointments a
            LEFT JOIN patients p ON p.id = a.patient_id
            LEFT JOIN doctors d ON d.id = a.doctor_id
            WHERE DATE(a.appointment_date) = CURDATE()
            AND a.status IN ('pending', 'confirmed')
            ORDER BY a.appointment_date ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getUpcomingAppointments($limit = 5)
    {
        $stmt = $this->conn->prepare("
            SELECT 
                a.*,
                p.full_name AS patient,
                d.full_name AS doctor,
                d.specialty
            FROM appointments a
            LEFT JOIN patients p ON p.id = a.patient_id
            LEFT JOIN doctors d ON d.id = a.doctor_id
            WHERE a.appointment_date >= NOW()
            AND a.status IN ('pending', 'confirmed')
            ORDER BY a.appointment_date ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getStats()
    {
        $total = $this->conn->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
        $today = $this->conn->query("SELECT COUNT(*) FROM appointments WHERE DATE(appointment_date) = CURDATE()")->fetchColumn();
        $pending = $this->conn->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn();
        $confirmed = $this->conn->query("SELECT COUNT(*) FROM appointments WHERE status = 'confirmed'")->fetchColumn();
        $cancelled = $this->conn->query("SELECT COUNT(*) FROM appointments WHERE status = 'cancelled'")->fetchColumn();
        $byMonth = $this->conn->query("
            SELECT DATE_FORMAT(appointment_date, '%Y-%m') as month, COUNT(*) as count
            FROM appointments
            WHERE appointment_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY month
            ORDER BY month ASC
        ")->fetchAll();
        return compact("total", "today", "pending", "confirmed", "cancelled", "byMonth");
    }
}
