<?php
$patientId = $_SESSION["patient"]["id"];

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_file"])) {
    $description = trim($_POST["description"] ?? "");

    if (!isset($_FILES["medical_file"]) || $_FILES["medical_file"]["error"] !== UPLOAD_ERR_OK) {
        $message = "Veuillez sélectionner un fichier valide.";
        $messageType = "error";
    } else {
        $file = $_FILES["medical_file"];

        $allowedTypes = [
            "application/pdf",
            "image/jpeg",
            "image/png",
            "image/jpg",
            "application/msword",
            "application/vnd.openxmlformats-officedocument.wordprocessingml.document"
        ];

        $maxSize = 5 * 1024 * 1024;

        if (!in_array($file["type"], $allowedTypes)) {
            $message = "Type de fichier non autorisé. Formats acceptés : PDF, JPG, PNG, DOC, DOCX.";
            $messageType = "error";
        } elseif ($file["size"] > $maxSize) {
            $message = "Le fichier ne doit pas dépasser 5 Mo.";
            $messageType = "error";
        } else {
            $uploadDir = "../uploads/patient_files/";

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $extension = pathinfo($file["name"], PATHINFO_EXTENSION);
            $safeName = "patient_" . $patientId . "_" . time() . "." . strtolower($extension);
            $targetPath = $uploadDir . $safeName;

            if (move_uploaded_file($file["tmp_name"], $targetPath)) {
                $dbPath = "uploads/patient_files/" . $safeName;

                $stmt = $db->prepare("
                    INSERT INTO medical_files 
                    (patient_id, record_id, file_name, file_path, file_type, file_size, description, uploaded_by)
                    VALUES (?, NULL, ?, ?, ?, ?, ?, NULL)
                ");

                $stmt->execute([
                    $patientId,
                    $file["name"],
                    $dbPath,
                    $file["type"],
                    $file["size"],
                    $description
                ]);

                $message = "Document médical ajouté avec succès.";
                $messageType = "success";
            } else {
                $message = "Erreur lors de l’upload du fichier.";
                $messageType = "error";
            }
        }
    }
}

$stmt = $db->prepare("
    SELECT *
    FROM medical_files
    WHERE patient_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$patientId]);
$files = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.upload-card,
.files-card {
    background: white;
    border: 1px solid var(--gray-200);
    border-radius: 22px;
    padding: 24px;
    margin-bottom: 24px;
}

.page-title {
    font-size: 1.3rem;
    font-weight: 800;
    margin-bottom: 6px;
}

.page-subtitle {
    color: var(--gray-500);
    font-size: 0.9rem;
    margin-bottom: 24px;
}

.alert {
    padding: 14px 16px;
    border-radius: 12px;
    margin-bottom: 20px;
    font-weight: 600;
}

.alert-success {
    background: #dcfce7;
    color: #166534;
    border-left: 4px solid var(--success);
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border-left: 4px solid var(--danger);
}

.form-group {
    margin-bottom: 18px;
}

.form-label {
    display: block;
    font-size: 0.88rem;
    font-weight: 800;
    margin-bottom: 8px;
}

.form-input,
.form-textarea {
    width: 100%;
    padding: 13px 14px;
    border-radius: 12px;
    border: 1px solid var(--gray-200);
    background: var(--gray-50);
    font-family: 'Sora', sans-serif;
}

.form-textarea {
    min-height: 90px;
    resize: vertical;
}

.form-input:focus,
.form-textarea:focus {
    outline: none;
    border-color: var(--primary);
    background: white;
    box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
}

.help-box {
    background: var(--primary-soft);
    border-left: 4px solid var(--primary);
    padding: 14px 16px;
    border-radius: 12px;
    color: var(--gray-600);
    font-size: 0.88rem;
    margin-bottom: 20px;
    line-height: 1.6;
}

.file-list {
    display: grid;
    gap: 12px;
}

.file-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px;
    border-radius: 16px;
    background: var(--gray-50);
    border: 1px solid var(--gray-200);
}

.file-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: var(--primary-soft);
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.file-info {
    flex: 1;
}

.file-name {
    font-weight: 800;
    margin-bottom: 4px;
}

.file-meta {
    color: var(--gray-500);
    font-size: 0.8rem;
}

.file-link {
    background: var(--primary);
    color: white;
    padding: 9px 12px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 0.8rem;
    font-weight: 800;
}

.empty-state {
    text-align: center;
    padding: 42px;
    color: var(--gray-500);
}

.empty-state i {
    font-size: 2.3rem;
    color: var(--primary);
    margin-bottom: 14px;
}

@media (max-width: 700px) {
    .file-item {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div class="upload-card">
    <div class="page-title">Ajouter un document médical</div>
    <div class="page-subtitle">
        Ajoutez une ordonnance, une analyse, une radio ou un document médical.
    </div>

    <div class="help-box">
        <strong>Formats acceptés :</strong> PDF, JPG, PNG, DOC, DOCX<br>
        <strong>Taille maximale :</strong> 5 Mo
    </div>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label class="form-label">Document médical *</label>
            <input 
                type="file" 
                name="medical_file" 
                class="form-input" 
                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                required
            >
        </div>

        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea 
                name="description" 
                class="form-textarea" 
                placeholder="Exemple : Analyse sanguine, ordonnance, radio..."
            ></textarea>
        </div>

        <button type="submit" name="upload_file" class="btn-primary">
            <i class="fas fa-upload"></i>
            Ajouter le document
        </button>
    </form>
</div>

<div class="files-card">
    <div class="page-title">Mes documents ajoutés</div>
    <div class="page-subtitle">
        Liste des documents médicaux que vous avez ajoutés.
    </div>

    <?php if (count($files) > 0): ?>
        <div class="file-list">
            <?php foreach ($files as $file): ?>
                <div class="file-item">
                    <div class="file-icon">
                        <i class="fas fa-file-medical"></i>
                    </div>

                    <div class="file-info">
                        <div class="file-name">
                            <?= htmlspecialchars($file["file_name"]) ?>
                        </div>
                        <div class="file-meta">
                            <?= htmlspecialchars($file["description"] ?? "Document médical") ?>
                            —
                            <?= round($file["file_size"] / 1024, 1) ?> Ko
                            —
                            <?= date("d/m/Y", strtotime($file["created_at"])) ?>
                        </div>
                    </div>

                    <a 
                        href="../<?= htmlspecialchars($file["file_path"]) ?>" 
                        target="_blank" 
                        class="file-link"
                    >
                        Voir
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-file-circle-plus"></i>
            <h3>Aucun document ajouté</h3>
            <p>Vos documents médicaux apparaîtront ici après l’upload.</p>
        </div>
    <?php endif; ?>
</div>