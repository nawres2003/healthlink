<?php
session_start();

require_once "../src/config/config.php";
require_once "../src/classes/Database.php";

if (!isset($_SESSION["patient"])) {
    header("Location: patient_login.php");
    exit;
}

$db = Database::getInstance()->connect();
$patient = $_SESSION["patient"];

$page = $_GET["page"] ?? "dashboard";

$validPages = [
    "dashboard",
    "book_appointment",
    "my_appointments",
    "my_medical_records",
    "upload_file",
    "assistant"
];

if (!in_array($page, $validPages)) {
    $page = "dashboard";
}

function active($current, $page) {
    return $current === $page ? "active" : "";
}

function pageTitle($page) {
    $titles = [
        "dashboard" => "Tableau de bord",
        "book_appointment" => "Prendre rendez-vous",
        "my_appointments" => "Mes rendez-vous",
        "my_medical_records" => "Mes dossiers médicaux",
        "upload_file" => "Ajouter un document",
        "assistant" => "Assistant IA"
    ];

    return $titles[$page] ?? "Espace Patient";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>HealthLink - <?= pageTitle($page) ?></title>

    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #2563eb;
            --primary-light: #3b82f6;
            --primary-soft: #eff6ff;
            --accent: #f97316;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-900: #111827;
            --white: #ffffff;
        }

        body {
            font-family: 'Sora', sans-serif;
            background: linear-gradient(180deg, #eff6ff 0%, #f9fafb 45%);
            color: var(--gray-900);
            min-height: 100vh;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: var(--white);
            border-right: 1px solid var(--gray-200);
            padding: 24px 18px;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            overflow-y: auto;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 32px;
        }

        .brand-icon {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }

        .brand-text h2 {
            font-size: 1.25rem;
            color: var(--gray-900);
        }

        .brand-text span {
            font-size: 0.72rem;
            color: var(--gray-500);
        }

        .profile-card {
            background: var(--primary-soft);
            border-radius: 18px;
            padding: 16px;
            margin-bottom: 26px;
        }

        .profile-avatar {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .profile-name {
            font-weight: 800;
            font-size: 0.95rem;
        }

        .profile-email {
            font-size: 0.78rem;
            color: var(--gray-500);
            margin-top: 4px;
            word-break: break-word;
        }

        .nav-title {
            font-size: 0.7rem;
            text-transform: uppercase;
            color: var(--gray-500);
            font-weight: 800;
            letter-spacing: 0.8px;
            margin: 18px 8px 8px;
        }

        .nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 12px;
            color: var(--gray-600);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 4px;
            transition: 0.2s ease;
        }

        .nav a:hover,
        .nav a.active {
            background: var(--primary-soft);
            color: var(--primary);
            font-weight: 800;
        }

        .nav a.logout {
            color: var(--danger);
        }

        .nav a.logout:hover {
            background: #fee2e2;
        }

        .main {
            margin-left: 280px;
            width: calc(100% - 280px);
            padding: 28px 34px;
        }

        .topbar {
            background: white;
            border: 1px solid var(--gray-200);
            border-radius: 20px;
            padding: 20px 24px;
            margin-bottom: 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .topbar h1 {
            font-size: 1.45rem;
            margin-bottom: 4px;
        }

        .topbar p {
            color: var(--gray-500);
            font-size: 0.9rem;
        }

        .badge-patient {
            background: var(--primary-soft);
            color: var(--primary);
            padding: 10px 16px;
            border-radius: 999px;
            font-weight: 800;
            font-size: 0.85rem;
        }

        .card {
            background: white;
            border: 1px solid var(--gray-200);
            border-radius: 22px;
            padding: 24px;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--primary);
            color: white;
            padding: 12px 18px;
            border-radius: 12px;
            text-decoration: none;
            border: none;
            font-weight: 800;
            cursor: pointer;
            font-family: 'Sora', sans-serif;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        @media (max-width: 900px) {
            .sidebar {
                display: none;
            }

            .main {
                margin-left: 0;
                width: 100%;
                padding: 18px;
            }

            .topbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">
        <div class="brand">
            <div class="brand-icon">
                <i class="fas fa-heart-pulse"></i>
            </div>
            <div class="brand-text">
                <h2>HealthLink</h2>
                <span>Espace patient</span>
            </div>
        </div>

        <div class="profile-card">
            <div class="profile-avatar">
                <?= strtoupper(substr($patient["name"], 0, 1)) ?>
            </div>
            <div class="profile-name">
                <?= htmlspecialchars($patient["name"]) ?>
            </div>
            <div class="profile-email">
                <?= htmlspecialchars($patient["email"]) ?>
            </div>
        </div>

        <div class="nav">
            <div class="nav-title">Navigation</div>

            <a href="patient_index.php?page=dashboard" class="<?= active($page, "dashboard") ?>">
                <i class="fas fa-home"></i> Tableau de bord
            </a>

            <a href="patient_index.php?page=book_appointment" class="<?= active($page, "book_appointment") ?>">
                <i class="fas fa-calendar-plus"></i> Prendre rendez-vous
            </a>

            <a href="patient_index.php?page=my_appointments" class="<?= active($page, "my_appointments") ?>">
                <i class="fas fa-calendar-check"></i> Mes rendez-vous
            </a>

            <a href="patient_index.php?page=my_medical_records" class="<?= active($page, "my_medical_records") ?>">
                <i class="fas fa-file-medical"></i> Mes dossiers
            </a>

            <a href="patient_index.php?page=upload_file" class="<?= active($page, "upload_file") ?>">
                <i class="fas fa-upload"></i> Ajouter document
            </a>

            <a href="patient_index.php?page=assistant" class="<?= active($page, "assistant") ?>">
                <i class="fas fa-robot"></i> Assistant IA
            </a>

            <div class="nav-title">Compte</div>

            <a href="patient_logout.php" class="logout">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </div>
    </aside>

    <main class="main">
        <div class="topbar">
            <div>
                <h1><?= pageTitle($page) ?></h1>
                <p>Bonjour <?= htmlspecialchars(explode(" ", $patient["name"])[0]) ?>, bienvenue dans votre espace santé.</p>
            </div>

            <div class="badge-patient">
                <i class="fas fa-user"></i> Patient connecté
            </div>
        </div>

        <?php
       $view = "../src/views/patient_portal/" . $page . ".php";

        if (file_exists($view)) {
            include $view;
        } else {
            echo "<div class='card'>Page introuvable.</div>";
        }
        ?>
    </main>

</div>

</body>
</html>