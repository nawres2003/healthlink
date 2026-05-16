<?php
session_start();
require_once "../src/helpers/SecurityHelper.php";
SecurityHelper::requireAuth();

$user = $_SESSION["user"];
$page = $_GET["page"] ?? "dashboard";

// Valid pages whitelist
$validPages = ["dashboard", "patients", "doctors", "appointments", "slots", "medical_records", "assistant"];
if (!in_array($page, $validPages)) {
    $page = "dashboard";
}

$menuItems = [
    ["label" => "Menu", "type" => "section"],
    ["label" => "Accueil", "icon" => "fa-home", "page" => "dashboard"],
    ["label" => "Patients", "icon" => "fa-users", "page" => "patients"],
    ["label" => "Médecins", "icon" => "fa-stethoscope", "page" => "doctors"],
    ["label" => "Gestion", "type" => "section"],
    ["label" => "Rendez-vous", "icon" => "fa-calendar", "page" => "appointments"],
    ["label" => "Créneaux", "icon" => "fa-clock", "page" => "slots"],
    ["label" => "Outils", "type" => "section"],
    ["label" => "Dossiers", "icon" => "fa-file-medical", "page" => "medical_records"],
    ["label" => "Assistant IA", "icon" => "fa-robot", "page" => "assistant"],
];

function getPageTitle($page) {
    $titles = [
        "dashboard" => "Tableau de Bord",
        "patients" => "Patients",
        "doctors" => "Médecins",
        "appointments" => "Rendez-vous",
        "slots" => "Créneaux",
        "medical_records" => "Dossiers Médicaux",
        "assistant" => "Assistant Médical"
    ];
    return $titles[$page] ?? "Page";
}

// Format date with fallback
if (class_exists('IntlDateFormatter')) {
    $dateFr = new IntlDateFormatter("fr_FR", IntlDateFormatter::FULL, IntlDateFormatter::NONE);
    $todayDate = $dateFr->format(time());
} else {
    setlocale(LC_TIME, 'fr_FR.UTF-8', 'fr_FR', 'fr');
    $todayDate = strftime('%A %d %B %Y', time());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthLink — <?= getPageTitle($page) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #2563eb;
            --primary-light: #3b82f6;
            --accent-peach: #f97316;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-600: #4b5563;
            --gray-900: #111827;
            --white: #ffffff;
            --shadow-sm: 0 1px 2px rgba(0,0,0,0.04);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.06);
        }
        html, body { height: 100%; font-family: 'Sora', -apple-system, sans-serif; background: var(--gray-50); color: var(--gray-900); }
        .app-wrapper { display: flex; height: 100vh; }

        /* SIDEBAR */
        .sidebar {
            width: 280px;
            background: var(--white);
            border-right: 1px solid var(--gray-200);
            display: flex;
            flex-direction: column;
            box-shadow: var(--shadow-sm);
            z-index: 100;
        }
        .logo-section {
            padding: 24px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 1px solid var(--gray-100);
        }
        .logo-icon {
            width: 42px; height: 42px; border-radius: 10px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            display: flex; align-items: center; justify-content: center;
            color: var(--white); font-size: 1.2rem;
            box-shadow: 0 4px 12px rgba(37,99,235,0.2);
        }
        .logo-text { font-size: 1.25rem; font-weight: 700; color: var(--gray-900); letter-spacing: -0.5px; }
        .logo-version { font-size: 0.7rem; color: var(--gray-600); font-weight: 500; margin-top: 2px; }

        .nav-items { flex: 1; overflow-y: auto; padding: 12px 10px; }
        .nav-label {
            font-size: 0.65rem; text-transform: uppercase; letter-spacing: 1px;
            color: var(--gray-600); font-weight: 700; padding: 16px 10px 8px;
            display: block;
        }
        .nav-link {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 12px; margin: 2px 0;
            border-radius: 10px;
            color: var(--gray-600);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s ease;
            position: relative;
        }
        .nav-link:hover { background: var(--gray-50); color: var(--primary); }
        .nav-link.active { background: var(--gray-100); color: var(--primary); font-weight: 600; }
        .nav-link.active::before {
            content: ''; position: absolute; left: 0; top: 50%; transform: translateY(-50%);
            width: 3px; height: 20px; background: var(--primary); border-radius: 0 3px 3px 0;
        }
        .nav-link i { width: 20px; text-align: center; font-size: 0.95rem; }

        .user-section {
            padding: 16px;
            border-top: 1px solid var(--gray-100);
            margin-top: auto;
        }
        .user-card {
            display: flex; align-items: center; gap: 12px;
            padding: 12px; border-radius: 12px;
            background: var(--gray-50);
            margin-bottom: 10px;
        }
        .user-avatar {
            width: 38px; height: 38px; border-radius: 10px;
            background: linear-gradient(135deg, var(--primary-light), var(--accent-peach));
            display: flex; align-items: center; justify-content: center;
            color: var(--white); font-weight: 700; font-size: 0.85rem;
        }
        .user-info { flex: 1; min-width: 0; }
        .user-name { font-size: 0.85rem; font-weight: 600; color: var(--gray-900); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .user-role { font-size: 0.7rem; color: var(--gray-600); text-transform: uppercase; letter-spacing: 0.5px; }
        .nav-logout-link {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 8px;
            color: var(--danger); text-decoration: none;
            font-size: 0.85rem; font-weight: 600;
            transition: all 0.2s ease;
        }
        .nav-logout-link:hover { background: rgba(239,68,68,0.06); }

        /* MAIN */
        .main-content { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        .topbar {
            background: var(--white); border-bottom: 1px solid var(--gray-200);
            padding: 16px 32px; display: flex; justify-content: space-between; align-items: center;
            box-shadow: var(--shadow-sm);
        }
        .topbar-left h2 { font-size: 1.15rem; font-weight: 700; color: var(--gray-900); margin-bottom: 2px; }
        .topbar-left p { font-size: 0.8rem; color: var(--gray-600); }
        .topbar-actions { display: flex; align-items: center; gap: 12px; }
        .topbar-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 14px; border-radius: 20px;
            background: var(--gray-100); color: var(--gray-600);
            font-size: 0.8rem; font-weight: 600;
        }
        .topbar-badge.role-admin { background: rgba(37,99,235,0.08); color: var(--primary); }
        .topbar-badge.role-doctor { background: rgba(16,185,129,0.08); color: var(--success); }
        .topbar-badge.role-secretary { background: rgba(245,158,11,0.08); color: var(--warning); }

        .content-area { flex: 1; overflow-y: auto; padding: 32px; }

        /* Mobile toggle */
        .mobile-toggle { display: none; background: none; border: none; font-size: 1.3rem; color: var(--gray-900); cursor: pointer; padding: 8px; }

        /* Scrollbar */
        .sidebar::-webkit-scrollbar, .content-area::-webkit-scrollbar { width: 5px; }
        .sidebar::-webkit-scrollbar-thumb, .content-area::-webkit-scrollbar-thumb { background: var(--gray-300); border-radius: 3px; }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar { width: 260px; }
            .content-area { padding: 24px; }
        }
        @media (max-width: 768px) {
            .app-wrapper { flex-direction: column; }
            .sidebar {
                width: 100%; height: auto; max-height: 60px; overflow: hidden;
                padding-top: 0; transition: max-height 0.3s ease;
            }
            .sidebar.open { max-height: 100vh; overflow-y: auto; }
            .logo-section { padding: 12px 16px; border-bottom: none; justify-content: space-between; }
            .nav-items { display: none; }
            .sidebar.open .nav-items { display: block; padding: 0 10px 10px; }
            .user-section { display: none; }
            .sidebar.open .user-section { display: block; }
            .mobile-toggle { display: block; }
            .topbar { padding: 12px 16px; flex-direction: column; gap: 8px; align-items: flex-start; }
            .content-area { padding: 16px; }
        }
    </style>
</head>
<body>
    <div class="app-wrapper">
        <aside class="sidebar" id="sidebar">
            <div class="logo-section">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <div class="logo-icon"><i class="fas fa-hospital-user"></i></div>
                    <div>
                        <div class="logo-text">HealthLink</div>
                        <div class="logo-version">v2.0 PRO</div>
                    </div>
                </div>
                <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="fas fa-bars"></i></button>
            </div>

            <div class="nav-items">
                <?php foreach ($menuItems as $item): ?>
                    <?php if (($item["type"] ?? "link") === "section"): ?>
                        <label class="nav-label"><?= $item["label"] ?></label>
                    <?php else: ?>
                        <a class="nav-link <?= $page == $item['page'] ? 'active' : '' ?>" href="?page=<?= $item['page'] ?>">
                            <i class="fas <?= $item['icon'] ?>"></i>
                            <span><?= $item['label'] ?></span>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <div class="user-section">
                <div class="user-card">
                    <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                    <div class="user-info">
                        <div class="user-name"><?= htmlspecialchars(explode(' ', $user['name'])[0]) ?></div>
                        <div class="user-role"><?= $user['role'] ?></div>
                    </div>
                </div>
                <a class="nav-logout-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <h2><?= getPageTitle($page) ?></h2>
                    <p><?= $todayDate ?></p>
                </div>
                <div class="topbar-actions">
                    <span class="topbar-badge role-<?= $user['role'] ?>">
                        <i class="fas fa-<?= $user['role'] === 'admin' ? 'shield-alt' : ($user['role'] === 'doctor' ? 'stethoscope' : 'clipboard-list') ?>"></i>
                        <?= ucfirst($user['role']) ?>
                    </span>
                </div>
            </header>

            <div class="content-area">
                <?php
                $viewFile = "../src/views/{$page}_view.php";
                if (file_exists($viewFile)) {
                    include $viewFile;
                } else {
                    echo '<div style="background: white; padding: 40px; border-radius: 16px; text-align: center; border: 1px solid var(--gray-200);">
                        <i class="fas fa-exclamation-circle" style="font-size: 2rem; color: var(--danger); margin-bottom: 12px; display: block;"></i>
                        <h3 style="font-weight: 600; margin-bottom: 8px;">Page non trouvée</h3>
                        <p style="color: var(--gray-600);">La page demandée n\'existe pas ou a été déplacée.</p>
                    </div>';
                }
                ?>
            </div>
        </main>
    </div>
</body>
</html>
