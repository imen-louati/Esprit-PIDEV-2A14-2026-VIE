<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Core\Security;
use App\Core\Validator;

class UpdatesController extends Controller
{
    protected string $page = 'updates';
    protected string $title = 'Mises à jour | VIE';
    protected array $allowedRoles = ['patient', 'medecin', 'proche'];

    public function index(): void
    {
        $role = $this->user->getRole();
        $patient = null;
        $state = 'ok';
        $rows = [];

        if ($role === 'proche') {
            [$patient, $state] = $this->procheAccess();
            if ($state === 'ok' && !$this->user->isShareDiagnostics()) {
                $state = 'not-shared';
            }
            if ($state === 'ok') {
                $rows = $this->fetch('m.code_proche = :v', $patient->getShareCode());
            }
        } elseif ($role === 'patient') {
            $rows = $this->fetch('m.code_proche = :v', $this->user->getShareCode());
        } else {
            $rows = $this->fetch('g.doctor_id = :v', $this->user->getId());
        }

        $this->render('updates', ['rows' => $rows, 'state' => $state, 'patient' => $patient]);
    }

    private function fetch(string $where, $value): array
    {
        $stmt = $this->db->prepare('SELECT m.id, m.message, m.created_at, m.code_proche, g.title,
                d.first_name AS d_first, d.last_name AS d_last,
                p.first_name AS p_first, p.last_name AS p_last
            FROM mise_a_jour m
            JOIN diagnostics g ON g.id = m.diagnostic_id
            JOIN users d ON d.id = g.doctor_id
            JOIN users p ON p.id = g.patient_id
            WHERE ' . $where . ' ORDER BY m.created_at DESC, m.id DESC');
        $stmt->execute(['v' => $value]);
        return $stmt->fetchAll();
    }

    public function create(): void
    {
        if ($this->user->getRole() !== 'medecin') {
            $this->forbidden();
        }

        $id = (int) (Security::isPost() ? $this->post('diagnostic_id') : $this->get('diagnostic_id'));
        $stmt = $this->db->prepare('SELECT g.id, g.title, p.first_name, p.last_name, p.share_code
            FROM diagnostics g JOIN users p ON p.id = g.patient_id
            WHERE g.id = :id AND g.doctor_id = :d LIMIT 1');
        $stmt->execute(['id' => $id, 'd' => $this->user->getId()]);
        $diag = $stmt->fetch();

        if (!$diag) {
            Flash::set('error', 'Diagnostic introuvable.');
            $this->redirect('diagnostics');
        }
        if ($diag['share_code'] === null || $diag['share_code'] === '') {
            Flash::set('error', 'Ce patient n\'a pas de code de partage.');
            $this->redirect('diagnostics');
        }

        $message = '';
        $errors = [];

        if (Security::isPost()) {
            $message = $this->post('message');
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } elseif (($m = Validator::text($message, 'Message', 5, 1000)) !== null) {
                $errors['message'] = $m;
            } else {
                $stmt = $this->db->prepare('INSERT INTO mise_a_jour (code_proche, diagnostic_id, message) VALUES (:code, :diag, :message)');
                $stmt->execute(['code' => $diag['share_code'], 'diag' => (int) $diag['id'], 'message' => $message]);
                Flash::set('success', 'Mise à jour publiée pour les proches de ' . $diag['first_name'] . ' ' . $diag['last_name'] . '.');
                $this->redirect('updates');
            }
        }

        $this->title = 'Nouvelle mise à jour | VIE';
        $this->render('update-form', ['diag' => $diag, 'message' => $message, 'errors' => $errors]);
    }
}
