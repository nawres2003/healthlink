<?php
session_start();

require_once "../src/config/config.php";
require_once "../src/classes/Database.php";

$db = Database::getInstance()->connect();

$error = "";

if (isset($_SESSION["patient"])) {
    header("Location: patient_index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["register_submit"])) {
    $fullName = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"] ?? "");
    $birthDate = $_POST["birth_date"] ?? null;
    $gender = $_POST["gender"] ?? "autre";
    $password = $_POST["password"];
    $confirmPassword = $_POST["confirm_password"];

    if (empty($fullName) || empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse email invalide.";
    } elseif (strlen($password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif ($password !== $confirmPassword) {
        $error = "Les mots de passe ne correspondent pas.";
    } else {
        $stmt = $db->prepare("SELECT id FROM patients WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->rowCount() > 0) {
            $error = "Cet email est déjà utilisé.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $db->prepare("
                INSERT INTO patients 
                (full_name, email, password, phone, birth_date, gender, is_active)
                VALUES (?, ?, ?, ?, ?, ?, 1)
            ");

            $stmt->execute([
                $fullName,
                $email,
                $hashedPassword,
                $phone,
                $birthDate ?: null,
                $gender
            ]);

            header("Location: patient_login.php?registered=1");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>HealthLink - Inscription Patient</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --primary: #2563eb;
            --primary-light: #3b82f6;
            --accent: #f97316;
            --danger: #ef4444;
            --text-primary: #111827;
            --text-secondary: #6b7280;
            --border: #e5e7eb;
            --bg-secondary: #f9fafb;
        }

        body {
            min-height: 100vh;
            font-family: 'Sora', sans-serif;
            background:
                radial-gradient(circle at 15% 20%, rgba(59,130,246,0.22), transparent 32%),
                radial-gradient(circle at 85% 80%, rgba(249,115,22,0.16), transparent 30%),
                linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .auth-wrapper {
            width: 100%;
            max-width: 560px;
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
            padding: 40px 34px;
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
        }

        .auth-form {
            padding: 34px;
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
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid var(--danger);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-label {
            display: block;
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 8px;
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

        .form-input,
        .form-select {
            width: 100%;
            padding: 13px 16px 13px 48px;
            border: 2px solid var(--border);
            border-radius: 13px;
            background: var(--bg-secondary);
            font-family: 'Sora', sans-serif;
            font-size: 0.93rem;
            transition: 0.25s ease;
        }

        .form-select {
            appearance: none;
        }

        .form-input:focus,
        .form-select:focus {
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
            margin-top: 6px;
        }

        .form-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 30px rgba(37,99,235,0.35);
        }

        .auth-footer {
            text-align: center;
            margin-top: 24px;
            color: var(--text-secondary);
            font-size: 0.88rem;
        }

        .auth-footer a {
            color: var(--primary);
            font-weight: 800;
            text-decoration: none;
        }

        @keyframes slideInUp {
            from { opacity: 0; transform: translateY(35px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 620px) {
            .form-grid { grid-template-columns: 1fr; }
            .auth-form { padding: 28px 24px; }
            .auth-header { padding: 34px 24px; }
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
                Créez votre espace patient personnel
            </p>
        </div>

        <div class="auth-form">
            <?php if ($error): ?>
                <div class="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-grid">
                    <div class="form-group full">
                        <label class="form-label">Nom complet *</label>
                        <div class="form-input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" name="full_name" class="form-input" placeholder="Votre nom complet" required>
                        </div>
                    </div>

                    <div class="form-group full">
                        <label class="form-label">Adresse email *</label>
                        <div class="form-input-wrapper">
                            <i class="fas fa-envelope"></i>
                            <input type="email" name="email" class="form-input" placeholder="exemple@email.com" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Téléphone</label>
                        <div class="form-input-wrapper">
                            <i class="fas fa-phone"></i>
                            <input type="text" name="phone" class="form-input" placeholder="+216...">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Date de naissance</label>
                        <div class="form-input-wrapper">
                            <i class="fas fa-calendar"></i>
                            <input type="date" name="birth_date" class="form-input">
                        </div>
                    </div>

                    <div class="form-group full">
                        <label class="form-label">Genre</label>
                        <div class="form-input-wrapper">
                            <i class="fas fa-venus-mars"></i>
                            <select name="gender" class="form-select">
                                <option value="autre">Autre</option>
                                <option value="femme">Femme</option>
                                <option value="homme">Homme</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Mot de passe *</label>
                        <div class="form-input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="password" class="form-input" placeholder="Minimum 6 caractères" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Confirmation *</label>
                        <div class="form-input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="confirm_password" class="form-input" placeholder="Confirmer" required>
                        </div>
                    </div>
                </div>

                <button type="submit" name="register_submit" class="form-submit">
                    Créer mon compte
                    <i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <div class="auth-footer">
                Déjà un compte ?
                <a href="patient_login.php">Se connecter</a>
                <br><br>
                <a href="login.php">Accès personnel médical</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>