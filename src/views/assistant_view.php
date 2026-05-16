<?php
require_once "../src/config/config.php";
require_once "../src/helpers/SecurityHelper.php";
require_once "../src/classes/Database.php";
require_once "../src/controllers/AssistantController.php";

SecurityHelper::initSession();
$db = Database::getInstance()->connect();
$assistantController = new AssistantController($db);

$analysis = null;
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["analyze"])) {
    SecurityHelper::validateCsrf();
    $analysis = $assistantController->analyze($_POST["symptoms"]);
}

$knowledge = $assistantController->getKnowledge();
?>

<style>
:root { --primary: #2563eb; --accent-peach: #f97316; --success: #10b981; --danger: #ef4444; --warning: #f59e0b; --info: #06b6d4; --gray-50: #f9fafb; --gray-100: #f3f4f6; --gray-200: #e5e7eb; --gray-600: #4b5563; --gray-900: #111827; --white: #ffffff; }
.header { margin-bottom: 28px; }
.header-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); margin-bottom: 4px; display: flex; align-items: center; gap: 12px; }
.header-subtitle { font-size: 0.9rem; color: var(--gray-600); }
.alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-size: 0.9rem; border-left: 3px solid; animation: slideInDown 0.3s ease-out; }
.alert-danger { background: rgba(239,68,68,0.08); border-left-color: var(--danger); color: #991b1b; }
.alert-warning { background: rgba(245,158,11,0.08); border-left-color: var(--warning); color: #92400e; }
@keyframes slideInDown { from { opacity:0; transform: translateY(-10px); } to { opacity:1; transform: translateY(0); } }

.assistant-container { background: linear-gradient(135deg, var(--primary), #7c3aed); border-radius: 16px; padding: 32px; color: white; margin-bottom: 28px; }
.assistant-container h2 { font-size: 1.3rem; margin-bottom: 16px; display: flex; align-items: center; gap: 10px; }
.assistant-form { display: flex; gap: 12px; flex-wrap: wrap; }
.assistant-input { flex: 1; min-width: 280px; padding: 14px 18px; border: none; border-radius: 12px; font-size: 1rem; font-family: 'Sora', sans-serif; background: rgba(255,255,255,0.95); color: var(--gray-900); }
.assistant-input:focus { outline: none; box-shadow: 0 0 0 4px rgba(255,255,255,0.3); }
.assistant-btn { padding: 14px 28px; background: var(--accent-peach); color: white; border: none; border-radius: 12px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.2s ease; display: flex; align-items: center; gap: 8px; }
.assistant-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(249,115,22,0.4); }

.results-container { display: grid; gap: 16px; margin-bottom: 28px; }
.result-card { background: var(--white); border-radius: 16px; border: 1px solid var(--gray-200); padding: 24px; transition: all 0.3s ease; }
.result-card:hover { box-shadow: 0 8px 24px rgba(0,0,0,0.06); transform: translateY(-2px); }
.result-header { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
.result-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
.result-icon.emergency { background: rgba(239,68,68,0.1); color: var(--danger); }
.result-icon.high { background: rgba(245,158,11,0.1); color: var(--warning); }
.result-icon.moderate { background: rgba(37,99,235,0.1); color: var(--primary); }
.result-icon.low { background: rgba(16,185,129,0.1); color: var(--success); }
.result-title { font-weight: 700; color: var(--gray-900); font-size: 1.1rem; }
.result-subtitle { font-size: 0.85rem; color: var(--gray-600); }
.result-section { margin-bottom: 16px; }
.result-section-title { font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: var(--gray-600); margin-bottom: 6px; }
.result-section-text { font-size: 0.95rem; color: var(--gray-900); line-height: 1.6; }
.result-badge { display: inline-block; padding: 6px 14px; border-radius: 8px; font-size: 0.8rem; font-weight: 700; }
.badge-emergency { background: rgba(239,68,68,0.1); color: var(--danger); }
.badge-high { background: rgba(245,158,11,0.1); color: var(--warning); }
.badge-moderate { background: rgba(37,99,235,0.1); color: var(--primary); }
.badge-low { background: rgba(16,185,129,0.1); color: var(--success); }

.disclaimer { background: var(--gray-100); border-radius: 12px; padding: 16px 20px; font-size: 0.85rem; color: var(--gray-600); display: flex; align-items: flex-start; gap: 12px; margin-bottom: 28px; }
.disclaimer i { color: var(--warning); font-size: 1.2rem; margin-top: 2px; }

.knowledge-table { background: var(--white); border-radius: 16px; border: 1px solid var(--gray-200); overflow: hidden; }
.knowledge-table th, .knowledge-table td { padding: 12px 16px; font-size: 0.85rem; }
.empty-state { padding: 40px 24px; text-align: center; color: var(--gray-600); }
.empty-icon { font-size: 2rem; color: var(--gray-300); margin-bottom: 12px; }

@media (max-width: 768px) { .assistant-form { flex-direction: column; } .assistant-input { width: 100%; } }
</style>

<div class="header">
    <h1 class="header-title"><i class="fas fa-robot" style="color: var(--primary);"></i> Assistant Médical</h1>
    <p class="header-subtitle">Outil d'orientation basé sur les symptômes (à titre informatif uniquement)</p>
</div>

<?php if ($analysis && $analysis["emergency"]): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle"></i>
        <span><strong>URGENCE POTENTIELLE DÉTECTÉE</strong> — Appelez le 15 (SAMU) ou rendez-vous aux urgences immédiatement.</span>
    </div>
<?php endif; ?>

<div class="assistant-container">
    <h2><i class="fas fa-stethoscope"></i> Décrivez vos symptômes</h2>
    <form method="POST" class="assistant-form">
        <input type="hidden" name="csrf_token" value="<?= SecurityHelper::getCsrfToken() ?>">
        <input type="text" name="symptoms" class="assistant-input" placeholder="Ex: fièvre, maux de tête, toux, fatigue..." value="<?= $analysis ? SecurityHelper::sanitize($analysis['symptoms_entered']) : '' ?>" required>
        <button type="submit" name="analyze" class="assistant-btn"><i class="fas fa-search"></i> Analyser</button>
    </form>
</div>

<?php if ($analysis): ?>
    <div class="results-container">
        <?php foreach ($analysis["results"] as $result): ?>
            <?php $r = $result["rule"]; $urgency = $r["urgency_level"]; ?>
            <div class="result-card">
                <div class="result-header">
                    <div class="result-icon <?= $urgency ?>"><i class="fas fa-<?= $urgency === 'emergency' ? 'ambulance' : ($urgency === 'high' ? 'exclamation-circle' : ($urgency === 'moderate' ? 'heart-pulse' : 'info-circle')) ?>"></i></div>
                    <div>
                        <div class="result-title">Conditions possibles</div>
                        <div class="result-subtitle">Correspondance: <?= round($result["score"] * 100) ?>%</div>
                    </div>
                    <span class="result-badge badge-<?= $urgency ?>" style="margin-left: auto;"><?= ucfirst($urgency) ?></span>
                </div>
                <div class="result-section">
                    <div class="result-section-title">Pathologies probables</div>
                    <div class="result-section-text"><?= SecurityHelper::sanitize($r["possible_conditions"]) ?></div>
                </div>
                <div class="result-section">
                    <div class="result-section-title">Recommandations</div>
                    <div class="result-section-text"><?= SecurityHelper::sanitize($r["recommendations"]) ?></div>
                </div>
                <?php if ($r["specialty_advice"]): ?>
                    <div class="result-section">
                        <div class="result-section-title">Spécialité recommandée</div>
                        <div class="result-section-text"><i class="fas fa-user-md" style="color: var(--primary); margin-right: 6px;"></i><?= SecurityHelper::sanitize($r["specialty_advice"]) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="disclaimer">
    <i class="fas fa-info-circle"></i>
    <div><?= SecurityHelper::sanitize($analysis["disclaimer"] ?? "Cet outil est informatif uniquement et ne remplace pas une consultation médicale professionnelle. En cas d'urgence, contactez le 15.") ?></div>
</div>

<!-- Knowledge base preview (for transparency) -->
<div class="knowledge-table">
    <div class="table-header" style="padding: 20px 24px; border-bottom: 1px solid var(--gray-200);">
        <h2 class="table-title" style="font-size: 1.1rem; font-weight: 600; color: var(--gray-900); display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-brain" style="color: var(--primary);"></i> Base de connaissances (<?= count($knowledge) ?> règles)
        </h2>
    </div>
    <div class="table-wrapper" style="overflow-x: auto;">
        <table class="table" style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
            <thead>
                <tr style="background: var(--gray-100);">
                    <th style="padding: 12px 16px; text-align: left; font-weight: 600; color: var(--gray-600); text-transform: uppercase; font-size: 0.75rem;">Mots-clés</th>
                    <th style="padding: 12px 16px; text-align: left; font-weight: 600; color: var(--gray-600); text-transform: uppercase; font-size: 0.75rem;">Urgence</th>
                    <th style="padding: 12px 16px; text-align: left; font-weight: 600; color: var(--gray-600); text-transform: uppercase; font-size: 0.75rem;">Spécialité</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($knowledge as $k): ?>
                    <tr style="border-bottom: 1px solid var(--gray-200);">
                        <td style="padding: 12px 16px; color: var(--gray-900);"><?= SecurityHelper::sanitize($k["symptom_keywords"]) ?></td>
                        <td style="padding: 12px 16px;"><span class="result-badge badge-<?= $k['urgency_level'] ?>"><?= ucfirst($k["urgency_level"]) ?></span></td>
                        <td style="padding: 12px 16px; color: var(--gray-600);"><?= SecurityHelper::sanitize($k["specialty_advice"] ?? "—") ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
