<?php
require_once "../src/classes/Database.php";
require_once "../src/controllers/PatientController.php";
require_once "../src/controllers/DoctorController.php";
require_once "../src/controllers/AppointmentController.php";
require_once "../src/controllers/MedicalRecordController.php";

$db = Database::getInstance()->connect();
$patientCtrl = new PatientController($db);
$doctorCtrl = new DoctorController($db);
$apptCtrl = new AppointmentController($db);
$recordCtrl = new MedicalRecordController($db);

$patients = $patientCtrl->getStats();
$doctors = $doctorCtrl->getStats();
$appointments = $apptCtrl->getStats();
$records = $recordCtrl->getStats();
$todayAppts = $apptCtrl->getToday();
$upcoming = $apptCtrl->getUpcoming(5);

// Monthly chart data
$months = [];
$counts = [];
foreach ($appointments["byMonth"] as $row) {
    $months[] = date("M Y", strtotime($row["month"] . "-01"));
    $counts[] = $row["count"];
}
$maxCount = max($counts + [1]);
?>

<div class="dashboard-header">
    <h1 class="dashboard-title">Tableau de Bord</h1>
    <p class="dashboard-subtitle">Vue d'ensemble de votre activité médicale en temps réel</p>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon patients"><i class="fas fa-users"></i></div>
        <div class="stat-label">Patients</div>
        <div class="stat-number"><?= number_format($patients["total"]) ?></div>
        <div class="stat-meta"><i class="fas fa-arrow-up" style="color: var(--success);"></i> <?= $patients["newThisMonth"] ?> ce mois</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon doctors"><i class="fas fa-stethoscope"></i></div>
        <div class="stat-label">Médecins</div>
        <div class="stat-number"><?= number_format($doctors["total"]) ?></div>
        <div class="stat-meta"><?= count($doctors["bySpecialty"]) ?> spécialités</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon appointments"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-label">Rendez-vous</div>
        <div class="stat-number"><?= number_format($appointments["total"]) ?></div>
        <div class="stat-meta"><?= $appointments["today"] ?> aujourd'hui</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon records"><i class="fas fa-file-medical"></i></div>
        <div class="stat-label">Dossiers médicaux</div>
        <div class="stat-number"><?= number_format($records["total"]) ?></div>
        <div class="stat-meta"><?= $records["files"] ?> fichiers joints</div>
    </div>
</div>

<!-- Charts & Lists Grid -->
<div class="dashboard-grid">
    <!-- Chart -->
    <div class="dashboard-card chart-card">
        <div class="card-header">
            <h3><i class="fas fa-chart-bar"></i> Rendez-vous par mois</h3>
        </div>
        <div class="chart-container">
            <?php if (!empty($counts)): ?>
                <div class="bar-chart">
                    <?php foreach ($counts as $i => $count): ?>
                        <div class="bar-wrapper">
                            <div class="bar" style="height: <?= ($count / $maxCount * 200) ?>px;" data-value="<?= $count ?>"></div>
                            <div class="bar-label"><?= $months[$i] ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-chart">Aucune donnée disponible</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Today's Appointments -->
    <div class="dashboard-card">
        <div class="card-header">
            <h3><i class="fas fa-calendar-day"></i> Aujourd'hui (<?= count($todayAppts) ?>)</h3>
        </div>
        <div class="list-container">
            <?php if (count($todayAppts) > 0): ?>
                <?php foreach ($todayAppts as $a): ?>
                    <div class="list-item">
                        <div class="list-avatar"><?= strtoupper(substr($a["patient"], 0, 1)) ?></div>
                        <div class="list-content">
                            <div class="list-title"><?= htmlspecialchars($a["patient"]) ?></div>
                            <div class="list-subtitle">
                                <i class="fas fa-user-md"></i> Dr. <?= htmlspecialchars($a["doctor"]) ?> 
                                <span class="badge badge-<?= strtolower($a["status"]) ?>"><?= ucfirst($a["status"]) ?></span>
                            </div>
                        </div>
                        <div class="list-time"><?= date("H:i", strtotime($a["appointment_date"])) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="list-empty"><i class="fas fa-mug-hot"></i> Aucun rendez-vous aujourd'hui</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Upcoming Appointments -->
    <div class="dashboard-card">
        <div class="card-header">
            <h3><i class="fas fa-clock"></i> Prochains rendez-vous</h3>
        </div>
        <div class="list-container">
            <?php if (count($upcoming) > 0): ?>
                <?php foreach ($upcoming as $a): ?>
                    <div class="list-item">
                        <div class="list-avatar"><?= strtoupper(substr($a["patient"], 0, 1)) ?></div>
                        <div class="list-content">
                            <div class="list-title"><?= htmlspecialchars($a["patient"]) ?></div>
                            <div class="list-subtitle"><?= htmlspecialchars($a["specialty"]) ?></div>
                        </div>
                        <div class="list-time"><?= date("d/m H:i", strtotime($a["appointment_date"])) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="list-empty"><i class="fas fa-check-circle"></i> Aucun rendez-vous à venir</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="dashboard-card">
        <div class="card-header">
            <h3><i class="fas fa-bolt"></i> Actions rapides</h3>
        </div>
        <div class="quick-actions">
            <a href="?page=appointments" class="quick-action">
                <div class="qa-icon qa-primary"><i class="fas fa-calendar-plus"></i></div>
                <span>Nouveau RDV</span>
            </a>
            <a href="?page=patients" class="quick-action">
                <div class="qa-icon qa-success"><i class="fas fa-user-plus"></i></div>
                <span>Nouveau patient</span>
            </a>
            <a href="?page=medical_records" class="quick-action">
                <div class="qa-icon qa-warning"><i class="fas fa-file-medical"></i></div>
                <span>Dossier médical</span>
            </a>
            <a href="?page=assistant" class="quick-action">
                <div class="qa-icon qa-info"><i class="fas fa-robot"></i></div>
                <span>Assistant IA</span>
            </a>
        </div>
    </div>
</div>

<style>
.dashboard-header { margin-bottom: 32px; }
.dashboard-title { font-size: 1.8rem; font-weight: 700; color: var(--gray-900); margin-bottom: 8px; }
.dashboard-subtitle { font-size: 0.9rem; color: var(--gray-600); }

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 32px;
}
.stat-card {
    background: var(--white);
    border-radius: 16px;
    padding: 24px;
    border: 1px solid var(--gray-200);
    transition: all 0.3s ease;
    cursor: pointer;
    position: relative;
    overflow: hidden;
}
.stat-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, var(--primary), var(--accent-peach));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.3s ease;
}
.stat-card:hover { border-color: var(--primary); box-shadow: 0 8px 24px rgba(37,99,235,0.08); transform: translateY(-2px); }
.stat-card:hover::before { transform: scaleX(1); }
.stat-icon {
    width: 48px; height: 48px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.4rem; margin-bottom: 16px;
}
.stat-icon.patients { background: rgba(37,99,235,0.1); color: var(--primary); }
.stat-icon.doctors { background: rgba(249,115,22,0.1); color: var(--accent-peach); }
.stat-icon.appointments { background: rgba(16,185,129,0.1); color: var(--success); }
.stat-icon.records { background: rgba(139,92,246,0.1); color: #8b5cf6; }
.stat-label { font-size: 0.8rem; color: var(--gray-600); text-transform: uppercase; letter-spacing: 0.8px; font-weight: 700; margin-bottom: 8px; }
.stat-number { font-size: 2rem; font-weight: 700; color: var(--gray-900); margin-bottom: 8px; }
.stat-meta { font-size: 0.85rem; color: var(--gray-600); }

.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
    gap: 20px;
}
.dashboard-card {
    background: var(--white);
    border-radius: 16px;
    border: 1px solid var(--gray-200);
    overflow: hidden;
}
.card-header {
    padding: 20px 24px;
    border-bottom: 1px solid var(--gray-200);
    display: flex; align-items: center; justify-content: space-between;
}
.card-header h3 { font-size: 1rem; font-weight: 600; color: var(--gray-900); display: flex; align-items: center; gap: 10px; }
.card-header h3 i { color: var(--primary); }

/* Chart */
.chart-container { padding: 24px; height: 260px; display: flex; align-items: flex-end; }
.bar-chart { display: flex; align-items: flex-end; gap: 16px; width: 100%; height: 100%; justify-content: center; }
.bar-wrapper { display: flex; flex-direction: column; align-items: center; gap: 8px; flex: 1; }
.bar {
    width: 100%; max-width: 60px;
    background: linear-gradient(180deg, var(--primary), var(--primary-light));
    border-radius: 8px 8px 0 0;
    transition: all 0.3s ease;
    position: relative;
    min-height: 4px;
}
.bar:hover { filter: brightness(1.1); transform: scaleX(1.05); }
.bar::after {
    content: attr(data-value);
    position: absolute;
    top: -24px; left: 50%; transform: translateX(-50%);
    font-size: 0.75rem; font-weight: 700; color: var(--gray-900);
    opacity: 0; transition: opacity 0.2s ease;
}
.bar:hover::after { opacity: 1; }
.bar-label { font-size: 0.7rem; color: var(--gray-600); text-transform: uppercase; }
.empty-chart { width: 100%; text-align: center; color: var(--gray-600); font-size: 0.9rem; }

/* List */
.list-container { padding: 8px 0; }
.list-item {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 24px;
    border-bottom: 1px solid var(--gray-100);
    transition: background 0.2s ease;
}
.list-item:hover { background: var(--gray-50); }
.list-avatar {
    width: 40px; height: 40px; border-radius: 10px;
    background: linear-gradient(135deg, var(--primary-light), var(--accent-peach));
    display: flex; align-items: center; justify-content: center;
    color: white; font-weight: 700; font-size: 0.9rem; flex-shrink: 0;
}
.list-content { flex: 1; min-width: 0; }
.list-title { font-weight: 600; font-size: 0.9rem; color: var(--gray-900); margin-bottom: 2px; }
.list-subtitle { font-size: 0.8rem; color: var(--gray-600); display: flex; align-items: center; gap: 6px; }
.list-time { font-size: 0.8rem; font-weight: 600; color: var(--primary); white-space: nowrap; }
.list-empty { padding: 40px 24px; text-align: center; color: var(--gray-600); font-size: 0.9rem; }
.list-empty i { font-size: 1.5rem; margin-bottom: 8px; display: block; color: var(--gray-300); }

.badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; }
.badge-confirmed { background: rgba(16,185,129,0.1); color: #047857; }
.badge-pending { background: rgba(245,158,11,0.1); color: #92400e; }
.badge-cancelled { background: rgba(239,68,68,0.1); color: #991b1b; }

/* Quick Actions */
.quick-actions { padding: 20px 24px; display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.quick-action {
    display: flex; align-items: center; gap: 12px;
    padding: 14px; border-radius: 12px;
    background: var(--gray-50);
    text-decoration: none; color: var(--gray-900);
    font-weight: 500; font-size: 0.9rem;
    transition: all 0.2s ease;
    border: 1px solid transparent;
}
.quick-action:hover { background: var(--white); border-color: var(--gray-200); box-shadow: 0 4px 12px rgba(0,0,0,0.05); transform: translateY(-2px); }
.qa-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
.qa-primary { background: rgba(37,99,235,0.1); color: var(--primary); }
.qa-success { background: rgba(16,185,129,0.1); color: var(--success); }
.qa-warning { background: rgba(245,158,11,0.1); color: var(--warning); }
.qa-info { background: rgba(6,182,212,0.1); color: var(--accent); }

@media (max-width: 768px) {
    .dashboard-grid { grid-template-columns: 1fr; }
    .stats-grid { grid-template-columns: 1fr 1fr; }
    .quick-actions { grid-template-columns: 1fr; }
}
@media (max-width: 480px) {
    .stats-grid { grid-template-columns: 1fr; }
}
</style>
