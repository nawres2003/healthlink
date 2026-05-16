<?php
require_once "../src/config/config.php";
require_once "../src/helpers/SecurityHelper.php";
require_once "../src/classes/Database.php";
require_once "../src/controllers/MedicalRecordController.php";
require_once "../src/controllers/PatientController.php";
require_once "../src/controllers/DoctorController.php";

SecurityHelper::initSession();
$db = Database::getInstance()->connect();
$recordController = new MedicalRecordController($db);
$patientController = new PatientController($db);
$doctorController = new DoctorController($db);

$message = "";
$messageType = "";

$selectedPatient = $_GET["patient_id"] ?? null;
$selectedRecord = $_GET["record_id"] ?? null;
$appointmentId = $_GET["appointment_id"] ?? null;
$doctorId = $_GET["doctor_id"] ?? null;

// Create medical record
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_record"])) {
    SecurityHelper::validateCsrf();
    $result = $recordController->add([
        "patient_id" => $_POST["patient_id"],
        "doctor_id" => $_POST["doctor_id"],
        "appointment_id" => $_POST["appointment_id"] ?? null,
        "diagnosis" => $_POST["diagnosis"] ?? null,
        "symptoms" => $_POST["symptoms"] ?? null,
        "treatment" => $_POST["treatment"] ?? null,
        "prescriptions" => $_POST["prescriptions"] ?? null,
        "notes" => $_POST["notes"] ?? null,
        "record_date" => $_POST["record_date"] ?? date("Y-m-d")
    ]);
    if ($result) {
        $message = "Dossier médical enregistré avec succès";
        $messageType = "success";
        $selectedRecord = $db->lastInsertId();
    } else {
        $message = "Erreur lors de l'enregistrement";
        $messageType = "error";
    }
}

// Upload file
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_file"]) && !empty($_FILES["medical_file"])) {
    SecurityHelper::validateCsrf();
    $result = $recordController->uploadFile(
        $_FILES["medical_file"],
        $_POST["file_patient_id"],
        $_POST["file_record_id"] ?? null,
        $_POST["file_description"] ?? null,
        $_SESSION["user"]["id"] ?? null
    );
    $message = $result["message"];
    $messageType = $result["status"];
}

// Delete file
if (isset($_GET["delete_file"])) {
    SecurityHelper::validateCsrf();
    $recordController->deleteFile($_GET["delete_file"]);
    $message = "Fichier supprimé";
    $messageType = "success";
}

// Delete record
if (isset($_GET["delete_record"])) {
    SecurityHelper::validateCsrf();
    $recordController->delete($_GET["delete_record"]);
    $message = "Dossier médical supprimé";
    $messageType = "success";
}

$records = $recordController->list($selectedPatient);
$patients = $patientController->list();
$doctors = $doctorController->list();
$files = $recordController->getFiles(null, $selectedPatient);
$currentPatient = $selectedPatient ? $patientController->get($selectedPatient) : null;
?>

<style>
:root { --primary: #2563eb; --accent-peach: #f97316; --success: #10b981; --danger: #ef4444; --warning: #f59e0b; --info: #06b6d4; --gray-50: #f9fafb; --gray-100: #f3f4f6; --gray-200: #e5e7eb; --gray-600: #4b5563; --gray-900: #111827; --white: #ffffff; }
.header { margin-bottom: 28px; }
.header-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); margin-bottom: 4px; display: flex; align-items: center; gap: 12px; }
.header-subtitle { font-size: 0.9rem; color: var(--gray-600); }
.alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-size: 0.9rem; border-left: 3px solid; animation: slideInDown 0.3s ease-out; }
.alert-success { background: rgba(16,185,129,0.08); border-left-color: var(--success); color: #047857; }
.alert-error { background: rgba(239,68,68,0.08); border-left-color: var(--danger); color: #991b1b; }
@keyframes slideInDown { from { opacity:0; transform: translateY(-10px); } to { opacity:1; transform: translateY(0); } }

.patient-card { background: linear-gradient(135deg, var(--primary), var(--accent-peach)); border-radius: 16px; padding: 24px; color: white; margin-bottom: 28px; }
.patient-card h3 { font-size: 1.3rem; margin-bottom: 12px; display: flex; align-items: center; gap: 10px; }
.patient-info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; }
.patient-info-item { background: rgba(255,255,255,0.15); backdrop-filter: blur(10px); padding: 12px; border-radius: 10px; }
.patient-info-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.8; margin-bottom: 4px; }
.patient-info-value { font-size: 1rem; font-weight: 600; }

.form-container { background: var(--white); border-radius: 16px; border: 1px solid var(--gray-200); padding: 24px; margin-bottom: 28px; }
.form-title { font-size: 1.1rem; font-weight: 600; margin-bottom: 20px; color: var(--gray-900); display: flex; align-items: center; gap: 10px; }
.form-title i { color: var(--primary); }
.form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 16px; }
.form-group { display: flex; flex-direction: column; }
.form-label { font-size: 0.85rem; font-weight: 500; color: var(--gray-900); margin-bottom: 6px; }
.form-input, .form-select, .form-textarea { padding: 10px 12px; border: 1px solid var(--gray-200); border-radius: 8px; font-size: 0.9rem; font-family: 'Sora', sans-serif; transition: all 0.2s ease; background: var(--gray-100); color: var(--gray-900); }
.form-input:focus, .form-select:focus, .form-textarea:focus { outline: none; border-color: var(--primary); background: var(--white); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
.form-textarea { resize: vertical; min-height: 100px; }
.form-buttons { display: flex; gap: 10px; flex-wrap: wrap; }
.btn { padding: 10px 20px; border: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; cursor: pointer; transition: all 0.2s ease; font-family: 'Sora', sans-serif; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
.btn-primary { background: var(--primary); color: white; }
.btn-primary:hover { background: #1d4ed8; box-shadow: 0 4px 12px rgba(37,99,235,0.3); transform: translateY(-1px); }
.btn-success { background: var(--success); color: white; }
.btn-success:hover { background: #059669; transform: translateY(-1px); }
.btn-secondary { background: var(--gray-100); color: var(--gray-600); }
.btn-secondary:hover { background: var(--gray-200); }
.btn-danger { background: var(--danger); color: white; }
.btn-danger:hover { background: #dc2626; transform: translateY(-1px); }
.btn-sm { padding: 6px 12px; font-size: 0.8rem; }

.table-container { background: var(--white); border-radius: 16px; border: 1px solid var(--gray-200); overflow: hidden; margin-bottom: 28px; }
.table-header { padding: 20px 24px; border-bottom: 1px solid var(--gray-200); display: flex; justify-content: space-between; align-items: center; }
.table-title { font-size: 1.1rem; font-weight: 600; color: var(--gray-900); display: flex; align-items: center; gap: 10px; }
.table-title i { color: var(--primary); }
.table-wrapper { overflow-x: auto; }
.table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
.table thead { background: var(--gray-100); }
.table th { padding: 12px 24px; text-align: left; font-weight: 600; color: var(--gray-600); text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; border-bottom: 1px solid var(--gray-200); }
.table td { padding: 16px 24px; border-bottom: 1px solid var(--gray-200); color: var(--gray-900); }
.table tbody tr:hover { background: var(--gray-50); }
.record-date { font-weight: 600; color: var(--primary); }
.record-doctor { font-size: 0.85rem; color: var(--gray-600); }
.record-diagnosis { max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.file-item { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--gray-100); }
.file-icon { width: 40px; height: 40px; border-radius: 8px; background: rgba(37,99,235,0.1); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
.file-info { flex: 1; }
.file-name { font-weight: 500; font-size: 0.9rem; color: var(--gray-900); }
.file-meta { font-size: 0.75rem; color: var(--gray-600); }
.empty-state { padding: 40px 24px; text-align: center; color: var(--gray-600); }
.empty-icon { font-size: 2rem; color: var(--gray-300); margin-bottom: 12px; }

.tabs { display: flex; gap: 4px; margin-bottom: 20px; border-bottom: 2px solid var(--gray-200); }
.tab { padding: 12px 20px; font-weight: 600; font-size: 0.9rem; color: var(--gray-600); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.2s ease; background: none; border: none; font-family: 'Sora', sans-serif; }
.tab.active { color: var(--primary); border-bottom-color: var(--primary); }
.tab:hover { color: var(--primary); }
.tab-content { display: none; }
.tab-content.active { display: block; animation: fadeIn 0.3s ease-out; }
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

@media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .patient-info-grid { grid-template-columns: 1fr 1fr; } .table th, .table td { padding: 10px 12px; } .tabs { overflow-x: auto; } }
</style>

<div class="header">
    <h1 class="header-title"><i class="fas fa-file-medical" style="color: var(--primary);"></i> Dossiers Médicaux</h1>
    <p class="header-subtitle">Gérez les dossiers et les fichiers médicaux des patients</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'error' ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <span><?= SecurityHelper::sanitize($message) ?></span>
    </div>
<?php endif; ?>

<!-- Patient Filter -->
<div class="form-container">
    <form method="GET" style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
        <input type="hidden" name="page" value="medical_records">
        <div class="form-group" style="flex: 1; min-width: 200px;">
            <label class="form-label">Sélectionner un patient</label>
            <select name="patient_id" class="form-select" onchange="this.form.submit()">
                <option value="">Tous les patients...</option>
                <?php foreach ($patients as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $selectedPatient == $p['id'] ? 'selected' : '' ?>><?= SecurityHelper::sanitize($p['full_name']) ?> (<?= SecurityHelper::sanitize($p['email']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($selectedPatient): ?>
            <a href="?page=medical_records" class="btn btn-secondary"><i class="fas fa-times"></i> Réinitialiser</a>
        <?php endif; ?>
    </form>
</div>

<?php if ($currentPatient): ?>
    <div class="patient-card">
        <h3><i class="fas fa-id-card"></i> <?= SecurityHelper::sanitize($currentPatient["full_name"]) ?></h3>
        <div class="patient-info-grid">
            <div class="patient-info-item">
                <div class="patient-info-label">Email</div>
                <div class="patient-info-value"><?= SecurityHelper::sanitize($currentPatient["email"]) ?></div>
            </div>
            <div class="patient-info-item">
                <div class="patient-info-label">Téléphone</div>
                <div class="patient-info-value"><?= SecurityHelper::sanitize($currentPatient["phone"] ?? "—") ?></div>
            </div>
            <div class="patient-info-item">
                <div class="patient-info-label">Groupe sanguin</div>
                <div class="patient-info-value"><?= $currentPatient["blood_type"] ?></div>
            </div>
            <div class="patient-info-item">
                <div class="patient-info-label">Allergies</div>
                <div class="patient-info-value"><?= SecurityHelper::sanitize($currentPatient["allergies"] ?? "Aucune") ?></div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($selectedPatient): ?>
    <div class="tabs">
        <button class="tab active" onclick="switchTab('records')"><i class="fas fa-notes-medical"></i> Dossiers</button>
        <button class="tab" onclick="switchTab('files')"><i class="fas fa-paperclip"></i> Fichiers (<?= count($files) ?>)</button>
        <button class="tab" onclick="switchTab('new')"><i class="fas fa-plus"></i> Nouveau</button>
    </div>

    <div id="tab-records" class="tab-content active">
        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title"><i class="fas fa-list"></i> Historique médical</h2>
            </div>
            <div class="table-wrapper">
                <?php if (count($records) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr><th>Date</th><th>Médecin</th><th>Diagnostic</th><th>Traitement</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $r): ?>
                                <tr>
                                    <td><div class="record-date"><?= date("d/m/Y", strtotime($r["record_date"])) ?></div></td>
                                    <td><div class="record-doctor">Dr. <?= SecurityHelper::sanitize($r["doctor_name"]) ?></div><div class="record-doctor"><?= SecurityHelper::sanitize($r["specialty"]) ?></div></td>
                                    <td><div class="record-diagnosis"><?= SecurityHelper::sanitize($r["diagnosis"] ?? "—") ?></div></td>
                                    <td><div class="record-diagnosis"><?= SecurityHelper::sanitize($r["treatment"] ?? "—") ?></div></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="?page=medical_records&patient_id=<?= $selectedPatient ?>&record_id=<?= $r['id'] ?>" class="btn btn-sm btn-secondary" title="Voir"><i class="fas fa-eye"></i></a>
                                            <a href="../src/views/pdf_generator.php?record_id=<?= $r['id'] ?>" class="btn btn-sm btn-secondary" title="PDF" target="_blank"><i class="fas fa-file-pdf"></i></a>
                                            <a href="?page=medical_records&patient_id=<?= $selectedPatient ?>&delete_record=<?= $r['id'] ?>&csrf_token=<?= SecurityHelper::getCsrfToken() ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce dossier ?');"><i class="fas fa-trash"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state"><div class="empty-icon"><i class="fas fa-folder-open"></i></div><p>Aucun dossier médical enregistré</p></div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($selectedRecord && ($r = $recordController->get($selectedRecord))): ?>
            <div class="form-container" style="background: var(--gray-50);">
                <h2 class="form-title"><i class="fas fa-eye"></i> Détail du dossier #<?= $r["id"] ?></h2>
                <div class="form-grid">
                    <div class="form-group"><label class="form-label">Symptômes</label><div class="form-input" style="height: auto; min-height: 60px; background: var(--white);"><?= nl2br(SecurityHelper::sanitize($r["symptoms"] ?? "—")) ?></div></div>
                    <div class="form-group"><label class="form-label">Diagnostic</label><div class="form-input" style="height: auto; min-height: 60px; background: var(--white);"><?= nl2br(SecurityHelper::sanitize($r["diagnosis"] ?? "—")) ?></div></div>
                    <div class="form-group"><label class="form-label">Traitement</label><div class="form-input" style="height: auto; min-height: 60px; background: var(--white);"><?= nl2br(SecurityHelper::sanitize($r["treatment"] ?? "—")) ?></div></div>
                    <div class="form-group"><label class="form-label">Prescriptions</label><div class="form-input" style="height: auto; min-height: 60px; background: var(--white);"><?= nl2br(SecurityHelper::sanitize($r["prescriptions"] ?? "—")) ?></div></div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div id="tab-files" class="tab-content">
        <div class="form-container">
            <h2 class="form-title"><i class="fas fa-upload"></i> Ajouter un fichier</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= SecurityHelper::getCsrfToken() ?>">
                <input type="hidden" name="file_patient_id" value="<?= $selectedPatient ?>">
                <div class="form-grid">
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Fichier (PDF, JPG, PNG, DOC - max 5MB)</label>
                        <input type="file" name="medical_file" class="form-input" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <input type="text" name="file_description" class="form-input" placeholder="Radio thorax, Bilan sanguin...">
                    </div>
                </div>
                <div class="form-buttons">
                    <button type="submit" name="upload_file" class="btn btn-primary"><i class="fas fa-cloud-upload-alt"></i> Upload</button>
                </div>
            </form>
        </div>

        <div class="table-container">
            <div class="table-header"><h2 class="table-title"><i class="fas fa-paperclip"></i> Fichiers joints</h2></div>
            <div style="padding: 16px 24px;">
                <?php if (count($files) > 0): ?>
                    <?php foreach ($files as $f): ?>
                        <div class="file-item">
                            <div class="file-icon"><i class="fas fa-file-<?= in_array($f['file_type'], ['jpg','jpeg','png']) ? 'image' : ($f['file_type'] === 'pdf' ? 'pdf' : 'alt') ?>"></i></div>
                            <div class="file-info">
                                <div class="file-name"><?= SecurityHelper::sanitize($f["file_name"]) ?></div>
                                <div class="file-meta"><?= strtoupper($f["file_type"]) ?> · <?= number_format($f["file_size"] / 1024, 1) ?> Ko · <?= SecurityHelper::sanitize($f["description"] ?? "") ?> · par <?= SecurityHelper::sanitize($f["uploaded_by_name"] ?? "Inconnu") ?></div>
                            </div>
                            <a href="../../<?= SecurityHelper::sanitize($f['file_path']) ?>" class="btn btn-sm btn-secondary" target="_blank" download><i class="fas fa-download"></i></a>
                            <a href="?page=medical_records&patient_id=<?= $selectedPatient ?>&delete_file=<?= $f['id'] ?>&csrf_token=<?= SecurityHelper::getCsrfToken() ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce fichier ?');"><i class="fas fa-trash"></i></a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state"><div class="empty-icon"><i class="fas fa-folder-open"></i></div><p>Aucun fichier joint</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="tab-new" class="tab-content">
        <div class="form-container">
            <h2 class="form-title"><i class="fas fa-plus"></i> Nouveau dossier médical</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= SecurityHelper::getCsrfToken() ?>">
                <input type="hidden" name="patient_id" value="<?= $selectedPatient ?>">
                <input type="hidden" name="appointment_id" value="<?= $appointmentId ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Médecin traitant *</label>
                        <select name="doctor_id" class="form-select" required>
                            <option value="">Sélectionner...</option>
                            <?php foreach ($doctors as $d): ?>
                                <option value="<?= $d['id'] ?>" <?= ($doctorId == $d['id']) ? 'selected' : '' ?>>Dr. <?= SecurityHelper::sanitize($d['full_name']) ?> (<?= SecurityHelper::sanitize($d['specialty']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date du dossier *</label>
                        <input type="date" name="record_date" class="form-input" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Symptômes</label>
                        <textarea name="symptoms" class="form-textarea" placeholder="Décrivez les symptômes observés..."></textarea>
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Diagnostic</label>
                        <textarea name="diagnosis" class="form-textarea" placeholder="Diagnostic posé..."></textarea>
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Traitement recommandé</label>
                        <textarea name="treatment" class="form-textarea" placeholder="Protocole de traitement..."></textarea>
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Prescriptions</label>
                        <textarea name="prescriptions" class="form-textarea" placeholder="Médicaments prescrits, posologie..."></textarea>
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Notes complémentaires</label>
                        <textarea name="notes" class="form-textarea" placeholder="Remarques additionnelles..."></textarea>
                    </div>
                </div>
                <div class="form-buttons">
                    <button type="submit" name="add_record" class="btn btn-success"><i class="fas fa-save"></i> Enregistrer le dossier</button>
                    <button type="reset" class="btn btn-secondary"><i class="fas fa-redo"></i> Réinitialiser</button>
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="form-container" style="text-align: center; padding: 60px 24px;">
        <div class="empty-icon" style="font-size: 3rem; margin-bottom: 16px;"><i class="fas fa-user-injured" style="color: var(--gray-300);"></i></div>
        <h3 style="font-size: 1.2rem; font-weight: 600; color: var(--gray-900); margin-bottom: 8px;">Sélectionnez un patient</h3>
        <p style="color: var(--gray-600); font-size: 0.9rem;">Veuillez choisir un patient dans la liste ci-dessus pour consulter ou créer un dossier médical.</p>
    </div>
<?php endif; ?>

<script>
function switchTab(tabId) {
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    event.target.closest('.tab').classList.add('active');
    document.getElementById('tab-' + tabId).classList.add('active');
}
</script>
