<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Core\FundingValidator;
use App\Core\Payment\PaymentService;
use App\Core\ReceiptService;
use App\Core\Security;
use App\Models\DonationAnalytics;
use App\Models\FundingModel;

class DonationsController extends Controller
{
    protected string $page = 'donations';
    protected string $title = 'Dons | VIE Admin';
    protected array $allowedRoles = ['admin'];

    private const PER_PAGE = 10;

    public function index(): void
    {
        $q = $this->get('q');
        $status = $this->get('status');
        $eventId = (int) $this->get('event');
        $pageNumber = max(1, (int) $this->get('p'));

        if (!in_array($status, FundingValidator::DONATION_STATUSES, true)) {
            $status = '';
        }

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = "(CONCAT(u.first_name, ' ', u.last_name) LIKE :q_name OR u.email LIKE :q_email OR s.nom LIKE :q_sponsor)";
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $params['q_name'] = $like;
            $params['q_email'] = $like;
            $params['q_sponsor'] = $like;
        }
        if ($status !== '') {
            $where[] = 'd.status = :status';
            $params['status'] = $status;
        }
        if ($eventId > 0) {
            $where[] = 'd.evenement_id = :event';
            $params['event'] = $eventId;
        }
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $joins = ' FROM dons d LEFT JOIN users u ON u.id = d.donateur_id LEFT JOIN sponsors s ON s.id = d.sponsor_id LEFT JOIN evenements e ON e.id = d.evenement_id';

        $stmt = $this->db->prepare('SELECT COUNT(*)' . $joins . $whereSql);
        $stmt->execute($params);
        $totalRows = (int) $stmt->fetchColumn();
        $pages = max(1, (int) ceil($totalRows / self::PER_PAGE));
        $pageNumber = min($pageNumber, $pages);
        $offset = ($pageNumber - 1) * self::PER_PAGE;

        $stmt = $this->db->prepare(
            'SELECT d.id, d.montant, d.status, d.message, d.created_at, d.confirmed_at, d.donateur_id,
                u.first_name, u.last_name, u.email, u.role AS donor_role, s.nom AS sponsor_nom, e.id AS event_id, e.titre AS event_titre,
                (SELECT p.status FROM paiements p WHERE p.don_id = d.id ORDER BY p.id DESC LIMIT 1) AS pay_status,
                (SELECT p.provider FROM paiements p WHERE p.don_id = d.id ORDER BY p.id DESC LIMIT 1) AS pay_provider'
            . $joins . $whereSql . ' ORDER BY (d.status = \'pending\') DESC, d.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', self::PER_PAGE, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $stats = ['confirmed' => 0.0, 'pending' => 0, 'pendingAmount' => 0.0, 'count' => 0];
        foreach ($this->db->query('SELECT status, COUNT(*) AS c, COALESCE(SUM(montant), 0) AS total FROM dons GROUP BY status')->fetchAll() as $row) {
            $stats['count'] += (int) $row['c'];
            if ($row['status'] === 'confirmed') {
                $stats['confirmed'] = (float) $row['total'];
            }
            if ($row['status'] === 'pending') {
                $stats['pending'] = (int) $row['c'];
                $stats['pendingAmount'] = (float) $row['total'];
            }
        }

        $this->render('donations', [
            'rows' => $rows,
            'filters' => ['q' => $q, 'status' => $status, 'event' => $eventId > 0 ? (string) $eventId : ''],
            'totalRows' => $totalRows,
            'pageNumber' => $pageNumber,
            'pages' => $pages,
            'stats' => $stats,
            'events' => FundingModel::eventsForSelect($this->db),
            'provider' => PaymentService::provider(),
        ]);
    }

    public function create(): void
    {
        $form = ['sponsor_id' => '', 'donor_email' => '', 'evenement_id' => $this->get('event'), 'montant' => '', 'message' => '', 'status' => 'confirmed'];
        $errors = [];

        if (Security::isPost()) {
            foreach (array_keys($form) as $key) {
                $form[$key] = $this->post($key);
            }
            $form['donor_email'] = strtolower($form['donor_email']);

            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = $this->validateForm($form, $donorId, $sponsorId, $eventId);
                if ($errors === []) {
                    try {
                        $stmt = $this->db->prepare(
                            'INSERT INTO dons (evenement_id, sponsor_id, donateur_id, montant, message, status, confirmed_at)
                             VALUES (:evenement_id, :sponsor_id, :donateur_id, :montant, :message, :status, :confirmed_at)'
                        );
                        $stmt->execute([
                            'evenement_id' => $eventId,
                            'sponsor_id' => $sponsorId,
                            'donateur_id' => $donorId,
                            'montant' => FundingValidator::normalizeAmount($form['montant']),
                            'message' => $this->nullIfEmpty($form['message']),
                            'status' => $form['status'],
                            'confirmed_at' => $form['status'] === 'confirmed' ? date('Y-m-d H:i:s') : null,
                        ]);
                        Flash::set('success', 'Don de ' . formatMoney(FundingValidator::normalizeAmount($form['montant'])) . ' enregistré.');
                        $this->redirect('donations');
                    } catch (\PDOException $e) {
                        error_log('Create donation failed: ' . $e->getMessage());
                        $errors['_form'] = 'Erreur lors de l\'enregistrement du don.';
                    }
                }
            }
        }

        $sponsors = $this->db->query("SELECT id, nom FROM sponsors WHERE status = 'active' ORDER BY nom ASC LIMIT 300")->fetchAll();

        $this->title = 'Enregistrer un don | VIE Admin';
        $this->render('donation-form', [
            'form' => $form,
            'errors' => $errors,
            'sponsors' => $sponsors,
            'events' => FundingModel::eventsForSelect($this->db),
        ]);
    }

    public function setStatus(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('donations');
        }

        $stmt = $this->db->prepare('SELECT id, status, montant FROM dons WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $this->post('id')]);
        $donation = $stmt->fetch();
        $action = $this->post('do');

        $transitions = [
            'confirm' => ['to' => 'confirmed', 'from' => ['pending', 'rejected'], 'message' => 'confirmé'],
            'reject' => ['to' => 'rejected', 'from' => ['pending', 'confirmed'], 'message' => 'refusé'],
        ];

        if (!$donation || !isset($transitions[$action])) {
            Flash::set('error', 'Action impossible.');
            $this->redirect('donations');
        }
        $rule = $transitions[$action];
        if (!in_array($donation['status'], $rule['from'], true)) {
            Flash::set('warning', 'Ce don ne peut pas passer à ce statut depuis son état actuel.');
            $this->redirect('donations');
        }

        $stmt = $this->db->prepare('UPDATE dons SET status = :status, confirmed_at = :confirmed_at WHERE id = :id');
        $stmt->execute([
            'status' => $rule['to'],
            'confirmed_at' => $rule['to'] === 'confirmed' ? date('Y-m-d H:i:s') : null,
            'id' => $donation['id'],
        ]);
        Flash::set('success', 'Don de ' . formatMoney($donation['montant']) . ' ' . $rule['message'] . '.');
        $this->redirect('donations');
    }

    public function delete(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('donations');
        }

        $id = (int) $this->post('id');
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM paiements WHERE don_id = :id AND status = 'completed'");
        $stmt->execute(['id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            Flash::set('error', 'Ce don a été payé en ligne : il ne peut pas être supprimé (trace comptable). Vous pouvez seulement le refuser.');
            $this->redirect('donations');
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare('DELETE FROM paiements WHERE don_id = :id');
            $stmt->execute(['id' => $id]);
            $stmt = $this->db->prepare('DELETE FROM dons WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $deleted = $stmt->rowCount() > 0;
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Delete donation failed: ' . $e->getMessage());
            $deleted = false;
        }
        Flash::set($deleted ? 'success' : 'error', $deleted ? 'Don supprimé.' : 'Don introuvable ou suppression impossible.');
        $this->redirect('donations');
    }

    public function sync(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('donations');
        }

        $stmt = $this->db->prepare("SELECT id FROM paiements WHERE don_id = :id AND status = 'pending' ORDER BY id DESC LIMIT 1");
        $stmt->execute(['id' => (int) $this->post('id')]);
        $paiementId = $stmt->fetchColumn();
        $service = PaymentService::make($this->db);

        if ($paiementId === false || $service === null) {
            Flash::set('warning', 'Aucun paiement en ligne à vérifier pour ce don.');
            $this->redirect('donations');
        }

        try {
            $result = $service->sync((int) $paiementId);
            $map = ['completed' => 'Paiement confirmé par la passerelle : don confirmé.', 'failed' => 'La passerelle indique un paiement échoué ou expiré.', 'pending' => 'Paiement toujours en attente côté passerelle.'];
            Flash::set($result !== null && $result['status'] === 'completed' ? 'success' : 'info', $map[$result['status'] ?? 'pending'] ?? 'Statut mis à jour.');
        } catch (\Throwable $e) {
            error_log('Admin sync failed: ' . $e->getMessage());
            Flash::set('error', 'Vérification impossible : passerelle injoignable.');
        }
        $this->redirect('donations');
    }

    /** Métier avancé : tableau de bord d'analyse des dons (indicateurs, tendance, prévision, graphiques). */
    public function analytics(): void
    {
        $months = (int) $this->get('months');
        $eventId = (int) $this->get('event');

        $this->title = 'Analyse des dons | VIE Admin';
        $this->render('donations-analytics', [
            'a' => DonationAnalytics::build($this->db, $months > 0 ? $months : 12, $eventId),
            'events' => FundingModel::eventsForSelect($this->db),
        ]);
    }

    /** Reçu PDF de n'importe quel don confirmé (administrateur). */
    public function receiptPdf(): void
    {
        $receipt = ReceiptService::forDonation($this->db, (int) $this->get('id'));
        if ($receipt === null) {
            Flash::set('error', 'Reçu indisponible : don introuvable ou non confirmé.');
            $this->redirect('donations');
        }
        ReceiptService::send($receipt['filename'], $receipt['pdf'], $this->get('view') === '1');
    }

    public function export(): void
    {
        $rows = $this->db->query(
            "SELECT d.id, d.created_at, d.confirmed_at, d.montant, d.status, d.message,
                COALESCE(s.nom, CONCAT(u.first_name, ' ', u.last_name), '') AS donateur,
                COALESCE(u.email, s.email, '') AS contact,
                COALESCE(e.titre, 'Soutien général') AS evenement,
                COALESCE((SELECT p.provider FROM paiements p WHERE p.don_id = d.id AND p.status = 'completed' LIMIT 1), 'manuel') AS mode
             FROM dons d LEFT JOIN users u ON u.id = d.donateur_id LEFT JOIN sponsors s ON s.id = d.sponsor_id LEFT JOIN evenements e ON e.id = d.evenement_id
             ORDER BY d.id ASC"
        )->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="dons-vie-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Date', 'Confirmé le', 'Donateur', 'Contact', 'Événement', 'Montant (TND)', 'Statut', 'Mode', 'Message'], ';');
        foreach ($rows as $row) {
            $clean = static fn($v) => is_string($v) && $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'" . $v : $v;
            fputcsv($out, [
                $row['id'], $row['created_at'], $row['confirmed_at'], $clean($row['donateur']), $clean($row['contact']), $clean($row['evenement']),
                number_format((float) $row['montant'], 2, ',', ''), donationStatusLabel($row['status']), $row['mode'], $clean((string) $row['message']),
            ], ';');
        }
        fclose($out);
        exit;
    }

    private function validateForm(array $form, ?int &$donorId, ?int &$sponsorId, ?int &$eventId): array
    {
        $errors = [];
        $donorId = null;
        $sponsorId = null;
        $eventId = null;

        if ($form['sponsor_id'] !== '') {
            $stmt = $this->db->prepare("SELECT id FROM sponsors WHERE id = :id AND status = 'active' LIMIT 1");
            $stmt->execute(['id' => (int) $form['sponsor_id']]);
            $found = $stmt->fetchColumn();
            if ($found === false || !ctype_digit($form['sponsor_id'])) {
                $errors['sponsor_id'] = 'Sponsor introuvable ou inactif.';
            } else {
                $sponsorId = (int) $found;
            }
        }

        if ($form['donor_email'] !== '') {
            $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $form['donor_email']]);
            $found = $stmt->fetchColumn();
            if ($found === false) {
                $errors['donor_email'] = 'Aucun utilisateur ne correspond à cet e-mail.';
            } else {
                $donorId = (int) $found;
            }
        }

        if ($sponsorId === null && $donorId === null && !isset($errors['sponsor_id']) && !isset($errors['donor_email'])) {
            $errors['sponsor_id'] = 'Indiquez un sponsor ou l\'e-mail d\'un utilisateur donateur.';
        }

        if ($form['evenement_id'] !== '') {
            $event = ctype_digit($form['evenement_id']) ? FundingModel::findEvent($this->db, (int) $form['evenement_id']) : null;
            if ($event === null) {
                $errors['evenement_id'] = 'Événement introuvable.';
            } else {
                $eventId = (int) $event['id'];
            }
        }

        if (($m = FundingValidator::amount($form['montant'])) !== null) {
            $errors['montant'] = $m;
        }
        if (($m = FundingValidator::message($form['message'])) !== null) {
            $errors['message'] = $m;
        }
        if (!in_array($form['status'], FundingValidator::DONATION_STATUSES, true)) {
            $errors['status'] = 'Statut invalide.';
        }

        return $errors;
    }
}
