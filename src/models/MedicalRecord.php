<?php
/**
 * ========================================
 * HealthLink - Medical Record Model
 * ========================================
 * Gestion des dossiers médicaux et fichiers joints.
 */

class MedicalRecord
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function create($data)
    {
        $stmt = $this->conn->prepare("
            INSERT INTO medical_records 
            (patient_id, doctor_id, appointment_id, diagnosis, symptoms, treatment, prescriptions, notes, record_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data["patient_id"],
            $data["doctor_id"],
            $data["appointment_id"] ?? null,
            $data["diagnosis"] ?? null,
            $data["symptoms"] ?? null,
            $data["treatment"] ?? null,
            $data["prescriptions"] ?? null,
            $data["notes"] ?? null,
            $data["record_date"] ?? date("Y-m-d")
        ]);
    }

    public function getAll($patientId = null, $doctorId = null, $limit = 50)
    {
        $sql = "
            SELECT 
                mr.*,
                p.full_name as patient_name,
                p.blood_type,
                p.allergies,
                d.full_name as doctor_name,
                d.specialty
            FROM medical_records mr
            LEFT JOIN patients p ON p.id = mr.patient_id
            LEFT JOIN doctors d ON d.id = mr.doctor_id
            WHERE 1=1
        ";
        $params = [];

        if ($patientId) {
            $sql .= " AND mr.patient_id = ?";
            $params[] = $patientId;
        }
        if ($doctorId) {
            $sql .= " AND mr.doctor_id = ?";
            $params[] = $doctorId;
        }

        $sql .= " ORDER BY mr.record_date DESC LIMIT ?";
        $params[] = $limit;

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->conn->prepare("
            SELECT 
                mr.*,
                p.full_name as patient_name,
                p.email as patient_email,
                p.phone as patient_phone,
                p.birth_date,
                p.gender,
                p.blood_type,
                p.allergies,
                p.address,
                d.full_name as doctor_name,
                d.specialty,
                d.license_number
            FROM medical_records mr
            LEFT JOIN patients p ON p.id = mr.patient_id
            LEFT JOIN doctors d ON d.id = mr.doctor_id
            WHERE mr.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function update($id, $data)
    {
        $stmt = $this->conn->prepare("
            UPDATE medical_records SET
                diagnosis = ?, symptoms = ?, treatment = ?, prescriptions = ?, notes = ?, record_date = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $data["diagnosis"] ?? null,
            $data["symptoms"] ?? null,
            $data["treatment"] ?? null,
            $data["prescriptions"] ?? null,
            $data["notes"] ?? null,
            $data["record_date"] ?? date("Y-m-d"),
            $id
        ]);
    }

    public function delete($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM medical_records WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getFiles($recordId = null, $patientId = null)
    {
        $sql = "
            SELECT f.*, u.name as uploaded_by_name
            FROM medical_files f
            LEFT JOIN users u ON u.id = f.uploaded_by
            WHERE 1=1
        ";
        $params = [];

        if ($recordId) {
            $sql .= " AND f.record_id = ?";
            $params[] = $recordId;
        }
        if ($patientId) {
            $sql .= " AND f.patient_id = ?";
            $params[] = $patientId;
        }

        $sql .= " ORDER BY f.created_at DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function addFile($data)
    {
        $stmt = $this->conn->prepare("
            INSERT INTO medical_files (patient_id, record_id, file_name, file_path, file_type, file_size, description, uploaded_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data["patient_id"],
            $data["record_id"] ?? null,
            $data["file_name"],
            $data["file_path"],
            $data["file_type"] ?? null,
            $data["file_size"] ?? null,
            $data["description"] ?? null,
            $data["uploaded_by"] ?? null
        ]);
    }

    public function deleteFile($fileId)
    {
        $stmt = $this->conn->prepare("SELECT file_path FROM medical_files WHERE id = ?");
        $stmt->execute([$fileId]);
        $file = $stmt->fetch();

        if ($file && file_exists($file["file_path"])) {
            unlink($file["file_path"]);
        }

        $stmt = $this->conn->prepare("DELETE FROM medical_files WHERE id = ?");
        return $stmt->execute([$fileId]);
    }

    public function getStats()
    {
        $total = $this->conn->query("SELECT COUNT(*) FROM medical_records")->fetchColumn();
        $thisMonth = $this->conn->query("
            SELECT COUNT(*) FROM medical_records WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())
        ")->fetchColumn();
        $files = $this->conn->query("SELECT COUNT(*) FROM medical_files")->fetchColumn();
        return compact("total", "thisMonth", "files");
    }
}
