<?php
/**
 * ========================================
 * HealthLink - Doctor Model
 * ========================================
 */

class Doctor
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function create($data)
    {
        $stmt = $this->conn->prepare("
            INSERT INTO doctors (full_name, email, specialty, phone, license_number, biography)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data["full_name"],
            $data["email"],
            $data["specialty"] ?? null,
            $data["phone"] ?? null,
            $data["license_number"] ?? null,
            $data["biography"] ?? null
        ]);
    }

    public function getAll($search = "")
    {
        if ($search) {
            $stmt = $this->conn->prepare("
                SELECT * FROM doctors 
                WHERE full_name LIKE ? OR specialty LIKE ? OR email LIKE ?
                ORDER BY id DESC
            ");
            $like = "%$search%";
            $stmt->execute([$like, $like, $like]);
        } else {
            $stmt = $this->conn->query("SELECT * FROM doctors ORDER BY id DESC");
        }
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->conn->prepare("SELECT * FROM doctors WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function update($id, $data)
    {
        $stmt = $this->conn->prepare("
            UPDATE doctors SET
                full_name = ?, email = ?, specialty = ?, phone = ?, license_number = ?, biography = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $data["full_name"],
            $data["email"],
            $data["specialty"] ?? null,
            $data["phone"] ?? null,
            $data["license_number"] ?? null,
            $data["biography"] ?? null,
            $id
        ]);
    }

    public function delete($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM doctors WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getSpecialties()
    {
        $stmt = $this->conn->query("SELECT DISTINCT specialty FROM doctors WHERE specialty IS NOT NULL ORDER BY specialty");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getStats()
    {
        $total = $this->conn->query("SELECT COUNT(*) FROM doctors")->fetchColumn();
        $bySpecialty = $this->conn->query("SELECT specialty, COUNT(*) as count FROM doctors GROUP BY specialty")->fetchAll();
        $topDoctors = $this->conn->query("
            SELECT d.full_name, COUNT(a.id) as appointment_count
            FROM doctors d
            LEFT JOIN appointments a ON a.doctor_id = d.id
            GROUP BY d.id
            ORDER BY appointment_count DESC
            LIMIT 5
        ")->fetchAll();
        return compact("total", "bySpecialty", "topDoctors");
    }
}
