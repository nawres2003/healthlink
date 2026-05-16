<?php
$patientId = $_SESSION["patient"]["id"];

$stmt = $db->prepare("
    SELECT 
        mr.*,
        d.full_name AS doctor_name,
        d.specialty
    FROM medical_records mr
    LEFT JOIN doctors d ON d.id = mr.doctor_id
    WHERE mr.patient_id = ?
    ORDER BY mr.record_date DESC
");
$stmt->execute([$patientId]);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
.records-card,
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

.record-list {
    display: grid;
    gap: 16px;
}

.record-item {
    background: var(--gray-50);
    border: 1px solid var(--gray-200);
    border-radius: 18px;
    padding: 20px;
}

.record-header {
    display: flex;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 16px;
}

.record-date {
    background: var(--primary-soft);
    color: var(--primary);
    padding: 8px 12px;
    border-radius: 12px;
    font-weight: 800;
    font-size: 0.85rem;
}

.record-doctor {
    font-weight: 800;
    margin-bottom: 4px;
}

.record-specialty {
    color: var(--gray-500);
    font-size: 0.85rem;
}

.record-section {
    margin-top: 12px;
}

.record-section strong {
    display: block;
    font-size: 0.82rem;
    color: var(--gray-500);
    text-transform: uppercase;
    margin-bottom: 5px;
}

.record-section p {
    color: var(--gray-900);
    line-height: 1.6;
    font-size: 0.9rem;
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
    .record-header,
    .file-item {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<div class="records-card">
    <div class="page-title">Mes dossiers médicaux</div>
    <div class="page-subtitle">
        Consultez vos consultations, diagnostics, traitements et prescriptions.
    </div>

    <?php if (count($records) > 0): ?>
        <div class="record-list">
            <?php foreach ($records as $record): ?>
                <div class="record-item">
                    <div class="record-header">
                        <div>
                            <div class="record-doctor">
                                Dr. <?= htmlspecialchars($record["doctor_name"] ?? "Non renseigné") ?>
                            </div>
                            <div class="record-specialty">
                                <?= htmlspecialchars($record["specialty"] ?? "Spécialité non renseignée") ?>
                            </div>
                        </div>

                        <div class="record-date">
                            <?= date("d/m/Y", strtotime($record["record_date"])) ?>
                        </div>
                    </div>

                    <?php if (!empty($record["symptoms"])): ?>
                        <div class="record-section">
                            <strong>Symptômes</strong>
                            <p><?= nl2br(htmlspecialchars($record["symptoms"])) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($record["diagnosis"])): ?>
                        <div class="record-section">
                            <strong>Diagnostic</strong>
                            <p><?= nl2br(htmlspecialchars($record["diagnosis"])) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($record["treatment"])): ?>
                        <div class="record-section">
                            <strong>Traitement</strong>
                            <p><?= nl2br(htmlspecialchars($record["treatment"])) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($record["prescriptions"])): ?>
                        <div class="record-section">
                            <strong>Prescriptions</strong>
                            <p><?= nl2br(htmlspecialchars($record["prescriptions"])) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($record["notes"])): ?>
                        <div class="record-section">
                            <strong>Notes</strong>
                            <p><?= nl2br(htmlspecialchars($record["notes"])) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-folder-open"></i>
            <h3>Aucun dossier médical</h3>
            <p>Vos dossiers médicaux apparaîtront ici après vos consultations.</p>
        </div>
    <?php endif; ?>
</div>

<div class="files-card">
    <div class="page-title">Mes documents médicaux</div>
    <div class="page-subtitle">
        Retrouvez vos fichiers médicaux ajoutés à votre espace patient.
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
            <i class="fas fa-file-circle-xmark"></i>
            <h3>Aucun document</h3>
            <p>Vous pouvez ajouter un document médical depuis la page “Ajouter document”.</p>
            <br>
            <a href="patient_index.php?page=upload_file" class="btn-primary">
                <i class="fas fa-upload"></i>
                Ajouter un document
            </a>
        </div>
    <?php endif; ?>
</div>