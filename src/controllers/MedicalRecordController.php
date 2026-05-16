<?php
/**
 * ========================================
 * HealthLink - Medical Record Controller
 * ========================================
 */

require_once __DIR__ . "/../models/MedicalRecord.php";

class MedicalRecordController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new MedicalRecord($db);
    }

    public function add($data)
    {
        return $this->model->create($data);
    }

    public function list($patientId = null, $doctorId = null, $limit = 50)
    {
        return $this->model->getAll($patientId, $doctorId, $limit);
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

    public function getFiles($recordId = null, $patientId = null)
    {
        return $this->model->getFiles($recordId, $patientId);
    }

    public function addFile($data)
    {
        return $this->model->addFile($data);
    }

    public function deleteFile($fileId)
    {
        return $this->model->deleteFile($fileId);
    }

    public function getStats()
    {
        return $this->model->getStats();
    }

    /**
     * Upload file with validation
     */
    public function uploadFile($file, $patientId, $recordId = null, $description = null, $userId = null)
    {
        if (!isset($file["tmp_name"]) || empty($file["tmp_name"])) {
            return ["status" => "error", "message" => "Aucun fichier téléchargé"];
        }

        $originalName = basename($file["name"]);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $size = $file["size"];

        // Validation
        if ($size > MAX_FILE_SIZE) {
            return ["status" => "error", "message" => "Fichier trop volumineux (max 5MB)"];
        }

        if (!in_array($extension, ALLOWED_EXTENSIONS)) {
            return ["status" => "error", "message" => "Type de fichier non autorisé"];
        }

        // Create upload directory
        $uploadDir = UPLOAD_DIR . date("Y/m/");
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Generate secure filename
        $fileName = SecurityHelper::generateToken(16) . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
        $filePath = $uploadDir . $fileName;
        $relativePath = str_replace(__DIR__ . "/../../", "", $filePath);

        if (move_uploaded_file($file["tmp_name"], $filePath)) {
            $this->addFile([
                "patient_id" => $patientId,
                "record_id" => $recordId,
                "file_name" => $originalName,
                "file_path" => $relativePath,
                "file_type" => $extension,
                "file_size" => $size,
                "description" => $description,
                "uploaded_by" => $userId
            ]);
            return ["status" => "success", "message" => "Fichier uploadé avec succès"];
        }

        return ["status" => "error", "message" => "Erreur lors de l'upload du fichier"];
    }
}
