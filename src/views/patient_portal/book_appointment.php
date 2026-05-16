<?php
require_once "../src/services/SlotService.php";
require_once "../src/controllers/AppointmentController.php";

$patientId = $_SESSION["patient"]["id"];

$slotService = new SlotService($db);
$appointmentController = new AppointmentController($db);

$message = "";
$messageType = "";

$search = $_GET["specialty"] ?? "";
$selectedDoctor = $_GET["doctor_id"] ?? $_POST["doctor_id"] ?? null;
$selectedDate = $_GET["date"] ?? $_POST["date"] ?? date("Y-m-d");

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["book"])) {
    $doctorId = $_POST["doctor_id"];
    $slot = $_POST["slot"];

    $result = $appointmentController->add($patientId, $doctorId, $slot);

    if ($result["status"] === "CREATED") {
        $message = "Votre rendez-vous a été réservé avec succès.";
        $messageType = "success";
    } elseif ($result["status"] === "CONFLICT") {
        $message = $result["message"];
        $messageType = "error";
    } else {
        $message = "Ce créneau n'est plus disponible.";
        $messageType = "error";
    }
}

$sql = "SELECT * FROM doctors WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (full_name LIKE ? OR specialty LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY full_name ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

$slots = [];
if ($selectedDoctor) {
    $slots = $slotService->getAvailableSlots($selectedDoctor, $selectedDate);
}
?>

<style>
.search-card,
.doctors-card,
.slots-card {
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
    margin-bottom: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 220px auto;
    gap: 14px;
    align-items: end;
}

.form-group label {
    display: block;
    font-size: 0.85rem;
    font-weight: 700;
    margin-bottom: 8px;
}

.form-input,
.form-select {
    width: 100%;
    padding: 13px 14px;
    border-radius: 12px;
    border: 1px solid var(--gray-200);
    background: var(--gray-50);
    font-family: 'Sora', sans-serif;
}

.form-input:focus,
.form-select:focus {
    outline: none;
    border-color: var(--primary);
    background: white;
    box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
}

.btn-orange {
    background: var(--accent);
    color: white;
    border: none;
    padding: 13px 20px;
    border-radius: 12px;
    font-weight: 800;
    cursor: pointer;
    font-family: 'Sora', sans-serif;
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

.doctor-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 16px;
}

.doctor-item {
    border: 1px solid var(--gray-200);
    border-radius: 18px;
    padding: 18px;
    background: var(--gray-50);
    transition: 0.2s;
}

.doctor-item:hover {
    border-color: var(--primary);
    background: white;
    transform: translateY(-2px);
}

.doctor-top {
    display: flex;
    gap: 14px;
    align-items: center;
    margin-bottom: 14px;
}

.doctor-avatar {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
}

.doctor-name {
    font-weight: 800;
}

.doctor-specialty {
    font-size: 0.85rem;
    color: var(--gray-500);
    margin-top: 4px;
}

.doctor-bio {
    color: var(--gray-600);
    font-size: 0.85rem;
    line-height: 1.5;
    margin-bottom: 16px;
}

.select-doctor {
    display: inline-flex;
    background: var(--primary);
    color: white;
    padding: 10px 14px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 800;
    font-size: 0.85rem;
}

.slots-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
    gap: 12px;
}

.slot-option {
    position: relative;
}

.slot-option input {
    display: none;
}

.slot-option label {
    display: block;
    padding: 14px;
    background: var(--primary-soft);
    border: 2px solid transparent;
    border-radius: 14px;
    color: var(--primary);
    font-weight: 800;
    text-align: center;
    cursor: pointer;
}

.slot-option input:checked + label {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

.booking-footer {
    margin-top: 20px;
}

.empty-state {
    text-align: center;
    color: var(--gray-500);
    padding: 30px;
}

@media (max-width: 850px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div class="search-card">
    <div class="page-title">Rechercher un médecin</div>
    <div class="page-subtitle">
        Recherchez par nom, spécialité ou symptôme puis choisissez une date.
    </div>

    <form method="GET" action="patient_index.php">
        <input type="hidden" name="page" value="book_appointment">

        <div class="form-grid">
            <div class="form-group">
                <label>Spécialité ou médecin</label>
                <input 
                    type="text" 
                    name="specialty" 
                    class="form-input" 
                    placeholder="Cardiologie, Dermatologie, Généraliste..."
                    value="<?= htmlspecialchars($search) ?>"
                >
            </div>

            <div class="form-group">
                <label>Date</label>
                <input 
                    type="date" 
                    name="date" 
                    class="form-input" 
                    min="<?= date("Y-m-d") ?>"
                    value="<?= htmlspecialchars($selectedDate) ?>"
                >
            </div>

            <button type="submit" class="btn-orange">
                <i class="fas fa-search"></i>
                Rechercher
            </button>
        </div>
    </form>
</div>

<div class="doctors-card">
    <div class="page-title">Médecins disponibles</div>
    <div class="page-subtitle">
        Sélectionnez un médecin pour voir ses créneaux.
    </div>

    <?php if (count($doctors) > 0): ?>
        <div class="doctor-grid">
            <?php foreach ($doctors as $doctor): ?>
                <div class="doctor-item">
                    <div class="doctor-top">
                        <div class="doctor-avatar">
                            <i class="fas fa-user-md"></i>
                        </div>

                        <div>
                            <div class="doctor-name">
                                <?= htmlspecialchars($doctor["full_name"]) ?>
                            </div>
                            <div class="doctor-specialty">
                                <?= htmlspecialchars($doctor["specialty"]) ?>
                            </div>
                        </div>
                    </div>

                    <div class="doctor-bio">
                        <?= htmlspecialchars($doctor["biography"] ?? "Médecin disponible pour consultation.") ?>
                    </div>

                    <a 
                        href="patient_index.php?page=book_appointment&doctor_id=<?= $doctor["id"] ?>&date=<?= urlencode($selectedDate) ?>&specialty=<?= urlencode($search) ?>"
                        class="select-doctor"
                    >
                        Voir les disponibilités
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            Aucun médecin trouvé.
        </div>
    <?php endif; ?>
</div>

<?php if ($selectedDoctor): ?>
    <div class="slots-card">
        <div class="page-title">Créneaux disponibles</div>
        <div class="page-subtitle">
            Date sélectionnée : <strong><?= date("d/m/Y", strtotime($selectedDate)) ?></strong>
        </div>

        <?php if (count($slots) > 0): ?>
            <form method="POST">
                <input type="hidden" name="doctor_id" value="<?= htmlspecialchars($selectedDoctor) ?>">
                <input type="hidden" name="date" value="<?= htmlspecialchars($selectedDate) ?>">

                <div class="slots-grid">
                    <?php foreach ($slots as $slot): ?>
                        <div class="slot-option">
                            <input 
                                type="radio" 
                                name="slot" 
                                id="slot_<?= $slot["id"] ?>" 
                                value="<?= htmlspecialchars($slot["slot_start"]) ?>" 
                                required
                            >
                            <label for="slot_<?= $slot["id"] ?>">
                                <?= date("H:i", strtotime($slot["slot_start"])) ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="booking-footer">
                    <button type="submit" name="book" class="btn-primary">
                        <i class="fas fa-calendar-check"></i>
                        Confirmer le rendez-vous
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="empty-state">
                Aucun créneau disponible pour cette date.
                <br>
                Essayez une autre date ou contactez le cabinet.
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>