<?php

namespace App\Controllers;

use App\Models\FundingModel;

class ProcheController extends Controller
{
    protected string $page = 'proche';
    protected string $title = 'Espace proche | VIE';
    protected array $allowedRoles = ['proche'];

    public function index(): void
    {
        [$patient, $state] = $this->procheAccess();
        $daysLeft = null;
        $appointments = [];
        $updates = [];

        if ($state === 'ok') {
            $expires = $this->user->getAccessExpiresAt();
            if ($expires !== '') {
                $daysLeft = (int) (new \DateTimeImmutable('today'))->diff(new \DateTimeImmutable($expires))->days;
            }

            if ($this->user->isShareAppointments()) {
                $stmt = $this->db->prepare("SELECT a.starts_at, a.mode, d.first_name, d.last_name, d.speciality
                    FROM appointments a JOIN users d ON d.id = a.doctor_id
                    WHERE a.patient_id = :id AND a.status = 'confirmed' AND a.starts_at >= NOW()
                    ORDER BY a.starts_at ASC LIMIT 3");
                $stmt->execute(['id' => $patient->getId()]);
                $appointments = $stmt->fetchAll();
            }
            if ($this->user->isShareDiagnostics()) {
                $stmt = $this->db->prepare('SELECT g.title, m.message, m.created_at, d.first_name, d.last_name
                    FROM mise_a_jour m
                    JOIN diagnostics g ON g.id = m.diagnostic_id
                    JOIN users d ON d.id = g.doctor_id
                    WHERE m.code_proche = :code ORDER BY m.created_at DESC, m.id DESC LIMIT 3');
                $stmt->execute(['code' => $patient->getShareCode()]);
                $updates = $stmt->fetchAll();
            }
        }

        $this->render('proche', [
            'patient' => $patient,
            'state' => $state,
            'daysLeft' => $daysLeft,
            'appointments' => $appointments,
            'updates' => $updates,
            'community' => FundingModel::widgetData($this->db),
        ]);
    }
}
