<?php
require_once "../src/config/config.php";
require_once "../src/helpers/SecurityHelper.php";
require_once "../src/classes/Database.php";
require_once "../src/controllers/AppointmentController.php";
require_once "../src/controllers/PatientController.php";
require_once "../src/controllers/DoctorController.php";
require_once "../src/services/SlotService.php";

SecurityHelper::initSession();
$db = Database::getInstance()->connect();
$appointmentController = new AppointmentController($db);
$patientController = new PatientController($db);
$doctorController = new DoctorController($db);
$slotService = new SlotService($db);

$message = "";
$messageType = "";

$selectedDoctor = $_POST["doctor_id"] ?? $_GET["doctor_id"] ?? 1;
$selectedDate = $_POST["date_filter"] ?? $_GET["date"] ?? date("Y-m-d");
$selectedPatient = $_POST["patient_id"] ?? null;

$slots = $slotService->getAvailableSlots($selectedDoctor, $selectedDate);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["create"])) {
    SecurityHelper::validateCsrf();
    if (!$selectedPatient) {
        $message = "Veuillez sélectionner un patient";
        $messageType = "error";
    } else {
        $result = $appointmentController->add(
            $_POST["patient_id"],
            $_POST["doctor_id"],
            $_POST["slot"]
        );
        if ($result["status"] === "CREATED") {
            $message = "Rendez-vous confirmé avec succès";
            $messageType = "success";
            $selectedPatient = null;
            $slots = $slotService->getAvailableSlots($selectedDoctor, $selectedDate);
        } elseif ($result["status"] === "NO_SLOT") {
            $message = "Le créneau sélectionné n'est plus disponible";
            $messageType = "error";
        } elseif ($result["status"] === "CONFLICT") {
            $message = $result["message"];
            $messageType = "error";
        } else {
            $message = "Erreur lors de la création";
            $messageType = "error";
        }
    }
}

if (isset($_GET["delete"])) {
    SecurityHelper::validateCsrf();
    $appointmentController->delete($_GET["delete"]);
    $message = "Rendez-vous annulé";
    $messageType = "success";
}

if (isset($_GET["status_update"]) && isset($_GET["new_status"])) {
    SecurityHelper::validateCsrf();
    $appointmentController->updateStatus($_GET["status_update"], $_GET["new_status"]);
    $message = "Statut mis à jour";
    $messageType = "success";
}

$appointments = $appointmentController->list();
$patients = $patientController->list();
$doctors = $doctorController->list();
?>

<style>
:root { --primary: #2563eb; --primary-light: #3b82f6; --accent-peach: #f97316; --success: #10b981; --danger: #ef4444; --warning: #f59e0b; --gray-50: #f9fafb; --gray-100: #f3f4f6; --gray-200: #e5e7eb; --gray-600: #4b5563; --gray-900: #111827; --white: #ffffff; }
.header { margin-bottom: 28px; }
.header-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); margin-bottom: 4px; display: flex; align-items: center; gap: 12px; }
.header-subtitle { font-size: 0.9rem; color: var(--gray-600); }
.alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-size: 0.9rem; border-left: 3px solid; animation: slideInDown 0.3s ease-out; }
.alert-success { background: rgba(16,185,129,0.08); border-left-color: var(--success); color: #047857; }
.alert-error { background: rgba(239,68,68,0.08); border-left-color: var(--danger); color: #991b1b; }
@keyframes slideInDown { from { opacity:0; transform: translateY(-10px); } to { opacity:1; transform: translateY(0); } }
.form-container { background: var(--white); border-radius: 16px; border: 1px solid var(--gray-200); padding: 24px; margin-bottom: 28px; }
.form-title { font-size: 1.1rem; font-weight: 600; margin-bottom: 20px; color: var(--gray-900); display: flex; align-items: center; gap: 10px; }
.form-title i { color: var(--primary); }
.form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 16px; }
.form-group { display: flex; flex-direction: column; }
.form-label { font-size: 0.85rem; font-weight: 500; color: var(--gray-900); margin-bottom: 6px; }
.form-input, .form-select { padding: 10px 12px; border: 1px solid var(--gray-200); border-radius: 8px; font-size: 0.9rem; font-family: 'Sora', sans-serif; transition: all 0.2s ease; background: var(--gray-100); color: var(--gray-900); }
.form-input:focus, .form-select:focus { outline: none; border-color: var(--primary); background: var(--white); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
.slots-info { padding: 10px 12px; background: var(--gray-100); border-radius: 6px; font-size: 0.85rem; color: var(--gray-600); margin-bottom: 8px; display: flex; align-items: center; gap: 8px; }
.slots-info.empty { background: rgba(239,68,68,0.06); border-left: 3px solid var(--danger); color: #991b1b; }
.form-buttons { display: flex; gap: 10px; }
.btn { padding: 10px 20px; border: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; cursor: pointer; transition: all 0.2s ease; font-family: 'Sora', sans-serif; display: inline-flex; align-items: center; gap: 8px; }
.btn-primary { background: var(--primary); color: white; }
.btn-primary:hover:not(:disabled) { background: #1d4ed8; box-shadow: 0 4px 12px rgba(37,99,235,0.3); transform: translateY(-1px); }
.btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
.table-container { background: var(--white); border-radius: 16px; border: 1px solid var(--gray-200); overflow: hidden; }
.table-header { padding: 20px 24px; border-bottom: 1px solid var(--gray-200); display: flex; justify-content: space-between; align-items: center; }
.table-title { font-size: 1.1rem; font-weight: 600; color: var(--gray-900); display: flex; align-items: center; gap: 10px; }
.table-title i { color: var(--primary); }
.table-wrapper { overflow-x: auto; }
.table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
.table thead { background: var(--gray-100); }
.table th { padding: 12px 24px; text-align: left; font-weight: 600; color: var(--gray-600); text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; border-bottom: 1px solid var(--gray-200); }
.table td { padding: 16px 24px; border-bottom: 1px solid var(--gray-200); color: var(--gray-900); }
.table tbody tr:hover { background: var(--gray-50); }
.appointment-patient { font-weight: 600; color: var(--gray-900); }
.appointment-doctor { color: var(--primary); font-weight: 500; }
.appointment-date { font-size: 0.9rem; color: var(--gray-600); display: flex; align-items: center; gap: 6px; }
.status-badge { display: inline-block; padding: 6px 12px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; text-align: center; }
.status-confirmed { background: rgba(16,185,129,0.1); color: #047857; }
.status-pending { background: rgba(245,158,11,0.1); color: #92400e; }
.status-cancelled { background: rgba(239,68,68,0.1); color: #991b1b; }
.status-completed { background: rgba(37,99,235,0.1); color: #1d4ed8; }
.btn-group { display: flex; gap: 6px; }
.btn-sm { padding: 6px 10px; font-size: 0.8rem; border-radius: 6px; text-decoration: none; }
.btn-edit { background: rgba(37,99,235,0.1); color: var(--primary); border: 1px solid rgba(37,99,235,0.2); }
.btn-edit:hover { background: rgba(37,99,235,0.2); }
.btn-delete { background: rgba(239,68,68,0.1); color: var(--danger); border: 1px solid rgba(239,68,68,0.2); }
.btn-delete:hover { background: rgba(239,68,68,0.2); }
.empty-state { padding: 48px 24px; text-align: center; color: var(--gray-600); }
.empty-icon { font-size: 2.5rem; color: var(--gray-300); margin-bottom: 12px; }
.empty-text { font-size: 0.95rem; font-weight: 600; color: var(--gray-900); }
@media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .table th, .table td { padding: 10px 12px; font-size: 0.8rem; } }
</style>

<div class="header">
    <h1 class="header-title"><i class="fas fa-calendar" style="color: var(--primary);"></i> Rendez-vous</h1>
    <p class="header-subtitle">Gérez les rendez-vous des patients avec logique anti-conflits</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <span><?= SecurityHelper::sanitize($message) ?></span>
    </div>
<?php endif; ?>

<div class="form-container">
    <h2 class="form-title"><i class="fas fa-plus"></i> Créer un rendez-vous</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= SecurityHelper::getCsrfToken() ?>">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Patient *</label>
                <select name="patient_id" class="form-select" required>
                    <option value="">Sélectionner...</option>
                    <?php foreach ($patients as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= $selectedPatient == $p['id'] ? 'selected' : '' ?>><?= SecurityHelper::sanitize($p['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Médecin *</label>
                <select name="doctor_id" class="form-select" required onchange="this.form.submit()">
                    <?php foreach ($doctors as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= $selectedDoctor == $d['id'] ? 'selected' : '' ?>><?= SecurityHelper::sanitize($d['full_name']) ?> (<?= SecurityHelper::sanitize($d['specialty']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Date *</label>
                <input type="date" name="date_filter" class="form-input" value="<?= $selectedDate ?>" onchange="this.form.submit()" required min="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Créneau *</label>
                <?php if (!empty($slots)): ?>
                    <div class="slots-info"><i class="fas fa-clock"></i> <?= count($slots) ?> créneaux disponibles</div>
                    <select name="slot" class="form-select" required>
                        <option value="">Sélectionner...</option>
                        <?php foreach ($slots as $s): ?>
                            <option value="<?= $s['slot_start'] ?>"><?= date("H:i", strtotime($s['slot_start'])) ?> - <?= date("H:i", strtotime($s['slot_end'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <div class="slots-info empty"><i class="fas fa-exclamation-circle"></i> Aucun créneau disponible</div>
                    <select class="form-select" disabled><option>Aucun créneau</option></select>
                <?php endif; ?>
            </div>
        </div>
        <div class="form-buttons">
            <button type="submit" name="create" class="btn btn-primary" <?= empty($slots) ? 'disabled' : '' ?>><i class="fas fa-calendar-plus"></i> Créer le rendez-vous</button>
        </div>
    </form>
</div>

<div class="table-container">
    <div class="table-header">
        <h2 class="table-title"><i class="fas fa-list"></i> Liste des rendez-vous (<?= count($appointments) ?>)</h2>
    </div>
    <div class="table-wrapper">
        <?php if (count($appointments) > 0): ?>
            <table class="table">
                <thead>
                    <tr><th>Patient</th><th>Médecin</th><th>Spécialité</th><th>Date & Heure</th><th>Statut</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $a): ?>
                        <tr>
                            <td><div class="appointment-patient"><?= SecurityHelper::sanitize($a['patient'] ?? 'N/A') ?></div></td>
                            <td><div class="appointment-doctor"><?= SecurityHelper::sanitize($a['doctor'] ?? 'N/A') ?></div></td>
                            <td><?= SecurityHelper::sanitize($a['specialty'] ?? 'N/A') ?></td>
                            <td><div class="appointment-date"><i class="fas fa-calendar-alt"></i> <?= date('d/m/Y H:i', strtotime($a['appointment_date'])) ?></div></td>
                            <td><span class="status-badge status-<?= strtolower($a['status'] ?? 'pending') ?>"><?= ucfirst($a['status'] ?? 'Pending') ?></span></td>
                            <td>
                                <div class="btn-group">
                                    <?php if ($a['status'] === 'pending'): ?>
                                        <a href="?page=appointments&status_update=<?= $a['id'] ?>&new_status=confirmed&csrf_token=<?= SecurityHelper::getCsrfToken() ?>" class="btn btn-sm btn-edit" title="Confirmer"><i class="fas fa-check"></i></a>
                                    <?php endif; ?>
                                    <?php if (in_array($a['status'], ['pending', 'confirmed'])): ?>
                                        <a href="?page=appointments&status_update=<?= $a['id'] ?>&new_status=cancelled&csrf_token=<?= SecurityHelper::getCsrfToken() ?>" class="btn btn-sm btn-edit" title="Annuler"><i class="fas fa-ban"></i></a>
                                        <a href="?page=medical_records&appointment_id=<?= $a['id'] ?>&patient_id=<?= $a['patient_id'] ?>&doctor_id=<?= $a['doctor_id'] ?>" class="btn btn-sm btn-edit" title="Dossier médical"><i class="fas fa-file-medical"></i></a>
                                    <?php endif; ?>
                                    <a href="?page=appointments&delete=<?= $a['id'] ?>&csrf_token=<?= SecurityHelper::getCsrfToken() ?>" class="btn btn-sm btn-delete" onclick="return confirm('Confirmer la suppression ?');"><i class="fas fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state"><div class="empty-icon"><i class="fas fa-inbox"></i></div><p class="empty-text">Aucun rendez-vous enregistré</p></div>
        <?php endif; ?>
    </div>
</div>
