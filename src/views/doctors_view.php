<?php
require_once "../src/config/config.php";
require_once "../src/helpers/SecurityHelper.php";
require_once "../src/classes/Database.php";
require_once "../src/controllers/DoctorController.php";

SecurityHelper::initSession();
$db = Database::getInstance()->connect();
$doctorController = new DoctorController($db);

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_doctor"])) {
    SecurityHelper::validateCsrf();
    $result = $doctorController->add([
        "full_name" => $_POST["name"],
        "email" => $_POST["email"],
        "specialty" => $_POST["specialty"],
        "phone" => $_POST["phone"] ?? null,
        "license_number" => $_POST["license_number"] ?? null,
        "biography" => $_POST["biography"] ?? null
    ]);
    if ($result) {
        $message = "Médecin ajouté avec succès";
        $messageType = "success";
    } else {
        $message = "Erreur lors de l'ajout";
        $messageType = "error";
    }
}

if (isset($_GET["delete"])) {
    $doctorController->delete($_GET["delete"]);
    $message = "Médecin supprimé";
    $messageType = "success";
}

$doctors = $doctorController->list();
$specialties = [
    'Cardiologie','Dermatologie','Neurologie','Orthopédie','Pédiatrie',
    'Psychiatrie','Radiologie','Chirurgie','Gastro-entérologie','Pneumologie',
    'Ophtalmologie','ORL','Généraliste','Autre'
];
?>

<style>
:root { --primary: #2563eb; --accent-peach: #f97316; --success: #10b981; --danger: #ef4444; --gray-50: #f9fafb; --gray-100: #f3f4f6; --gray-200: #e5e7eb; --gray-600: #4b5563; --gray-900: #111827; --white: #ffffff; }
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
.table-header { padding: 20px 24px; border-bottom: 1px solid var(--gray-200); }
.table-title { font-size: 1.1rem; font-weight: 600; color: var(--gray-900); display: flex; align-items: center; gap: 10px; }
.table-title i { color: var(--primary); }
.table-wrapper { overflow-x: auto; }
.table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
.table thead { background: var(--gray-100); }
.table th { padding: 12px 24px; text-align: left; font-weight: 600; color: var(--gray-600); text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; border-bottom: 1px solid var(--gray-200); }
.table td { padding: 16px 24px; border-bottom: 1px solid var(--gray-200); color: var(--gray-900); }
.table tbody tr:hover { background: var(--gray-50); }
.doctor-name { font-weight: 600; color: var(--gray-900); }
.doctor-meta { font-size: 0.8rem; color: var(--gray-600); }
.specialty-badge { display: inline-block; background: rgba(37,99,235,0.1); color: var(--primary); padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; }
.btn-delete { padding: 8px 12px; background: rgba(239,68,68,0.1); color: var(--danger); border: 1px solid rgba(239,68,68,0.2); border-radius: 6px; cursor: pointer; font-size: 0.85rem; font-weight: 500; transition: all 0.2s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
.btn-delete:hover { background: rgba(239,68,68,0.2); border-color: var(--danger); }
.empty-state { padding: 48px 24px; text-align: center; color: var(--gray-600); }
.empty-icon { font-size: 2.5rem; color: var(--gray-300); margin-bottom: 12px; }
.empty-text { font-size: 0.95rem; font-weight: 600; color: var(--gray-900); }
@media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .table th, .table td { padding: 10px 12px; font-size: 0.8rem; } }
</style>

<div class="header">
    <h1 class="header-title"><i class="fas fa-stethoscope" style="color: var(--primary);"></i> Médecins</h1>
    <p class="header-subtitle">Gérez les médecins de votre plateforme</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <span><?= SecurityHelper::sanitize($message) ?></span>
    </div>
<?php endif; ?>

<div class="form-container">
    <h2 class="form-title"><i class="fas fa-plus"></i> Ajouter un médecin</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= SecurityHelper::getCsrfToken() ?>">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Nom complet *</label>
                <input type="text" name="name" class="form-input" placeholder="Dr. Jean Martin" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email *</label>
                <input type="email" name="email" class="form-input" placeholder="doctor@example.com" required>
            </div>
            <div class="form-group">
                <label class="form-label">Spécialité *</label>
                <select name="specialty" class="form-select" required>
                    <option value="">Sélectionner...</option>
                    <?php foreach ($specialties as $spec): ?>
                        <option value="<?= htmlspecialchars($spec) ?>"><?= htmlspecialchars($spec) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Téléphone</label>
                <input type="tel" name="phone" class="form-input" placeholder="+33 1 23 45 67 89">
            </div>
            <div class="form-group">
                <label class="form-label">N° Licence médicale</label>
                <input type="text" name="license_number" class="form-input" placeholder="CNOM-123456">
            </div>
            <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label">Biographie</label>
                <textarea name="biography" class="form-textarea" placeholder="Parcours et spécialisations..."></textarea>
            </div>
        </div>
        <div class="form-buttons">
            <button type="submit" name="add_doctor" class="btn btn-primary"><i class="fas fa-user-plus"></i> Ajouter</button>
            <button type="reset" class="btn btn-secondary"><i class="fas fa-redo"></i> Réinitialiser</button>
        </div>
    </form>
</div>

<div class="table-container">
    <div class="table-header">
        <h2 class="table-title"><i class="fas fa-list"></i> Liste des médecins (<?= count($doctors) ?>)</h2>
    </div>
    <div class="table-wrapper">
        <?php if (count($doctors) > 0): ?>
            <table class="table">
                <thead>
                    <tr><th>Nom</th><th>Spécialité</th><th>Contact</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($doctors as $d): ?>
                        <tr>
                            <td>
                                <div class="doctor-name"><?= SecurityHelper::sanitize($d['full_name']) ?></div>
                                <div class="doctor-meta">Licence: <?= SecurityHelper::sanitize($d['license_number'] ?? '—') ?></div>
                            </td>
                            <td><span class="specialty-badge"><?= SecurityHelper::sanitize($d['specialty']) ?></span></td>
                            <td>
                                <div class="doctor-meta"><i class="fas fa-envelope" style="width: 16px;"></i> <?= SecurityHelper::sanitize($d['email']) ?></div>
                                <div class="doctor-meta"><i class="fas fa-phone" style="width: 16px;"></i> <?= SecurityHelper::sanitize($d['phone'] ?? '—') ?></div>
                            </td>
                            <td>
                                <a href="?page=doctors&delete=<?= $d['id'] ?>" class="btn-delete" onclick="return confirm('Confirmer la suppression ?');"><i class="fas fa-trash"></i> Supprimer</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state"><div class="empty-icon"><i class="fas fa-inbox"></i></div><p class="empty-text">Aucun médecin enregistré</p></div>
        <?php endif; ?>
    </div>
</div>
