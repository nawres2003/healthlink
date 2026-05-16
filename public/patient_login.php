<?php
session_start();

require_once "../src/config/config.php";
require_once "../src/classes/Database.php";

$db = Database::getInstance()->connect();

$error = "";
$success = "";

if (isset($_SESSION["patient"])) {
    header("Location: patient_index.php");
    exit;
}

if (isset($_GET["registered"])) {
    $success = "Compte créé avec succès. Vous pouvez vous connecter.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["login_submit"])) {
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $db->prepare("
        SELECT * FROM patients 
        WHERE email = ? 
        AND is_active = 1 
        LIMIT 1
    ");
    $stmt->execute([$email]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($patient && password_verify($password, $patient["password"])) {
        $_SESSION["patient"] = [
            "id" => $patient["id"],
            "name" => $patient["full_name"],
            "email" => $patient["email"]
        ];

        header("Location: patient_index.php");
        exit;
    } else {
        $error = "Email ou mot de passe incorrect";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>HealthLink - Connexion Patient</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --primary: #2563eb;
            --primary-light: #3b82f6;
            --primary-dark: #1d4ed8;
            --accent: #f97316;
            --success: #10b981;
            --danger: #ef4444;
            --text-primary: #111827;
            --text-secondary: #6b7280;
            --border: #e5e7eb;
            --bg-primary: #ffffff;
            --bg-secondary: #f9fafb;
            --soft-blue: #eff6ff;
        }

        body {
            min-height: 100vh;
            font-family: 'Sora', sans-serif;
            background:
                radial-gradient(circle at 20% 20%, rgba(59,130,246,0.22), transparent 30%),
                radial-gradient(circle at 80% 80%, rgba(249,115,22,0.16), transparent 28%),
                linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .auth-wrapper {
            width: 100%;
            max-width: 480px;
            animation: slideInUp 0.7s ease;
        }

        .auth-card {
            background: white;
            border-radius: 26px;
            overflow: hidden;
            box-shadow: 0 28px 60px rgba(15, 23, 42, 0.28);
        }

        .auth-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            padding: 42px 34px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .auth-header::before {
            content: "";
            position: absolute;
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: rgba(255,255,255,0.12);
            top: -70px;
            right: -60px;
        }

        .auth-header::after {
            content: "";
            position: absolute;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: rgba(255,255,255,0.1);
            bottom: -70px;
            left: -50px;
        }

        .logo-section {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            margin-bottom: 14px;
        }

        .logo-icon {
            width: 58px;
            height: 58px;
            border-radius: 18px;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.7rem;
            backdrop-filter: blur(10px);
        }

        .logo-text {
            font-size: 1.7rem;
            font-weight: 800;
        }

        .auth-subtitle {
            position: relative;
            z-index: 2;
            font-size: 0.92rem;
            opacity: 0.95;
            line-height: 1.6;
        }

        .auth-form {
            padding: 38px 34px 30px;
        }

        .alert {
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 22px;
            display: flex;
            gap: 10px;
            align-items: center;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid var(--danger);
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            border-left: 4px solid var(--success);
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-label {
            display: block;
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 9px;
        }

        .form-input-wrapper {
            position: relative;
        }

        .form-input-wrapper i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
        }

        .form-input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border: 2px solid var(--border);
            border-radius: 13px;
            background: var(--bg-secondary);
            font-family: 'Sora', sans-serif;
            font-size: 0.95rem;
            transition: 0.25s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(37,99,235,0.12);
        }

        .form-submit {
            width: 100%;
            padding: 15px 22px;
            border: none;
            border-radius: 13px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            font-family: 'Sora', sans-serif;
            font-weight: 800;
            font-size: 0.98rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 12px 24px rgba(37,99,235,0.25);
            transition: 0.25s ease;
        }

        .form-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 30px rgba(37,99,235,0.35);
        }

        .form-divider {
            display: flex;
            align-items: center;
            gap: 14px;
            margin: 26px 0;
            color: var(--text-secondary);
            font-size: 0.82rem;
        }

        .form-divider::before,
        .form-divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        .auth-footer {
            text-align: center;
            color: var(--text-secondary);
            font-size: 0.88rem;
        }

        .auth-footer a {
            color: var(--primary);
            font-weight: 800;
            text-decoration: none;
        }

        .demo-box {
            background: var(--soft-blue);
            border: 1px solid #bfdbfe;
            border-radius: 14px;
            padding: 14px;
            font-size: 0.84rem;
            color: var(--text-secondary);
            margin-bottom: 24px;
            line-height: 1.6;
        }

        .demo-box strong {
            color: var(--text-primary);
        }

        @keyframes slideInUp {
            from { opacity: 0; transform: translateY(35px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 520px) {
            .auth-form { padding: 30px 24px; }
            .auth-header { padding: 36px 24px; }
        }
    </style>
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <div class="logo-section">
                <div class="logo-icon">
                    <i class="fas fa-heart-pulse"></i>
                </div>
                <div class="logo-text">HealthLink</div>
            </div>
            <p class="auth-subtitle">
                Connexion sécurisée à votre espace patient
            </p>
        </div>

        <div class="auth-form">
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Adresse email</label>
                    <div class="form-input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" class="form-input" placeholder="marie.claire@email.fr" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Mot de passe</label>
                    <div class="form-input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-input" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" name="login_submit" class="form-submit">
                    Se connecter
                    <i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <div class="form-divider">compte de démonstration</div>

            <div class="demo-box">
                <strong>Patient :</strong> marie.claire@email.fr / patient123
            </div>

            <div class="auth-footer">
                Nouveau patient ?
                <a href="patient_register.php">Créer un compte</a>
                <br><br>
                <a href="login.php">Accès personnel médical</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>