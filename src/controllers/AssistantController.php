<?php
/**
 * ========================================
 * HealthLink - Assistant Controller
 * ========================================
 */

require_once __DIR__ . "/../models/SymptomChecker.php";

class AssistantController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new SymptomChecker($db);
    }

    public function analyze($symptoms)
    {
        return $this->model->analyze($symptoms);
    }

    public function getKnowledge()
    {
        return $this->model->getAllKnowledge();
    }

    public function addKnowledge($data)
    {
        return $this->model->addKnowledge($data);
    }

    public function deleteKnowledge($id)
    {
        return $this->model->deleteKnowledge($id);
    }
}
