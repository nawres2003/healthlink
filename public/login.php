<?php
session_start();
require_once "../src/helpers/SecurityHelper.php";
require_once "../src/classes/Database.php";

$db = Database::getInstance()->connect();

$error = "";
$successMessage = "";

// Handle login
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["login_submit"])) {
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$_POST["email"]]);
    $user = $stmt->fetch();

    if ($user && SecurityHelper::verifyPassword($_POST["password"], $user["password"])) {
        $_SESSION["user"] = [
            "id" => $user["id"],
            "name" => $user["name"],
            "email" => $user["email"],
            "role" => $user["role"]
        ];
        $_SESSION["last_activity"] = time();
        SecurityHelper::auditLog("LOGIN", "user", $user["id"], "Connexion réussie");
        header("Location: index.php");
        exit;
    } else {
        $error = "Email ou mot de passe incorrect";
        SecurityHelper::auditLog("LOGIN_FAILED", "user", null, "Tentative échouée: " . $_POST["email"]);
    }
}

// Redirect if already logged in
if (isset($_SESSION["user"])) {
    header("Location: index.php");
    exit;
}

if (isset($_GET["expired"])) {
    $error = "Votre session a expiré. Veuillez vous reconnecter.";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthLink - Connexion</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --primary: #0f766e; --primary-light: #14b8a6; --accent: #06b6d4; --success: #10b981; --danger: #ef4444; --text-primary: #1e293b; --text-secondary: #64748b; --border: #e2e8f0; --bg-primary: #ffffff; --bg-secondary: #f8fafc; }
        html, body { height: 100%; width: 100%; font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, var(--primary) 0%, #1e3a5f 100%); display: flex; align-items: center; justify-content: center; overflow: hidden; }
        body::before { content: ''; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: radial-gradient(circle at 20% 50%, rgba(20, 184, 166, 0.15) 0%, transparent 50%), radial-gradient(circle at 80% 80%, rgba(6, 182, 212, 0.15) 0%, transparent 50%); pointer-events: none; z-index: 0; }
        body::after { content: ''; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-image: radial-gradient(circle at 25% 25%, rgba(255,255,255,0.03) 1px, transparent 1px), radial-gradient(circle at 75% 75%, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 50px 50px; pointer-events: none; z-index: 0; }
        .login-wrapper { position: relative; z-index: 1; width: 100%; max-width: 480px; padding: 24px; animation: slideInUp 0.8s ease-out; }
        .login-card { background: var(--bg-primary); border-radius: 24px; box-shadow: 0 25px 50px rgba(0,0,0,0.2); overflow: hidden; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); }
        .login-header { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%); padding: 48px 32px 40px; text-align: center; color: white; position: relative; overflow: hidden; }
        .login-header::before { content: ''; position: absolute; top: -50%; right: -50%; width: 200px; height: 200px; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); border-radius: 50%; }
        .login-header::after { content: ''; position: absolute; bottom: -50%; left: -50%; width: 150px; height: 150px; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); border-radius: 50%; }
        .logo-section { display: flex; align-items: center; justify-content: center; gap: 12px; margin-bottom: 16px; position: relative; z-index: 1; }
        .logo-icon { width: 56px; height: 56px; background: rgba(255,255,255,0.2); border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; backdrop-filter: blur(10px); }
        .logo-text { font-family: 'Playfair Display', serif; font-size: 1.8rem; font-weight: 700; letter-spacing: -0.5px; }
        .login-subtitle { font-size: 0.95rem; opacity: 0.95; font-weight: 300; letter-spacing: 0.5px; margin-top: 12px; position: relative; z-index: 1; }
        .login-form { padding: 40px 32px; }
        .form-group { margin-bottom: 24px; }
        .form-label { display: block; font-weight: 600; color: var(--text-primary); margin-bottom: 10px; font-size: 0.95rem; letter-spacing: 0.3px; }
        .form-input-wrapper { position: relative; display: flex; align-items: center; }
        .form-input-icon { position: absolute; left: 16px; color: var(--primary); font-size: 1.1rem; pointer-events: none; z-index: 2; }
        .form-input { width: 100%; padding: 14px 16px 14px 48px; border: 2px solid var(--border); border-radius: 12px; font-size: 0.95rem; font-family: 'Poppins', sans-serif; transition: all 0.3s cubic-bezier(0.4,0,0.2,1); background: var(--bg-secondary); color: var(--text-primary); }
        .form-input:focus { outline: none; border-color: var(--primary); background: var(--bg-primary); box-shadow: 0 0 0 4px rgba(15,118,110,0.1); transform: translateY(-2px); }
        .form-input::placeholder { color: var(--text-secondary); }
        .alert { padding: 16px 20px; border-radius: 12px; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; animation: slideInDown 0.4s ease-out; font-size: 0.95rem; font-weight: 500; }
        .alert-error { background: rgba(239,68,68,0.08); border-left: 4px solid var(--danger); color: #991b1b; }
        .form-submit { width: 100%; padding: 14px 24px; background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%); color: white; border: none; border-radius: 12px; font-size: 1rem; font-weight: 600; font-family: 'Poppins', sans-serif; cursor: pointer; transition: all 0.3s cubic-bezier(0.4,0,0.2,1); display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 10px 20px rgba(15,118,110,0.2); position: relative; overflow: hidden; }
        .form-submit::before { content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: rgba(255,255,255,0.2); transition: left 0.5s ease; }
        .form-submit:hover { transform: translateY(-4px); box-shadow: 0 15px 30px rgba(15,118,110,0.3); }
        .form-submit:hover::before { left: 100%; }
        .form-submit:active { transform: translateY(-2px); }
        .form-submit-text { position: relative; z-index: 2; }
        .form-submit i { position: relative; z-index: 2; }
        .form-divider { display: flex; align-items: center; gap: 16px; margin: 28px 0; color: var(--text-secondary); font-size: 0.85rem; }
        .form-divider::before, .form-divider::after { content: ''; flex: 1; height: 1px; background: var(--border); }
        .login-footer { padding: 0 32px 32px; text-align: center; color: var(--text-secondary); font-size: 0.85rem; }
        .login-footer strong { color: var(--text-primary); }
        @keyframes slideInUp { from { opacity: 0; transform: translateY(40px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes slideInDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 480px) { .login-wrapper { padding: 16px; } .login-header { padding: 40px 24px 32px; } .login-form { padding: 32px 24px; } .login-footer { padding: 0 24px 24px; } .logo-text { font-size: 1.5rem; } .form-input { font-size: 16px; } }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <div class="login-header">
                <div class="logo-section">
                    <div class="logo-icon"><i class="fas fa-hospital-user"></i></div>
                    <div class="logo-text">HealthLink</div>
                </div>
                <p class="login-subtitle">Connexion sécurisée à votre espace de gestion sanitaire</p>
            </div>
            <div class="login-form">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?= SecurityHelper::sanitize($error) ?></span>
                    </div>
                <?php endif; ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label" for="email">Adresse email</label>
                        <div class="form-input-wrapper">
                            <i class="fas fa-envelope form-input-icon"></i>
                            <input type="email" id="email" name="email" class="form-input" placeholder="admin@healthlink.com" required autocomplete="email">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="password">Mot de passe</label>
                        <div class="form-input-wrapper">
                            <i class="fas fa-lock form-input-icon"></i>
                            <input type="password" id="password" name="password" class="form-input" placeholder="••••••••" required autocomplete="current-password">
                        </div>
                    </div>
                    <button type="submit" name="login_submit" class="form-submit">
                        <span class="form-submit-text">Se connecter</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>
                <div class="form-divider">comptes de démonstration</div>
                <div class="login-footer">
                    <strong>Admin</strong> : admin@healthlink.com / admin123<br>
                    <strong>Médecin</strong> : sarah.martin@healthlink.com / doctor123<br>
                    <strong>Secrétaire</strong> : marie.dupont@healthlink.com / secretary123
                </div>
            </div>
        </div>
    </div>
</body>
</html>
