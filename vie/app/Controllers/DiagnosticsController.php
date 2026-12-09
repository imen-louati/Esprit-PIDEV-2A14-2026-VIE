<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Core\Security;
use App\Core\Validator;

class DiagnosticsController extends Controller
{
    protected string $page = 'diagnostics';
    protected string $title = 'Diagnostics | VIE';
    protected array $allowedRoles = ['patient', 'medecin'];

    public function index(): void
    {
        $column = $this->user->getRole() === 'patient' ? 'patient_id' : 'doctor_id';
        $stmt = $this->db->prepare('SELECT g.id, g.title, g.summary, g.cancer_type, g.stage, g.created_at,
                d.first_name AS d_first, d.last_name AS d_last, d.speciality AS d_speciality,
                p.first_name AS p_first, p.last_name AS p_last
            FROM diagnostics g
            JOIN users d ON d.id = g.doctor_id
            JOIN users p ON p.id = g.patient_id
            WHERE g.' . $column . ' = :id ORDER BY g.created_at DESC, g.id DESC');
        $stmt->execute(['id' => $this->user->getId()]);

        $this->render('diagnostics', ['rows' => $stmt->fetchAll()]);
    }

    public function form(): void
    {
        if ($this->user->getRole() !== 'medecin') {
            $this->forbidden();
        }

        $id = (int) $this->get('id');
        $existing = null;
        if ($id > 0) {
            $stmt = $this->db->prepare('SELECT g.*, p.first_name AS p_first, p.last_name AS p_last
                FROM diagnostics g JOIN users p ON p.id = g.patient_id
                WHERE g.id = :id AND g.doctor_id = :doctor LIMIT 1');
            $stmt->execute(['id' => $id, 'doctor' => $this->user->getId()]);
            $existing = $stmt->fetch() ?: null;
            if ($existing === null) {
                Flash::set('error', 'Diagnostic introuvable.');
                $this->redirect('diagnostics');
            }
        }

        $form = [
            'patient_id' => $existing !== null ? (string) $existing['patient_id'] : $this->get('patient_id'),
            'title' => (string) ($existing['title'] ?? ''),
            'summary' => (string) ($existing['summary'] ?? ''),
            'cancer_type' => (string) ($existing['cancer_type'] ?? ''),
            'stage' => (string) ($existing['stage'] ?? ''),
        ];

        $patients = $this->doctorPatients();
        $errors = [];

        if (Security::isPost()) {
            foreach (array_keys($form) as $key) {
                $form[$key] = $this->post($key);
            }
            if ($existing !== null) {
                $form['patient_id'] = (string) $existing['patient_id'];
            }

            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = $this->validate($form, $patients, $existing !== null);
                if ($errors === []) {
                    $this->save($existing, $form);
                    Flash::set('success', $existing !== null ? 'Diagnostic mis à jour.' : 'Diagnostic enregistré. Vous pouvez maintenant publier une mise à jour pour les proches.');
                    $this->redirect('diagnostics');
                }
            }
        }

        $this->title = ($existing !== null ? 'Modifier le diagnostic' : 'Nouveau diagnostic') . ' | VIE';
        $this->render('diagnostic-form', [
            'existing' => $existing,
            'form' => $form,
            'errors' => $errors,
            'patients' => $patients,
            'cancerTypes' => Validator::CANCER_TYPES,
            'stages' => Validator::STAGES,
        ]);
    }

    private function doctorPatients(): array
    {
        $stmt = $this->db->prepare("SELECT DISTINCT u.id, u.first_name, u.last_name FROM users u
            JOIN appointments a ON a.patient_id = u.id
            WHERE a.doctor_id = :d AND a.status IN ('confirmed','done') AND u.status = 'active' AND u.role = 'patient'
            ORDER BY u.last_name, u.first_name");
        $stmt->execute(['d' => $this->user->getId()]);
        return $stmt->fetchAll();
    }

    private function validate(array $f, array $patients, bool $isEdit): array
    {
        $errors = [];

        if (!$isEdit && !in_array($f['patient_id'], array_map(fn($p) => (string) $p['id'], $patients), true)) {
            $errors['patient_id'] = 'Choisissez un patient avec qui vous avez un rendez-vous confirmé ou terminé.';
        }
        if (($m = Validator::text($f['title'], 'Titre', 3, 150)) !== null) {
            $errors['title'] = $m;
        }
        if (($m = Validator::text($f['summary'], 'Résumé', 10, 5000)) !== null) {
            $errors['summary'] = $m;
        }
        if ($f['cancer_type'] !== '' && !in_array($f['cancer_type'], Validator::CANCER_TYPES, true)) {
            $errors['cancer_type'] = 'Type de cancer invalide.';
        }
        if ($f['stage'] !== '' && !in_array($f['stage'], Validator::STAGES, true)) {
            $errors['stage'] = 'Stade invalide.';
        }
        return $errors;
    }

    private function save(?array $existing, array $f): void
    {
        $data = [
            'title' => $f['title'],
            'summary' => $f['summary'],
            'cancer_type' => $this->nullIfEmpty($f['cancer_type']),
            'stage' => $this->nullIfEmpty($f['stage']),
        ];

        if ($existing !== null) {
            $data['id'] = (int) $existing['id'];
            $stmt = $this->db->prepare('UPDATE diagnostics SET title = :title, summary = :summary,
                cancer_type = :cancer_type, stage = :stage WHERE id = :id');
        } else {
            $data['patient_id'] = (int) $f['patient_id'];
            $data['doctor_id'] = $this->user->getId();
            $stmt = $this->db->prepare('INSERT INTO diagnostics (patient_id, doctor_id, title, summary, cancer_type, stage)
                VALUES (:patient_id, :doctor_id, :title, :summary, :cancer_type, :stage)');
        }
        $stmt->execute($data);
    }
}
