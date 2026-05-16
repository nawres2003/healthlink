<?php
require_once "../src/config/config.php";
require_once "../src/helpers/SecurityHelper.php";
require_once "../src/classes/Database.php";
require_once "../src/controllers/PatientController.php";

SecurityHelper::initSession();
$db = Database::getInstance()->connect();
$patientController = new PatientController($db);

$message = "";
$messageType = "";
$search = $_GET["search"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["add_patient"])) {
        SecurityHelper::validateCsrf();
        $result = $patientController->add([
            "full_name" => $_POST["name"],
            "email" => $_POST["email"],
            "phone" => $_POST["phone"] ?? null,
            "address" => $_POST["address"] ?? null,
            "birth_date" => $_POST["birth_date"] ?? null,
            "gender" => $_POST["gender"] ?? "autre",
            "blood_type" => $_POST["blood_type"] ?? "Inconnu",
            "allergies" => $_POST["allergies"] ?? null
        ]);

        if ($result === "EMAIL_EXISTS") {
            $message = "Cet email existe déjà";
            $messageType = "error";
        } elseif ($result) {
            $message = "Patient ajouté avec succès";
            $messageType = "success";
            SecurityHelper::auditLog("CREATE", "patient", $db->lastInsertId(), "Création patient: " . $_POST["name"]);
        } else {
            $message = "Erreur lors de l'ajout";
            $messageType = "error";
        }
    } elseif (isset($_POST["edit_patient"])) {
        SecurityHelper::validateCsrf();
        $patientController->update($_POST["patient_id"], [
            "full_name" => $_POST["name"],
            "email" => $_POST["email"],
            "phone" => $_POST["phone"] ?? null,
            "address" => $_POST["address"] ?? null,
            "birth_date" => $_POST["birth_date"] ?? null,
            "gender" => $_POST["gender"] ?? "autre",
            "blood_type" => $_POST["blood_type"] ?? "Inconnu",
            "allergies" => $_POST["allergies"] ?? null
        ]);
        $message = "Patient mis à jour";
        $messageType = "success";
    }
}

if (isset($_GET["delete"])) {
    $patientController->delete($_GET["delete"]);
    $message = "Patient supprimé";
    $messageType = "success";
    SecurityHelper::auditLog("DELETE", "patient", $_GET["delete"]);
}

$patients = $patientController->list($search);
$editPatient = null;
if (isset($_GET["edit"])) {
    $editPatient = $patientController->get($_GET["edit"]);
}
?>

<style>
:root { --primary: #2563eb; --primary-light: #3b82f6; --accent-peach: #f97316; --success: #10b981; --danger: #ef4444; --warning: #f59e0b; --gray-50: #f9fafb; --gray-100: #f3f4f6; --gray-200: #e5e7eb; --gray-300: #d1d5db; --gray-600: #4b5563; --gray-900: #111827; --white: #ffffff; }
.header { margin-bottom: 28px; }
.header-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); margin-bottom: 4px; display: flex; align-items: center; gap: 12px; }
.header-subtitle { font-size: 0.9rem; color: var(--gray-600); }
.alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-size: 0.9rem; border-left: 3px solid; animation: slideInDown 0.3s ease-out; }
.alert-success { background: rgba(16,185,129,0.08); border-left-color: var(--success); color: #047857; }
.alert-error { background: rgba(239,68,68,0.08); border-left-color: var(--danger); color: #991b1b; }
@keyframes slideInDown { from { opacity:0; transform: translateY(-10px); } to { opacity:1; transform: translateY(0); } }

.search-bar { display: flex; gap: 12px; margin-bottom: 20px; }
.search-input { flex: 1; padding: 10px 14px; border: 1px solid var(--gray-200); border-radius: 10px; font-family: 'Sora', sans-serif; font-size: 0.9rem; background: var(--white); transition: all 0.2s ease; }
.search-input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
.search-btn { padding: 10px 18px; background: var(--primary); color: white; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; }

.form-container { background: var(--white); border-radius: 16px; border: 1px solid var(--gray-200); padding: 24px; margin-bottom: 28px; }
.form-title { font-size: 1.1rem; font-weight: 600; margin-bottom: 20px; color: var(--gray-900); display: flex; align-items: center; gap: 10px; }
.form-title i { color: var(--primary); }
.form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 16px; }
.form-group { display: flex; flex-direction: column; }
.form-label { font-size: 0.85rem; font-weight: 500; color: var(--gray-900); margin-bottom: 6px; }
.form-input, .form-select, .form-textarea { padding: 10px 12px; border: 1px solid var(--gray-200); border-radius: 8px; font-size: 0.9rem; font-family: 'Sora', sans-serif; transition: all 0.2s ease; background: var(--gray-100); color: var(--gray-900); }
.form-input:focus, .form-select:focus, .form-textarea:focus { outline: none; border-color: var(--primary); background: var(--white); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
.form-textarea { resize: vertical; min-height: 80px; }
.form-buttons { display: flex; gap: 10px; }
.btn { padding: 10px 20px; border: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; cursor: pointer; transition: all 0.2s ease; font-family: 'Sora', sans-serif; display: inline-flex; align-items: center; gap: 8px; }
.btn-primary { background: var(--primary); color: white; }
.btn-primary:hover { background: #1d4ed8; box-shadow: 0 4px 12px rgba(37,99,235,0.3); transform: translateY(-1px); }
.btn-secondary { background: var(--gray-100); color: var(--gray-600); }
.btn-secondary:hover { background: var(--gray-200); }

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
.patient-name { font-weight: 600; color: var(--gray-900); }
.patient-meta { font-size: 0.8rem; color: var(--gray-600); }
.badge { display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; }
.badge-male { background: rgba(59,130,246,0.1); color: #1d4ed8; }
.badge-female { background: rgba(236,72,153,0.1); color: #be185d; }
.btn-group { display: flex; gap: 6px; }
.btn-sm { padding: 6px 10px; font-size: 0.8rem; border-radius: 6px; text-decoration: none; }
.btn-edit { background: rgba(37,99,235,0.1); color: var(--primary); border: 1px solid rgba(37,99,235,0.2); }
.btn-edit:hover { background: rgba(37,99,235,0.2); }
.btn-delete { background: rgba(239,68,68,0.1); color: var(--danger); border: 1px solid rgba(239,68,68,0.2); }
.btn-delete:hover { background: rgba(239,68,68,0.2); }
.empty-state { padding: 48px 24px; text-align: center; color: var(--gray-600); }
.empty-icon { font-size: 2.5rem; color: var(--gray-300); margin-bottom: 12px; }
.empty-text { font-size: 0.95rem; font-weight: 600; color: var(--gray-900); }
@media (max-width: 768px) {
    .form-grid { grid-template-columns: 1fr; }
    .table th, .table td { padding: 10px 12px; font-size: 0.8rem; }
    .btn-group { flex-direction: column; }
}
</style>

<div class="header">
    <h1 class="header-title"><i class="fas fa-users" style="color: var(--primary);"></i> Patients</h1>
    <p class="header-subtitle">Gérez les dossiers des patients</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <span><?= SecurityHelper::sanitize($message) ?></span>
    </div>
<?php endif; ?>

<div class="search-bar">
    <form method="GET" style="display: flex; gap: 12px; flex: 1;">
        <input type="hidden" name="page" value="patients">
        <input type="text" name="search" class="search-input" placeholder="Rechercher un patient..." value="<?= SecurityHelper::sanitize($search) ?>">
        <button type="submit" class="search-btn"><i class="fas fa-search"></i></button>
        <?php if ($search): ?>
            <a href="?page=patients" class="btn btn-secondary"><i class="fas fa-times"></i></a>
        <?php endif; ?>
    </form>
</div>

<div class="form-container">
    <h2 class="form-title">
        <i class="fas fa-<?= $editPatient ? 'edit' : 'plus' ?>"></i>
        <?= $editPatient ? 'Modifier le patient' : 'Ajouter un patient' ?>
    </h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= SecurityHelper::getCsrfToken() ?>">
        <?php if ($editPatient): ?>
            <input type="hidden" name="patient_id" value="<?= $editPatient['id'] ?>">
        <?php endif; ?>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Nom complet *</label>
                <input type="text" name="name" class="form-input" value="<?= $editPatient ? SecurityHelper::sanitize($editPatient['full_name']) : '' ?>" placeholder="Jean Dupont" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email *</label>
                <input type="email" name="email" class="form-input" value="<?= $editPatient ? SecurityHelper::sanitize($editPatient['email']) : '' ?>" placeholder="patient@example.com" required>
            </div>
            <div class="form-group">
                <label class="form-label">Téléphone</label>
                <input type="tel" name="phone" class="form-input" value="<?= $editPatient ? SecurityHelper::sanitize($editPatient['phone'] ?? '') : '' ?>" placeholder="+33 6 XX XX XX XX">
            </div>
            <div class="form-group">
                <label class="form-label">Adresse</label>
                <input type="text" name="address" class="form-input" value="<?= $editPatient ? SecurityHelper::sanitize($editPatient['address'] ?? '') : '' ?>" placeholder="12 Rue de Paris">
            </div>
            <div class="form-group">
                <label class="form-label">Date de naissance</label>
                <input type="date" name="birth_date" class="form-input" value="<?= $editPatient ? SecurityHelper::sanitize($editPatient['birth_date'] ?? '') : '' ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Genre</label>
                <select name="gender" class="form-select">
                    <option value="autre" <?= ($editPatient['gender'] ?? '') === 'autre' ? 'selected' : '' ?>>Non spécifié</option>
                    <option value="homme" <?= ($editPatient['gender'] ?? '') === 'homme' ? 'selected' : '' ?>>Homme</option>
                    <option value="femme" <?= ($editPatient['gender'] ?? '') === 'femme' ? 'selected' : '' ?>>Femme</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Groupe sanguin</label>
                <select name="blood_type" class="form-select">
                    <?php foreach (['Inconnu', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bt): ?>
                        <option value="<?= $bt ?>" <?= ($editPatient['blood_type'] ?? 'Inconnu') === $bt ? 'selected' : '' ?>><?= $bt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label">Allergies / Remarques</label>
                <textarea name="allergies" class="form-textarea" placeholder="Pénicilline, Latex..."><?= $editPatient ? SecurityHelper::sanitize($editPatient['allergies'] ?? '') : '' ?></textarea>
            </div>
        </div>
        <div class="form-buttons">
            <button type="submit" name="<?= $editPatient ? 'edit_patient' : 'add_patient' ?>" class="btn btn-primary">
                <i class="fas fa-<?= $editPatient ? 'save' : 'user-plus' ?>"></i> <?= $editPatient ? 'Mettre à jour' : 'Ajouter' ?>
            </button>
            <?php if ($editPatient): ?>
                <a href="?page=patients" class="btn btn-secondary"><i class="fas fa-times"></i> Annuler</a>
            <?php else: ?>
                <button type="reset" class="btn btn-secondary"><i class="fas fa-redo"></i> Réinitialiser</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-container">
    <div class="table-header">
        <h2 class="table-title"><i class="fas fa-list"></i> Liste des patients (<?= count($patients) ?>)</h2>
    </div>
    <div class="table-wrapper">
        <?php if (count($patients) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Contact</th>
                        <th>Infos médicales</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patients as $p): ?>
                        <tr>
                            <td>
                                <div class="patient-name"><?= SecurityHelper::sanitize($p['full_name']) ?></div>
                                <div class="patient-meta"><?= $p['gender'] !== 'autre' ? '<span class="badge badge-' . ($p['gender'] === 'homme' ? 'male' : 'female') . '">' . ucfirst($p['gender']) . '</span>' : '' ?> <?= $p['birth_date'] ? '· ' . date('d/m/Y', strtotime($p['birth_date'])) : '' ?></div>
                            </td>
                            <td>
                                <div class="patient-meta"><i class="fas fa-envelope" style="width: 16px;"></i> <?= SecurityHelper::sanitize($p['email']) ?></div>
                                <div class="patient-meta"><i class="fas fa-phone" style="width: 16px;"></i> <?= SecurityHelper::sanitize($p['phone'] ?? '—') ?></div>
                            </td>
                            <td>
                                <div class="patient-meta"><i class="fas fa-tint" style="width: 16px; color: var(--danger);"></i> <?= $p['blood_type'] ?></div>
                                <div class="patient-meta" style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;"><i class="fas fa-allergies" style="width: 16px;"></i> <?= SecurityHelper::sanitize($p['allergies'] ?? 'Aucune') ?></div>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="?page=patients&edit=<?= $p['id'] ?>" class="btn btn-sm btn-edit"><i class="fas fa-edit"></i></a>
                                    <a href="?page=medical_records&patient_id=<?= $p['id'] ?>" class="btn btn-sm btn-edit" title="Dossier médical"><i class="fas fa-file-medical"></i></a>
                                    <a href="?page=patients&delete=<?= $p['id'] ?>" class="btn btn-sm btn-delete" onclick="return confirm('Confirmer la suppression ?');"><i class="fas fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-inbox"></i></div>
                <p class="empty-text">Aucun patient enregistré</p>
            </div>
        <?php endif; ?>
    </div>
</div>
