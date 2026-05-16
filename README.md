# HealthLink - Gestion de Cabinet Médical

Application web complète de gestion de cabinet médical développée en PHP pur avec MySQL.

## Fonctionnalités

- **Gestion des patients** : CRUD complet avec recherche, historique médical et rendez-vous
- **Gestion des médecins** : Spécialités, licences, biographies
- **Rendez-vous avancés** : Logique anti-conflits style Booking.com avec créneaux horaires de 30 min
- **Dossiers médicaux** : Consultations, diagnostics, traitements, prescriptions
- **Upload de fichiers** : Documents médicaux (PDF, images, DOC) attachés aux dossiers
- **Génération PDF** : Export FPDF des dossiers médicaux complets
- **Assistant médical IA** : Orientation par symptômes avec base de connaissances
- **Sécurité renforcée** : CSRF tokens, password_hash, audit logs, sessions sécurisées
- **Tableau de bord** : Statistiques en temps réel, graphiques, rendez-vous du jour

## Architecture

```
healthlink/
├── public/              # Point d'entrée (index.php, login.php, logout.php)
├── src/
│   ├── config/          # Configuration DB et constantes
│   ├── classes/         # Database (Singleton PDO)
│   ├── controllers/     # Logique métier (MVC)
│   ├── models/          # Accès données
│   ├── services/        # SlotService (créneaux)
│   ├── views/           # Templates HTML/CSS/JS
│   └── helpers/         # SecurityHelper (CSRF, sanitization, audit)
├── fpdf/                # Librairie FPDF pour PDF
├── uploads/             # Fichiers médicaux uploadés
└── setup.php            # Installation DB + données démo
```

## Installation

1. **Prérequis** : PHP 8.0+, MySQL/MariaDB, Apache/Nginx
2. **Base de données** : Exécutez `setup.php` dans votre navigateur
3. **Configuration** : Modifiez `src/config/config.php` si besoin
4. **Accès** : Naviguez vers `public/login.php`

## Comptes de démonstration

| Email | Mot de passe | Rôle |
|---|---|---|
| admin@healthlink.com | admin123 | Administrateur |
| sarah.martin@healthlink.com | doctor123 | Médecin |
| marie.dupont@healthlink.com | secretary123 | Secrétaire |

## Schéma de base de données

10 tables : `patients`, `doctors`, `users`, `time_slots`, `appointments`, `medical_records`, `medical_files`, `symptom_knowledge`, `audit_log`, `notifications`

## Sécurité

- Mots de passe hashés avec `password_hash` (BCRYPT cost 12)
- Protection CSRF sur tous les formulaires POST
- Audit log des actions utilisateurs
- Sessions sécurisées (httponly, strict mode, régénération périodique)
- Sanitization des entrées avec `htmlspecialchars`
- Upload de fichiers validé (type, taille, nom sécurisé)

## License

Projet académique démonstratif.
