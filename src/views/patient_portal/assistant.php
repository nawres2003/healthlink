<?php
$message = "";
$analysis = [];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["analyze"])) {
    $symptoms = trim($_POST["symptoms"]);

    if (empty($symptoms)) {
        $message = "Veuillez décrire vos symptômes.";
    } else {
        $words = explode(" ", strtolower($symptoms));

        $stmt = $db->query("SELECT * FROM symptom_knowledge");
        $knowledge = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($knowledge as $item) {
            $keywords = explode(",", strtolower($item["symptom_keywords"]));

            foreach ($keywords as $keyword) {
                $keyword = trim($keyword);

                if ($keyword !== "" && strpos(strtolower($symptoms), $keyword) !== false) {
                    $analysis[] = $item;
                    break;
                }
            }
        }
    }
}
?>

<style>
.assistant-card,
.result-card,
.warning-card {
    background: white;
    border: 1px solid var(--gray-200);
    border-radius: 22px;
    padding: 24px;
    margin-bottom: 24px;
}

.assistant-hero {
    background: linear-gradient(135deg, var(--primary), #7c3aed);
    color: white;
    border-radius: 26px;
    padding: 34px;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
}

.assistant-hero::after {
    content: "";
    position: absolute;
    width: 220px;
    height: 220px;
    background: rgba(255,255,255,0.12);
    border-radius: 50%;
    right: -60px;
    top: -70px;
}

.assistant-hero h2 {
    font-size: 1.7rem;
    margin-bottom: 10px;
    position: relative;
    z-index: 1;
}

.assistant-hero p {
    opacity: 0.9;
    position: relative;
    z-index: 1;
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

.form-label {
    display: block;
    font-size: 0.88rem;
    font-weight: 800;
    margin-bottom: 8px;
}

.form-textarea {
    width: 100%;
    min-height: 130px;
    padding: 14px;
    border-radius: 14px;
    border: 1px solid var(--gray-200);
    background: var(--gray-50);
    resize: vertical;
    font-family: 'Sora', sans-serif;
    font-size: 0.95rem;
}

.form-textarea:focus {
    outline: none;
    border-color: var(--primary);
    background: white;
    box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border-left: 4px solid var(--danger);
    padding: 14px 16px;
    border-radius: 12px;
    margin-bottom: 20px;
    font-weight: 700;
}

.warning-card {
    background: #fff7ed;
    border-left: 4px solid var(--accent);
    color: #9a3412;
    line-height: 1.6;
}

.result-list {
    display: grid;
    gap: 16px;
}

.result-card {
    background: var(--gray-50);
}

.result-header {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 16px;
}

.result-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
}

.result-icon.low {
    background: #dcfce7;
    color: #166534;
}

.result-icon.moderate {
    background: var(--primary-soft);
    color: var(--primary);
}

.result-icon.high {
    background: #fef3c7;
    color: #92400e;
}

.result-icon.emergency {
    background: #fee2e2;
    color: #991b1b;
}

.result-title {
    font-weight: 800;
    font-size: 1rem;
}

.badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 800;
    margin-top: 6px;
}

.badge-low {
    background: #dcfce7;
    color: #166534;
}

.badge-moderate {
    background: var(--primary-soft);
    color: var(--primary);
}

.badge-high {
    background: #fef3c7;
    color: #92400e;
}

.badge-emergency {
    background: #fee2e2;
    color: #991b1b;
}

.result-section {
    margin-top: 14px;
}

.result-section strong {
    display: block;
    color: var(--gray-500);
    font-size: 0.8rem;
    text-transform: uppercase;
    margin-bottom: 6px;
}

.result-section p {
    color: var(--gray-900);
    line-height: 1.6;
    font-size: 0.92rem;
}

.empty-state {
    text-align: center;
    padding: 42px;
    color: var(--gray-500);
}

.empty-state i {
    font-size: 2.4rem;
    color: var(--primary);
    margin-bottom: 14px;
}
</style>

<div class="assistant-hero">
    <h2>Assistant médical intelligent</h2>
    <p>
        Décrivez vos symptômes et recevez une orientation simple basée sur la base de connaissances HealthLink.
    </p>
</div>

<div class="warning-card">
    <strong>Important :</strong>
    cet assistant ne remplace pas un médecin. En cas de douleur thoracique, difficulté respiratoire,
    perte de connaissance ou symptôme grave, contactez immédiatement les urgences.
</div>

<?php if ($message): ?>
    <div class="alert-error">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div class="assistant-card">
    <div class="page-title">Décrire vos symptômes</div>
    <div class="page-subtitle">
        Exemple : fièvre, toux, douleur ventre, fatigue, éruption cutanée...
    </div>

    <form method="POST">
        <label class="form-label">Symptômes</label>
        <textarea 
            name="symptoms" 
            class="form-textarea" 
            placeholder="Décrivez vos symptômes ici..."
            required
        ><?= htmlspecialchars($_POST["symptoms"] ?? "") ?></textarea>

        <br><br>

        <button type="submit" name="analyze" class="btn-primary">
            <i class="fas fa-robot"></i>
            Analyser mes symptômes
        </button>
    </form>
</div>

<?php if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["analyze"])): ?>
    <div class="assistant-card">
        <div class="page-title">Résultat de l’analyse</div>
        <div class="page-subtitle">
            Voici les orientations trouvées selon les symptômes indiqués.
        </div>

        <?php if (count($analysis) > 0): ?>
            <div class="result-list">
                <?php foreach ($analysis as $item): ?>
                    <?php $level = $item["urgency_level"]; ?>

                    <div class="result-card">
                        <div class="result-header">
                            <div class="result-icon <?= htmlspecialchars($level) ?>">
                                <?php if ($level === "emergency"): ?>
                                    <i class="fas fa-triangle-exclamation"></i>
                                <?php elseif ($level === "high"): ?>
                                    <i class="fas fa-circle-exclamation"></i>
                                <?php elseif ($level === "moderate"): ?>
                                    <i class="fas fa-stethoscope"></i>
                                <?php else: ?>
                                    <i class="fas fa-heart-pulse"></i>
                                <?php endif; ?>
                            </div>

                            <div>
                                <div class="result-title">
                                    Orientation médicale
                                </div>
                                <span class="badge badge-<?= htmlspecialchars($level) ?>">
                                    Urgence : <?= htmlspecialchars($level) ?>
                                </span>
                            </div>
                        </div>

                        <div class="result-section">
                            <strong>Conditions possibles</strong>
                            <p><?= nl2br(htmlspecialchars($item["possible_conditions"])) ?></p>
                        </div>

                        <div class="result-section">
                            <strong>Recommandations</strong>
                            <p><?= nl2br(htmlspecialchars($item["recommendations"])) ?></p>
                        </div>

                        <div class="result-section">
                            <strong>Spécialité conseillée</strong>
                            <p><?= htmlspecialchars($item["specialty_advice"]) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-magnifying-glass"></i>
                <h3>Aucune correspondance trouvée</h3>
                <p>
                    Essayez avec d’autres mots-clés ou prenez rendez-vous avec un médecin généraliste.
                </p>
                <br>
                <a href="patient_index.php?page=book_appointment&specialty=Généraliste" class="btn-primary">
                    <i class="fas fa-calendar-plus"></i>
                    Prendre rendez-vous
                </a>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>