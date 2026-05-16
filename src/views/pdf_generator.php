<?php
/**
 * ========================================
 * HealthLink - PDF Generator
 * ========================================
 * Génération de dossiers médicaux en PDF via FPDF.
 */

require_once "../config/config.php";
require_once "../helpers/SecurityHelper.php";
require_once "../classes/Database.php";
require_once "../controllers/MedicalRecordController.php";
require_once "../../fpdf/fpdf.php";

SecurityHelper::initSession();
SecurityHelper::requireAuth();

$db = Database::getInstance()->connect();
$recordController = new MedicalRecordController($db);

$recordId = $_GET["record_id"] ?? 0;
$record = $recordController->get($recordId);

if (!$record) {
    die("Dossier médical introuvable");
}

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 20);

// Header
$pdf->SetFont("Arial", "B", 20);
$pdf->SetTextColor(37, 99, 235);
$pdf->Cell(0, 12, utf8_decode("HealthLink - Dossier Médical"), 0, 1, "L");

$pdf->SetFont("Arial", "", 10);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 6, utf8_decode("Document confidentiel - Réf: DM-" . str_pad($record["id"], 6, "0", STR_PAD_LEFT)), 0, 1, "L");
$pdf->Cell(0, 6, utf8_decode("Généré le " . date("d/m/Y à H:i")), 0, 1, "L");
$pdf->Ln(8);

// Separator
$pdf->SetDrawColor(37, 99, 235);
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
$pdf->Ln(8);

// Patient Info Section
$pdf->SetFont("Arial", "B", 14);
$pdf->SetTextColor(17, 24, 39);
$pdf->Cell(0, 10, utf8_decode("Informations Patient"), 0, 1);

$pdf->SetFont("Arial", "", 11);
$pdf->SetTextColor(60, 60, 60);
$pdf->Cell(50, 8, utf8_decode("Nom complet :"), 0, 0);
$pdf->SetFont("Arial", "B", 11);
$pdf->Cell(0, 8, utf8_decode($record["patient_name"]), 0, 1);

$pdf->SetFont("Arial", "", 11);
$pdf->Cell(50, 8, utf8_decode("Date de naissance :"), 0, 0);
$pdf->Cell(0, 8, utf8_decode($record["birth_date"] ? date("d/m/Y", strtotime($record["birth_date"])) : "Non renseignée"), 0, 1);

$pdf->Cell(50, 8, utf8_decode("Genre :"), 0, 0);
$pdf->Cell(0, 8, utf8_decode(ucfirst($record["gender"] ?? "Non spécifié")), 0, 1);

$pdf->Cell(50, 8, utf8_decode("Groupe sanguin :"), 0, 0);
$pdf->Cell(0, 8, utf8_decode($record["blood_type"]), 0, 1);

$pdf->Cell(50, 8, utf8_decode("Allergies :"), 0, 0);
$pdf->Cell(0, 8, utf8_decode($record["allergies"] ?: "Aucune connue"), 0, 1);

$pdf->Cell(50, 8, utf8_decode("Contact :"), 0, 0);
$pdf->Cell(0, 8, utf8_decode($record["patient_email"] . " | " . ($record["patient_phone"] ?: "—")), 0, 1);
$pdf->Ln(6);

// Doctor Info
$pdf->SetFont("Arial", "B", 14);
$pdf->SetTextColor(17, 24, 39);
$pdf->Cell(0, 10, utf8_decode("Praticien"), 0, 1);

$pdf->SetFont("Arial", "", 11);
$pdf->SetTextColor(60, 60, 60);
$pdf->Cell(50, 8, utf8_decode("Médecin :"), 0, 0);
$pdf->SetFont("Arial", "B", 11);
$pdf->Cell(0, 8, utf8_decode("Dr. " . $record["doctor_name"]), 0, 1);

$pdf->SetFont("Arial", "", 11);
$pdf->Cell(50, 8, utf8_decode("Spécialité :"), 0, 0);
$pdf->Cell(0, 8, utf8_decode($record["specialty"]), 0, 1);

$pdf->Cell(50, 8, utf8_decode("Licence :"), 0, 0);
$pdf->Cell(0, 8, utf8_decode($record["license_number"] ?: "—"), 0, 1);
$pdf->Ln(6);

// Medical Data
$pdf->SetDrawColor(200, 200, 200);
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
$pdf->Ln(6);

$pdf->SetFont("Arial", "B", 14);
$pdf->SetTextColor(17, 24, 39);
$pdf->Cell(0, 10, utf8_decode("Consultation du " . date("d/m/Y", strtotime($record["record_date"]))), 0, 1);

function section($pdf, $title, $content) {
    $pdf->SetFont("Arial", "B", 11);
    $pdf->SetFillColor(243, 244, 246);
    $pdf->SetTextColor(37, 99, 235);
    $pdf->Cell(0, 9, utf8_decode("  " . $title), 0, 1, "L", true);
    $pdf->SetTextColor(60, 60, 60);
    $pdf->SetFont("Arial", "", 11);
    $pdf->MultiCell(0, 7, utf8_decode($content ?: "Non renseigné"), 0, "L");
    $pdf->Ln(4);
}

section($pdf, "Symptômes", $record["symptoms"]);
section($pdf, "Diagnostic", $record["diagnosis"]);
section($pdf, "Traitement", $record["treatment"]);
section($pdf, "Prescriptions", $record["prescriptions"]);
section($pdf, "Notes complémentaires", $record["notes"]);

// Footer disclaimer
$pdf->Ln(10);
$pdf->SetFont("Arial", "I", 9);
$pdf->SetTextColor(150, 150, 150);
$pdf->MultiCell(0, 5, utf8_decode("Ce document est généré automatiquement par HealthLink et est strictement confidentiel. Il ne remplace pas l'avis médical d'un professionnel de santé agréé."), 0, "C");

$pdf->Output("D", "Dossier_Medical_" . $record["patient_name"] . "_" . date("Ymd") . ".pdf");
