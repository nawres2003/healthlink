<?php
$patientId = $_SESSION["patient"]["id"];

$stmt = $db->prepare("
    SELECT 
        a.*,
        d.full_name AS doctor_name,
        d.specialty
    FROM appointments a
    LEFT JOIN doctors d ON d.id = a.doctor_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC
");
$stmt->execute([$patientId]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.appointments-card {
    background: white;
    border: 1px solid var(--gray-200);
    border-radius: 22px;
    padding: 24px;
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

.appointment-list {
    display: grid;
    gap: 16px;
}

.appointment-item {
    display: grid;
    grid-template-columns: 80px 1fr auto;
    gap: 18px;
    align-items: center;
    background: var(--gray-50);
    border: 1px solid var(--gray-200);
    border-radius: 18px;
    padding: 18px;
}

.date-box {
    width: 70px;
    height: 70px;
    border-radius: 18px;
    background: var(--primary-soft);
    color: var(--primary);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    font-weight: 800;
}

.date-box .day {
    font-size: 1.5rem;
}

.date-box .month {
    font-size: 0.75rem;
    text-transform: uppercase;
}

.appointment-info h3 {
    font-size: 1rem;
    margin-bottom: 6px;
}

.appointment-info p {
    color: var(--gray-500);
    font-size: 0.88rem;
    margin-bottom: 4px;
}

.status {
    padding: 7px 12px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 800;
    text-align: center;
}

.status-confirmed {
    background: #dcfce7;
    color: #166534;
}

.status-pending {
    background: #fef3c7;
    color: #92400e;
}

.status-cancelled {
    background: #fee2e2;
    color: #991b1b;
}

.status-completed {
    background: var(--primary-soft);
    color: var(--primary);
}

.empty-state {
    text-align: center;
    padding: 48px;
    color: var(--gray-500);
}

.empty-state i {
    font-size: 2.5rem;
    color: var(--primary);
    margin-bottom: 14px;
}

@media (max-width: 750px) {
    .appointment-item {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="appointments-card">
    <div class="page-title">Mes rendez-vous</div>
    <div class="page-subtitle">
        Consultez vos rendez-vous passés et à venir.
    </div>

    <?php if (count($appointments) > 0): ?>
        <div class="appointment-list">
            <?php foreach ($appointments as $a): ?>
                <?php
                    $statusClass = "status-" . strtolower($a["status"]);
                ?>

                <div class="appointment-item">
                    <div class="date-box">
                        <div class="day"><?= date("d", strtotime($a["appointment_date"])) ?></div>
                        <div class="month"><?= date("M", strtotime($a["appointment_date"])) ?></div>
                    </div>

                    <div class="appointment-info">
                        <h3>Dr. <?= htmlspecialchars($a["doctor_name"]) ?></h3>
                        <p>
                            <i class="fas fa-stethoscope"></i>
                            <?= htmlspecialchars($a["specialty"]) ?>
                        </p>
                        <p>
                            <i class="fas fa-clock"></i>
                            <?= date("d/m/Y à H:i", strtotime($a["appointment_date"])) ?>
                        </p>
                    </div>

                    <div>
                        <span class="status <?= $statusClass ?>">
                            <?= ucfirst(htmlspecialchars($a["status"])) ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-calendar-xmark"></i>
            <h3>Aucun rendez-vous</h3>
            <p>Vous n’avez pas encore pris de rendez-vous.</p>
            <br>
            <a href="patient_index.php?page=book_appointment" class="btn-primary">
                <i class="fas fa-calendar-plus"></i>
                Prendre rendez-vous
            </a>
        </div>
    <?php endif; ?>
</div>