<?php
/**
 * ========================================
 * HealthLink - Setup Database
 * ========================================
 */

try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. CREATE DATABASE
    $pdo->exec("CREATE DATABASE IF NOT EXISTS healthlink CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $pdo->exec("USE healthlink");

    // 2. PATIENTS
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS patients (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE,
            phone VARCHAR(20),
            address VARCHAR(255),
            birth_date DATE,
            gender ENUM('homme', 'femme', 'autre') DEFAULT 'autre',
            blood_type ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Inconnu') DEFAULT 'Inconnu',
            allergies TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");

    // Ajouter colonnes patient si elles n'existent pas déjà
    try {
        $pdo->exec("ALTER TABLE patients ADD password VARCHAR(255) DEFAULT NULL");
    } catch (PDOException $e) {}

    try {
        $pdo->exec("ALTER TABLE patients ADD is_active TINYINT(1) DEFAULT 1");
    } catch (PDOException $e) {}

    // 3. DOCTORS
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS doctors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE,
            specialty VARCHAR(100),
            phone VARCHAR(20),
            license_number VARCHAR(50),
            biography TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // 4. USERS
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'doctor', 'secretary') DEFAULT 'secretary',
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // 5. TIME SLOTS
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS time_slots (
            id INT AUTO_INCREMENT PRIMARY KEY,
            doctor_id INT NOT NULL,
            slot_start DATETIME NOT NULL,
            slot_end DATETIME NOT NULL,
            is_booked BOOLEAN DEFAULT 0,
            is_blocked BOOLEAN DEFAULT 0,
            block_reason VARCHAR(255) DEFAULT NULL,
            FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
            INDEX idx_doctor_date (doctor_id, slot_start),
            INDEX idx_booked (is_booked)
        )
    ");

    // 6. APPOINTMENTS
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS appointments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            doctor_id INT NOT NULL,
            appointment_date DATETIME NOT NULL,
            status ENUM('pending', 'confirmed', 'cancelled', 'completed', 'no_show') DEFAULT 'pending',
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
            FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
            INDEX idx_patient (patient_id),
            INDEX idx_doctor_date (doctor_id, appointment_date),
            INDEX idx_status (status)
        )
    ");

    // 7. MEDICAL RECORDS
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS medical_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            doctor_id INT NOT NULL,
            appointment_id INT DEFAULT NULL,
            diagnosis TEXT,
            symptoms TEXT,
            treatment TEXT,
            prescriptions TEXT,
            notes TEXT,
            record_date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
            FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
            FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
            INDEX idx_patient_date (patient_id, record_date)
        )
    ");

    // 8. MEDICAL FILES
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS medical_files (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            record_id INT DEFAULT NULL,
            file_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_type VARCHAR(50),
            file_size INT,
            description VARCHAR(255),
            uploaded_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
            FOREIGN KEY (record_id) REFERENCES medical_records(id) ON DELETE CASCADE,
            FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
        )
    ");

    // 9. SYMPTOM KNOWLEDGE
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS symptom_knowledge (
            id INT AUTO_INCREMENT PRIMARY KEY,
            symptom_keywords VARCHAR(255) NOT NULL,
            possible_conditions TEXT,
            urgency_level ENUM('low', 'moderate', 'high', 'emergency') DEFAULT 'low',
            recommendations TEXT,
            specialty_advice VARCHAR(100),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // 10. AUDIT LOG
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS audit_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            action VARCHAR(100) NOT NULL,
            entity_type VARCHAR(50),
            entity_id INT,
            details TEXT,
            ip_address VARCHAR(45),
            user_agent VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user (user_id),
            INDEX idx_action (action),
            INDEX idx_date (created_at)
        )
    ");

    // 11. NOTIFICATIONS
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT,
            type ENUM('info', 'warning', 'success', 'error') DEFAULT 'info',
            is_read BOOLEAN DEFAULT 0,
            link VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_read (user_id, is_read)
        )
    ");

    // ===== INSERT DEMO DATA =====

    $hashedAdmin = password_hash('admin123', PASSWORD_BCRYPT);
    $hashedDoctor = password_hash('doctor123', PASSWORD_BCRYPT);
    $hashedSecretary = password_hash('secretary123', PASSWORD_BCRYPT);
    $hashedPatient = password_hash('patient123', PASSWORD_BCRYPT);

    // Demo users
    $pdo->exec("
        INSERT IGNORE INTO users (name, email, password, role) VALUES
        ('Dr. Administrateur', 'admin@healthlink.com', '$hashedAdmin', 'admin'),
        ('Dr. Sarah Martin', 'sarah.martin@healthlink.com', '$hashedDoctor', 'doctor'),
        ('Marie Dupont', 'marie.dupont@healthlink.com', '$hashedSecretary', 'secretary')
    ");

    // Demo doctors
    $pdo->exec("
        INSERT IGNORE INTO doctors 
        (full_name, email, specialty, phone, license_number, biography) VALUES
        ('Dr. Jean-Pierre Dubois', 'jp.dubois@clinique.fr', 'Cardiologie', '+33 1 23 45 67 89', 'CNOM-784512', 'Cardiologue avec 15 ans d expérience.'),
        ('Dr. Sarah Martin', 'sarah.martin@clinique.fr', 'Pédiatrie', '+33 1 23 45 67 90', 'CNOM-963258', 'Pédiatre spécialisée dans le suivi infantile.'),
        ('Dr. Ahmed Benali', 'ahmed.benali@clinique.fr', 'Dermatologie', '+33 1 23 45 67 91', 'CNOM-741852', 'Dermatologue spécialisé dans les pathologies cutanées.'),
        ('Dr. Sophie Laurent', 'sophie.laurent@clinique.fr', 'Neurologie', '+33 1 23 45 67 92', 'CNOM-852741', 'Neurologue experte dans les migraines.'),
        ('Dr. Thomas Bernard', 'thomas.bernard@clinique.fr', 'Généraliste', '+33 1 23 45 67 93', 'CNOM-159753', 'Médecin généraliste.')
    ");

    // Demo patients avec compte patient
    $pdo->exec("
        INSERT IGNORE INTO patients 
        (full_name, email, password, phone, address, birth_date, gender, blood_type, allergies) 
        VALUES
        ('Marie Claire', 'marie.claire@email.fr', '$hashedPatient', '+33 6 12 34 56 78', '12 Rue de Paris, 75001 Paris', '1985-03-15', 'femme', 'A+', 'Pénicilline'),
        ('Pierre Moreau', 'pierre.moreau@email.fr', '$hashedPatient', '+33 6 23 45 67 89', '45 Avenue Victor Hugo, 75016 Paris', '1978-07-22', 'homme', 'O+', 'Aucune'),
        ('Sophie Lefebvre', 'sophie.lefebvre@email.fr', '$hashedPatient', '+33 6 34 56 78 90', '8 Boulevard Saint-Germain, 75005 Paris', '1992-11-08', 'femme', 'B-', 'Latex, Arachides'),
        ('Lucas Petit', 'lucas.petit@email.fr', '$hashedPatient', '+33 6 45 67 89 01', '23 Rue de Rivoli, 75004 Paris', '2005-01-30', 'homme', 'AB+', 'Aucune'),
        ('Emma Roux', 'emma.roux@email.fr', '$hashedPatient', '+33 6 56 78 90 12', '67 Rue de la Paix, 75002 Paris', '1980-05-12', 'femme', 'O-', 'Sulfamides'),
        ('Antoine Girard', 'antoine.girard@email.fr', '$hashedPatient', '+33 6 67 89 01 23', '89 Avenue des Champs-Elysées, 75008 Paris', '1995-09-18', 'homme', 'A-', 'Ibuprofène')
    ");

    // Mettre à jour password des anciens patients si besoin
    $pdo->exec("
        UPDATE patients 
        SET password = '$hashedPatient' 
        WHERE password IS NULL
    ");

    // Demo symptom knowledge
    $pdo->exec("
        INSERT IGNORE INTO symptom_knowledge 
        (symptom_keywords, possible_conditions, urgency_level, recommendations, specialty_advice) VALUES
        ('fièvre,temperature,thermometre', 'Infection virale, Grippe, COVID-19, Infection bactérienne', 'moderate', 'Reposez-vous, hydratez-vous. Consultez si la fièvre persiste plus de 3 jours.', 'Médecine générale'),
        ('maux de tête,cephalée,migraine,crane', 'Migraine, Tension, Sinusite, Hypertension', 'moderate', 'Repos dans une pièce calme. Consultez en urgence si vomissements ou raideur de la nuque.', 'Neurologie'),
        ('douleur poitrine,cardiaque,coeur,thoracique', 'Angine, Infarctus, Péricardite, Reflux gastrique', 'emergency', 'Appelez immédiatement les urgences.', 'Cardiologie'),
        ('toux,crachats,respiration,gorge', 'Rhume, Bronchite, Pneumonie, Allergie, Asthme', 'moderate', 'Hydratation et repos. Consultez si la toux persiste.', 'Pneumologie'),
        ('douleur ventre,abdominale,nausee,vomissement', 'Gastro-entérite, Appendicite, Intolérance alimentaire', 'moderate', 'Hydratation. Consultez si douleur forte ou persistante.', 'Gastro-entérologie'),
        ('éruption,cutannée,peau,démangeaisons,rougeur', 'Allergie, Eczéma, Psoriasis, Urticaire', 'low', 'Évitez de gratter. Consultez si propagation rapide.', 'Dermatologie'),
        ('fatigue,épuisement,asthénie,faiblesse', 'Anémie, Hypothyroïdie, Diabète, Dépression', 'low', 'Repos, sommeil régulier et bilan si persistance.', 'Médecine générale'),
        ('douleur dos,lombaire,cervicale,colonne', 'Lombalgie, Hernie discale, Sciatique', 'low', 'Repos relatif, chaleur locale et étirements doux.', 'Orthopédie'),
        ('vision trouble,yeux,larmes,rougeur', 'Conjonctivite, Sécheresse oculaire, Glaucome', 'moderate', 'Consultez en urgence si perte brutale de vision.', 'Ophtalmologie'),
        ('saignement,coupure,plaie,fracture,traumatisme', 'Plaie, Fracture, Entorse, Hémorragie', 'emergency', 'Compressez la plaie et allez aux urgences.', 'Chirurgie')
    ");

    echo "✅ Base de données HealthLink initialisée avec succès !<br><br>";

    echo "👤 Utilisateurs internes :<br>";
    echo "- admin@healthlink.com / admin123<br>";
    echo "- sarah.martin@healthlink.com / doctor123<br>";
    echo "- marie.dupont@healthlink.com / secretary123<br><br>";

    echo "👤 Compte patient de démonstration :<br>";
    echo "- marie.claire@email.fr / patient123<br><br>";

    echo "🚀 Accès interne : public/login.php<br>";
    echo "🚀 Prochaine étape : créer patient_register.php et patient_login.php";

} catch (PDOException $e) {
    die("❌ Erreur d'initialisation : " . $e->getMessage());
}
?>