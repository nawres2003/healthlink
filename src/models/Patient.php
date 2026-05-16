<?php
/**
 * ========================================
 * HealthLink - Patient Model
 * ========================================
 * Gestion des patients avec recherche, pagination et historique.
 */

class Patient
{
    private $conn;
    private $table = "patients";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function create($data)
    {
        // Anti-doublon email
        $check = $this->conn->prepare("SELECT id FROM patients WHERE email = ?");
        $check->execute([$data["email"]]);
        if ($check->rowCount() > 0) {
            return "EMAIL_EXISTS";
        }

        $stmt = $this->conn->prepare("
            INSERT INTO patients (full_name, email, phone, address, birth_date, gender, blood_type, allergies)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data["full_name"],
            $data["email"],
            $data["phone"] ?? null,
            $data["address"] ?? null,
            $data["birth_date"] ?? null,
            $data["gender"] ?? "autre",
            $data["blood_type"] ?? "Inconnu",
            $data["allergies"] ?? null
        ]);
    }

    public function getAll($search = "", $limit = 50, $offset = 0)
    {
        if ($search) {
            $stmt = $this->conn->prepare("
                SELECT * FROM patients 
                WHERE full_name LIKE ? OR email LIKE ? OR phone LIKE ?
                ORDER BY id DESC
                LIMIT ? OFFSET ?
            ");
            $like = "%$search%";
            $stmt->execute([$like, $like, $like, $limit, $offset]);
        } else {
            $stmt = $this->conn->prepare("SELECT * FROM patients ORDER BY id DESC LIMIT ? OFFSET ?");
            $stmt->execute([$limit, $offset]);
        }
        return $stmt->fetchAll();
    }

    public function count($search = "")
    {
        if ($search) {
            $stmt = $this->conn->prepare("
                SELECT COUNT(*) FROM patients 
                WHERE full_name LIKE ? OR email LIKE ? OR phone LIKE ?
            ");
            $like = "%$search%";
            $stmt->execute([$like, $like, $like]);
        } else {
            $stmt = $this->conn->query("SELECT COUNT(*) FROM patients");
        }
        return $stmt->fetchColumn();
    }

    public function getById($id)
    {
        $stmt = $this->conn->prepare("SELECT * FROM patients WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function update($id, $data)
    {
        $stmt = $this->conn->prepare("
            UPDATE patients SET
                full_name = ?, email = ?, phone = ?, address = ?,
                birth_date = ?, gender = ?, blood_type = ?, allergies = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $data["full_name"],
            $data["email"],
            $data["phone"] ?? null,
            $data["address"] ?? null,
            $data["birth_date"] ?? null,
            $data["gender"] ?? "autre",
            $data["blood_type"] ?? "Inconnu",
            $data["allergies"] ?? null,
            $id
        ]);
    }

    public function delete($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM patients WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getMedicalHistory($patientId)
    {
        $stmt = $this->conn->prepare("
            SELECT 
                mr.*,
                d.full_name as doctor_name,
                d.specialty as doctor_specialty
            FROM medical_records mr
            LEFT JOIN doctors d ON d.id = mr.doctor_id
            WHERE mr.patient_id = ?
            ORDER BY mr.record_date DESC
        ");
        $stmt->execute([$patientId]);
        return $stmt->fetchAll();
    }

    public function getAppointments($patientId)
    {
        $stmt = $this->conn->prepare("
            SELECT 
                a.*,
                d.full_name as doctor_name,
                d.specialty
            FROM appointments a
            LEFT JOIN doctors d ON d.id = a.doctor_id
            WHERE a.patient_id = ?
            ORDER BY a.appointment_date DESC
        ");
        $stmt->execute([$patientId]);
        return $stmt->fetchAll();
    }

    public function getStats()
    {
        $total = $this->conn->query("SELECT COUNT(*) FROM patients")->fetchColumn();
        $newThisMonth = $this->conn->query("
            SELECT COUNT(*) FROM patients WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())
        ")->fetchColumn();
        $byGender = $this->conn->query("SELECT gender, COUNT(*) as count FROM patients GROUP BY gender")->fetchAll();
        $byBloodType = $this->conn->query("SELECT blood_type, COUNT(*) as count FROM patients GROUP BY blood_type")->fetchAll();
        return compact("total", "newThisMonth", "byGender", "byBloodType");
    }
}
