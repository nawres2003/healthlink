<?php
require_once "../src/config/config.php";
require_once "../src/helpers/SecurityHelper.php";
require_once "../src/classes/Database.php";
require_once "../src/controllers/DoctorController.php";
require_once "../src/services/SlotService.php";

$db = Database::getInstance()->connect();
$doctorController = new DoctorController($db);
$slotService = new SlotService($db);

$user = $_SESSION["user"];
$message = "";
$messageType = "";

$doctors = $doctorController->list();

$selectedDoctor = $_POST["doctor_id"] ?? $_GET["doctor_id"] ?? 1;
$selectedDate = $_POST["date"] ?? $_GET["date"] ?? date("Y-m-d");

// Créer les créneaux
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["generate"])) {
    SecurityHelper::validateCsrf();

    $created = $slotService->generateSlots($selectedDoctor, $selectedDate, 9, 17, 30);

    if ($created > 0) {
        $message = $created . " créneau(x) créé(s) avec succès.";
    } else {
        $message = "Les créneaux existent déjà pour cette date.";
    }

    $messageType = "success";
}

// Bloquer un créneau
if (isset($_GET["block"])) {
    SecurityHelper::validateCsrf();

    $slotService->blockSlot($_GET["block"], "Indisponibilité médecin");

    $message = "Créneau bloqué avec succès.";
    $messageType = "success";
}

// Débloquer un créneau
if (isset($_GET["unblock"])) {
    SecurityHelper::validateCsrf();

    $slotService->unblockSlot($_GET["unblock"]);

    $message = "Créneau débloqué avec succès.";
    $messageType = "success";
}

// Récupérer tous les créneaux de la date choisie
$slots = $slotService->getDoctorSlots($selectedDoctor, $selectedDate);
?>

<style>
.header {
    margin-bottom: 28px;
}

.header-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--gray-900);
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.header-subtitle {
    font-size: 0.9rem;
    color: var(--gray-600);
}

.alert {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 0.9rem;
    border-left: 3px solid;
}

.alert-success {
    background: rgba(16,185,129,0.08);
    border-left-color: var(--success);
    color: #047857;
}

.alert-error {
    background: rgba(239,68,68,0.08);
    border-left-color: var(--danger);
    color: #991b1b;
}

.form-container,
.table-container {
    background: var(--white);
    border-radius: 16px;
    border: 1px solid var(--gray-200);
    padding: 24px;
    margin-bottom: 28px;
}

.form-title,
.table-title {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 20px;
    color: var(--gray-900);
    display: flex;
    align-items: center;
    gap: 10px;
}

.form-title i,
.table-title i {
    color: var(--primary);
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-label {
    font-size: 0.85rem;
    font-weight: 500;
    color: var(--gray-900);
    margin-bottom: 6px;
}

.form-input,
.form-select {
    padding: 10px 12px;
    border: 1px solid var(--gray-200);
    border-radius: 8px;
    font-size: 0.9rem;
    font-family: 'Sora', sans-serif;
    background: var(--gray-100);
    color: var(--gray-900);
}

.form-input:focus,
.form-select:focus {
    outline: none;
    border-color: var(--primary);
    background: var(--white);
    box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
}

.form-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn {
    padding: 10px 18px;
    border: none;
    border-radius: 8px;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    font-family: 'Sora', sans-serif;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: var(--primary);
    color: white;
}

.btn-primary:hover {
    background: #1d4ed8;
}

.btn-success {
    background: rgba(16,185,129,0.12);
    color: #047857;
    border: 1px solid rgba(16,185,129,0.25);
}

.btn-success:hover {
    background: rgba(16,185,129,0.2);
}

.btn-warning {
    background: rgba(245,158,11,0.12);
    color: #92400e;
    border: 1px solid rgba(245,158,11,0.25);
}

.btn-warning:hover {
    background: rgba(245,158,11,0.2);
}

.table-wrapper {
    overflow-x: auto;
}

.table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
}

.table th {
    background: var(--gray-100);
    padding: 12px;
    text-align: left;
    font-size: 0.75rem;
    text-transform: uppercase;
    color: var(--gray-600);
    border-bottom: 1px solid var(--gray-200);
}

.table td {
    padding: 14px 12px;
    border-bottom: 1px solid var(--gray-200);
    color: var(--gray-900);
}

.table tbody tr:hover {
    background: var(--gray-50);
}

.badge {
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 600;
    display: inline-block;
}

.badge-available {
    background: rgba(16,185,129,0.12);
    color: #047857;
}

.badge-booked {
    background: rgba(37,99,235,0.12);
    color: #1d4ed8;
}

.badge-blocked {
    background: rgba(239,68,68,0.12);
    color: #991b1b;
}

.empty-state {
    padding: 40px;
    text-align: center;
    color: var(--gray-600);
}

.empty-state i {
    font-size: 2rem;
    margin-bottom: 10px;
    color: var(--gray-600);
}

.info-box {
    background: var(--gray-100);
    border-left: 4px solid var(--primary);
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    color: var(--gray-600);
    font-size: 0.9rem;
}

@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }

    .table th,
    .table td {
        padding: 10px;
        font-size: 0.8rem;
    }
}
</style>

<div class="header">
    <h1 class="header-title">
        <i class="fas fa-clock" style="color: var(--primary);"></i>
        Gestion des créneaux
    </h1>
    <p class="header-subtitle">
        Rechercher une date, créer les disponibilités, bloquer ou débloquer un créneau.
    </p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= SecurityHelper::sanitize($message) ?>
    </div>
<?php endif; ?>

<div class="form-container">
    <h2 class="form-title">
        <i class="fas fa-search"></i>
        Rechercher les disponibilités
    </h2>

    <form method="GET">
        <input type="hidden" name="page" value="slots">

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Médecin</label>
                <select name="doctor_id" class="form-select" required>
                    <?php foreach ($doctors as $doctor): ?>
                        <option value="<?= $doctor["id"] ?>" <?= $selectedDoctor == $doctor["id"] ? "selected" : "" ?>>
                            <?= SecurityHelper::sanitize($doctor["full_name"]) ?>
                            -
                            <?= SecurityHelper::sanitize($doctor["specialty"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Date recherchée</label>
                <input
                    type="date"
                    name="date"
                    class="form-input"
                    value="<?= SecurityHelper::sanitize($selectedDate) ?>"
                    min="<?= date("Y-m-d") ?>"
                    required
                >
            </div>
        </div>

        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i>
                Rechercher
            </button>
        </div>
    </form>
</div>

<div class="form-container">
    <h2 class="form-title">
        <i class="fas fa-calendar-plus"></i>
        Créer les créneaux pour cette date
    </h2>

    <div class="info-box">
        Médecin sélectionné :
        <strong>
            <?php
            foreach ($doctors as $doctor) {
                if ($doctor["id"] == $selectedDoctor) {
                    echo SecurityHelper::sanitize($doctor["full_name"] . " - " . $doctor["specialty"]);
                    break;
                }
            }
            ?>
        </strong>
        <br>
        Date sélectionnée :
        <strong><?= date("d/m/Y", strtotime($selectedDate)) ?></strong>
    </div>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= SecurityHelper::getCsrfToken() ?>">
        <input type="hidden" name="doctor_id" value="<?= SecurityHelper::sanitize($selectedDoctor) ?>">
        <input type="hidden" name="date" value="<?= SecurityHelper::sanitize($selectedDate) ?>">

        <button type="submit" name="generate" class="btn btn-success">
            <i class="fas fa-plus"></i>
            Créer automatiquement les créneaux 09:00 - 17:00
        </button>
    </form>
</div>

<div class="table-container">
    <h2 class="table-title">
        <i class="fas fa-list"></i>
        Disponibilités du <?= date("d/m/Y", strtotime($selectedDate)) ?>
    </h2>

    <?php if (!empty($slots)): ?>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Heure début</th>
                        <th>Heure fin</th>
                        <th>Statut</th>
                        <th>Raison blocage</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($slots as $slot): ?>
                        <tr>
                            <td><?= date("H:i", strtotime($slot["slot_start"])) ?></td>
                            <td><?= date("H:i", strtotime($slot["slot_end"])) ?></td>

                            <td>
                                <?php if ($slot["slot_status"] === "available"): ?>
                                    <span class="badge badge-available">Disponible</span>
                                <?php elseif ($slot["slot_status"] === "booked"): ?>
                                    <span class="badge badge-booked">Réservé</span>
                                <?php else: ?>
                                    <span class="badge badge-blocked">Bloqué</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= !empty($slot["block_reason"]) ? SecurityHelper::sanitize($slot["block_reason"]) : "-" ?>
                            </td>

                            <td>
                                <?php if ($slot["slot_status"] === "available"): ?>
                                    <a
                                        class="btn btn-warning"
                                        href="?page=slots&doctor_id=<?= $selectedDoctor ?>&date=<?= $selectedDate ?>&block=<?= $slot["id"] ?>&csrf_token=<?= SecurityHelper::getCsrfToken() ?>"
                                        onclick="return confirm('Voulez-vous bloquer ce créneau ?');"
                                    >
                                        <i class="fas fa-ban"></i>
                                        Bloquer
                                    </a>

                                <?php elseif ($slot["slot_status"] === "blocked"): ?>
                                    <a
                                        class="btn btn-success"
                                        href="?page=slots&doctor_id=<?= $selectedDoctor ?>&date=<?= $selectedDate ?>&unblock=<?= $slot["id"] ?>&csrf_token=<?= SecurityHelper::getCsrfToken() ?>"
                                        onclick="return confirm('Voulez-vous débloquer ce créneau ?');"
                                    >
                                        <i class="fas fa-unlock"></i>
                                        Débloquer
                                    </a>

                                <?php else: ?>
                                    <span style="color: var(--gray-600); font-size: 0.85rem;">
                                        Rendez-vous déjà pris
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-calendar-times"></i>
            <p>Aucun créneau trouvé pour cette date.</p>
            <p>Choisissez une date puis cliquez sur <strong>Créer automatiquement les créneaux</strong>.</p>
        </div>
    <?php endif; ?>
</div>