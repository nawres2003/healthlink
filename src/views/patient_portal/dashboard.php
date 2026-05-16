<?php
$patientId = $_SESSION["patient"]["id"];

$stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
$stmt->execute([$patientId]);
$totalAppointments = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM medical_records WHERE patient_id = ?");
$stmt->execute([$patientId]);
$totalRecords = $stmt->fetchColumn();

$stmt = $db->prepare("
    SELECT 
        a.*,
        d.full_name AS doctor_name,
        d.specialty
    FROM appointments a
    LEFT JOIN doctors d ON d.id = a.doctor_id
    WHERE a.patient_id = ?
    AND a.appointment_date >= NOW()
    ORDER BY a.appointment_date ASC
    LIMIT 4
");
$stmt->execute([$patientId]);
$upcomingAppointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->query("
    SELECT *
    FROM doctors
    ORDER BY full_name ASC
    LIMIT 5
");
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.hero {
    background: linear-gradient(135deg, var(--primary), #7c3aed);
    color: white;
    border-radius: 26px;
    padding: 34px;
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
}

.hero::after {
    content: "";
    position: absolute;
    width: 240px;
    height: 240px;
    background: rgba(255,255,255,0.12);
    border-radius: 50%;
    right: -70px;
    top: -70px;
}

.hero h2 {
    font-size: 1.8rem;
    margin-bottom: 10px;
    position: relative;
    z-index: 1;
}

.hero p {
    opacity: 0.9;
    margin-bottom: 22px;
    position: relative;
    z-index: 1;
}

.search-box {
    background: white;
    border-radius: 18px;
    padding: 10px;
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 10px;
    max-width: 850px;
    position: relative;
    z-index: 1;
}

.search-field {
    display: flex;
    align-items: center;
    gap: 10px;
    background: var(--gray-100);
    padding: 12px 14px;
    border-radius: 12px;
    color: var(--gray-500);
}

.search-field input {
    border: none;
    background: transparent;
    outline: none;
    width: 100%;
    font-family: 'Sora', sans-serif;
}

.search-btn {
    background: var(--accent);
    color: white;
    border: none;
    padding: 0 22px;
    border-radius: 12px;
    font-weight: 800;
    cursor: pointer;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}

.stat-card {
    background: white;
    border: 1px solid var(--gray-200);
    border-radius: 20px;
    padding: 22px;
}

.stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 14px;
    font-size: 1.2rem;
}

.stat-icon.blue {
    background: var(--primary-soft);
    color: var(--primary);
}

.stat-icon.green {
    background: #dcfce7;
    color: var(--success);
}

.stat-icon.orange {
    background: #ffedd5;
    color: var(--accent);
}

.stat-label {
    color: var(--gray-500);
    font-size: 0.85rem;
    margin-bottom: 8px;
}

.stat-number {
    font-size: 2rem;
    font-weight: 800;
}

.grid-2 {
    display: grid;
    grid-template-columns: 1.3fr 1fr;
    gap: 22px;
    margin-bottom: 28px;
}

.section-card {
    background: white;
    border: 1px solid var(--gray-200);
    border-radius: 22px;
    padding: 24px;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.link-more {
    color: var(--primary);
    font-size: 0.85rem;
    font-weight: 800;
    text-decoration: none;
}

.appointment-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 0;
    border-bottom: 1px solid var(--gray-100);
}

.date-box {
    width: 58px;
    height: 58px;
    border-radius: 16px;
    background: var(--primary-soft);
    color: var(--primary);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    font-weight: 800;
}

.date-box span {
    font-size: 0.7rem;
}

.appointment-info {
    flex: 1;
}

.appointment-info strong {
    display: block;
}

.appointment-info small {
    color: var(--gray-500);
}

.status {
    padding: 6px 10px;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 800;
    background: #dcfce7;
    color: #166534;
}

.doctor-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px;
    border-radius: 16px;
    background: var(--gray-50);
    margin-bottom: 12px;
}

.doctor-avatar {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--primary-light), var(--accent));
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
}

.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 18px;
}

.action-card {
    background: white;
    border: 1px solid var(--gray-200);
    border-radius: 20px;
    padding: 22px;
    text-decoration: none;
    color: var(--gray-900);
    transition: 0.2s ease;
}

.action-card:hover {
    transform: translateY(-3px);
    border-color: var(--primary);
}

.action-card i {
    font-size: 1.6rem;
    color: var(--primary);
    margin-bottom: 14px;
}

.action-card strong {
    display: block;
    margin-bottom: 6px;
}

.action-card span {
    font-size: 0.82rem;
    color: var(--gray-500);
}

@media (max-width: 980px) {
    .search-box {
        grid-template-columns: 1fr;
    }

    .search-btn {
        padding: 14px;
    }

    .grid-2 {
        grid-template-columns: 1fr;
    }
}
</style>

<section class="hero">
    <h2>Trouvez un médecin et prenez rendez-vous rapidement</h2>
    <p>Recherchez une spécialité, consultez les disponibilités et réservez votre prochain rendez-vous.</p>

    <form class="search-box" method="GET" action="patient_index.php">
        <input type="hidden" name="page" value="book_appointment">

        <div class="search-field">
            <i class="fas fa-search"></i>
            <input type="text" name="specialty" placeholder="Médecin, spécialité, symptôme...">
        </div>

        <div class="search-field">
            <i class="fas fa-calendar"></i>
            <input type="date" name="date">
        </div>

        <button class="search-btn" type="submit">
            Rechercher
        </button>
    </form>
</section>

<section class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue">
            <i class="fas fa-calendar-check"></i>
        </div>
        <div class="stat-label">Mes rendez-vous</div>
        <div class="stat-number"><?= $totalAppointments ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-icon green">
            <i class="fas fa-file-medical"></i>
        </div>
        <div class="stat-label">Dossiers médicaux</div>
        <div class="stat-number"><?= $totalRecords ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-icon orange">
            <i class="fas fa-robot"></i>
        </div>
        <div class="stat-label">Assistant IA</div>
        <div class="stat-number">IA</div>
    </div>
</section>

<section class="grid-2">
    <div class="section-card">
        <div class="section-header">
            <h3>Prochains rendez-vous</h3>
            <a href="patient_index.php?page=my_appointments" class="link-more">Voir tout</a>
        </div>

        <?php if (count($upcomingAppointments) > 0): ?>
            <?php foreach ($upcomingAppointments as $a): ?>
                <div class="appointment-item">
                    <div class="date-box">
                        <?= date("d", strtotime($a["appointment_date"])) ?>
                        <span><?= date("M", strtotime($a["appointment_date"])) ?></span>
                    </div>

                    <div class="appointment-info">
                        <strong>Dr. <?= htmlspecialchars($a["doctor_name"]) ?></strong>
                        <small>
                            <?= htmlspecialchars($a["specialty"]) ?> —
                            <?= date("H:i", strtotime($a["appointment_date"])) ?>
                        </small>
                    </div>

                    <span class="status"><?= htmlspecialchars($a["status"]) ?></span>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color: var(--gray-500);">Aucun rendez-vous à venir.</p>
        <?php endif; ?>
    </div>

    <div class="section-card">
        <div class="section-header">
            <h3>Médecins disponibles</h3>
            <a href="patient_index.php?page=book_appointment" class="link-more">Voir plus</a>
        </div>

        <?php foreach ($doctors as $doctor): ?>
            <div class="doctor-card">
                <div class="doctor-avatar">
                    <i class="fas fa-user-md"></i>
                </div>

                <div>
                    <strong><?= htmlspecialchars($doctor["full_name"]) ?></strong><br>
                    <small><?= htmlspecialchars($doctor["specialty"]) ?></small>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="quick-actions">
    <a href="patient_index.php?page=book_appointment" class="action-card">
        <i class="fas fa-calendar-plus"></i>
        <strong>Prendre rendez-vous</strong>
        <span>Choisir un médecin et un créneau disponible.</span>
    </a>

    <a href="patient_index.php?page=my_appointments" class="action-card">
        <i class="fas fa-calendar-days"></i>
        <strong>Mes rendez-vous</strong>
        <span>Consulter vos rendez-vous passés et à venir.</span>
    </a>

    <a href="patient_index.php?page=my_medical_records" class="action-card">
        <i class="fas fa-folder-open"></i>
        <strong>Mes dossiers médicaux</strong>
        <span>Consulter vos informations médicales.</span>
    </a>

    <a href="patient_index.php?page=assistant" class="action-card">
        <i class="fas fa-robot"></i>
        <strong>Assistant IA</strong>
        <span>Recevoir une orientation selon vos symptômes.</span>
    </a>
</section>