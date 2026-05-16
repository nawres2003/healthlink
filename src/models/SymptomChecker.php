<?php
/**
 * ========================================
 * HealthLink - Symptom Checker Model
 * ========================================
 * Assistant intelligent d'orientation médicale.
 */

class SymptomChecker
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * Analyze symptoms and return recommendations
     */
    public function analyze($symptomsText)
    {
        $symptomsText = mb_strtolower(trim($symptomsText));
        $words = preg_split('/[\s,;]+/u', $symptomsText);
        $results = [];
        $emergencyFound = false;

        $knowledge = $this->conn->query("SELECT * FROM symptom_knowledge")->fetchAll();

        foreach ($knowledge as $rule) {
            $keywords = array_map('trim', explode(',', mb_strtolower($rule["symptom_keywords"])));
            $matchCount = 0;

            foreach ($keywords as $keyword) {
                foreach ($words as $word) {
                    if (mb_stripos($word, $keyword) !== false || mb_stripos($keyword, $word) !== false) {
                        $matchCount++;
                        break;
                    }
                }
            }

            if ($matchCount > 0) {
                $score = $matchCount / count($keywords);
                $results[] = [
                    "score" => $score,
                    "rule" => $rule
                ];
                if ($rule["urgency_level"] === "emergency") {
                    $emergencyFound = true;
                }
            }
        }

        usort($results, function ($a, $b) {
            return $b["score"] <=> $a["score"];
        });

        $topResults = array_slice($results, 0, 3);

        return [
            "emergency" => $emergencyFound,
            "results" => $topResults,
            "symptoms_entered" => $symptomsText,
            "disclaimer" => "Cet outil est informatif uniquement et ne remplace pas une consultation médicale professionnelle."
        ];
    }

    /**
     * Get all knowledge entries (for admin)
     */
    public function getAllKnowledge()
    {
        return $this->conn->query("SELECT * FROM symptom_knowledge ORDER BY id DESC")->fetchAll();
    }

    /**
     * Add knowledge entry
     */
    public function addKnowledge($data)
    {
        $stmt = $this->conn->prepare("
            INSERT INTO symptom_knowledge (symptom_keywords, possible_conditions, urgency_level, recommendations, specialty_advice)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data["symptom_keywords"],
            $data["possible_conditions"],
            $data["urgency_level"],
            $data["recommendations"],
            $data["specialty_advice"] ?? null
        ]);
    }

    /**
     * Delete knowledge entry
     */
    public function deleteKnowledge($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM symptom_knowledge WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
