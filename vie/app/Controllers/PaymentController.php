<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Core\Payment\PaymentException;
use App\Core\Payment\PaymentService;
use App\Core\ReceiptService;
use App\Core\Security;

class PaymentController extends Controller
{
    protected string $page = 'community';
    protected string $title = 'Paiement | VIE';
    protected array $allowedRoles = ['patient', 'proche', 'medecin'];

    public function checkout(): void
    {
        $don = $this->ownDonation((int) $this->get('id'));
        if ($don === null || $don['status'] !== 'pending') {
            Flash::set('error', 'Ce don n\'est pas en attente de paiement.');
            $this->redirect('community');
        }
        $service = PaymentService::make($this->db);
        if ($service === null) {
            Flash::set('warning', 'Le paiement en ligne n\'est pas disponible. L\'équipe VIE vous contactera pour le règlement.');
            $this->redirect('community');
        }

        $this->render('donate-checkout', [
            'don' => $don,
            'provider' => $service->providerName(),
            'payToken' => Security::csrfToken(),
        ]);
    }

    public function pay(): void
    {
        $token = $this->get('t');
        if (!Security::verifyCsrf($token)) {
            Flash::set('error', 'Lien de paiement expiré. Recommencez depuis « Mes dons ».');
            $this->redirect('community');
        }

        $don = $this->ownDonation((int) $this->get('id'));
        if ($don === null || $don['status'] !== 'pending') {
            Flash::set('error', 'Ce don n\'est pas en attente de paiement.');
            $this->redirect('community');
        }
        if ($don['evenement_id'] !== null && !$this->eventAcceptsDonations((int) $don['evenement_id'])) {
            Flash::set('error', 'L\'événement lié à ce don n\'accepte plus de dons.');
            $this->redirect('community');
        }

        $service = PaymentService::make($this->db);
        if ($service === null) {
            Flash::set('warning', 'Le paiement en ligne n\'est pas disponible pour le moment.');
            $this->redirect('community');
        }

        try {
            $paiement = $service->start($don, $this->user, $this->baseUrl());
        } catch (PaymentException $e) {
            Flash::set('error', $e->getMessage());
            $this->redirect('community');
        } catch (\Throwable $e) {
            error_log('Start payment failed: ' . $e->getMessage());
            Flash::set('error', 'Impossible de démarrer le paiement. Réessayez plus tard.');
            $this->redirect('community');
        }

        header('Location: ' . $paiement['pay_url']);
        exit;
    }

    public function back(): void
    {
        $stmt = $this->db->prepare(
            'SELECT p.id, p.status, p.don_id, d.donateur_id FROM paiements p INNER JOIN dons d ON d.id = p.don_id WHERE p.order_id = :order LIMIT 1'
        );
        $stmt->execute(['order' => $this->get('order')]);
        $row = $stmt->fetch();

        if (!$row || (int) $row['donateur_id'] !== $this->user->getId()) {
            Flash::set('error', 'Paiement introuvable.');
            $this->redirect('community');
        }

        $service = PaymentService::make($this->db);
        $status = $row['status'];
        if ($service !== null) {
            try {
                $updated = $service->sync((int) $row['id']);
                $status = $updated !== null ? $updated['status'] : $status;
            } catch (\Throwable $e) {
                error_log('Payment return sync failed: ' . $e->getMessage());
            }
        }

        if ($status === 'completed') {
            Flash::set('success', 'Paiement reçu, merci pour votre don ! Votre reçu PDF est prêt.');
            $this->redirect('donation-receipt', ['id' => (int) $row['don_id'], 'paid' => 1]);
        } elseif ($status === 'failed') {
            Flash::set('error', 'Le paiement n\'a pas abouti. Vous pouvez réessayer depuis « Mes dons ».');
        } elseif ($this->get('result') === 'fail') {
            Flash::set('info', 'Paiement annulé. Vous pouvez le reprendre depuis « Mes dons ».');
        } else {
            Flash::set('info', 'Paiement en cours de vérification. Actualisez « Mes dons » dans un instant.');
        }
        $this->redirect('community');
    }

    public function simulate(): void
    {
        if (PaymentService::provider() !== 'simulation') {
            $this->redirect('community');
        }

        $ref = $this->get('ref');
        if ($ref === '' && Security::isPost()) {
            $ref = $this->post('ref');
        }
        $stmt = $this->db->prepare(
            "SELECT p.id, p.order_id, p.amount_millimes, p.currency, p.status, p.expires_at, d.donateur_id
             FROM paiements p INNER JOIN dons d ON d.id = p.don_id
             WHERE p.provider = 'simulation' AND p.payment_ref = :ref LIMIT 1"
        );
        $stmt->execute(['ref' => $ref]);
        $paiement = $stmt->fetch();

        if (!$paiement || (int) $paiement['donateur_id'] !== $this->user->getId() || $paiement['status'] !== 'pending') {
            Flash::set('error', 'Paiement de simulation introuvable ou déjà traité.');
            $this->redirect('community');
        }

        if (Security::isPost()) {
            if (!$this->csrfValid()) {
                Flash::set('error', 'Jeton de sécurité invalide.');
                $this->redirect('community');
            }
            if ($this->post('outcome') === 'cancel') {
                Flash::set('info', 'Paiement annulé. Vous pouvez le reprendre depuis « Mes dons ».');
                $this->redirect('community');
            }
            $outcome = $this->post('outcome') === 'success' ? 'sim_completed' : 'sim_failed';
            $stmt = $this->db->prepare('UPDATE paiements SET raw_status = :raw WHERE id = :id');
            $stmt->execute(['raw' => $outcome, 'id' => $paiement['id']]);
            $this->redirect('payment-return', ['order' => $paiement['order_id'], 'result' => $outcome === 'sim_completed' ? 'success' : 'fail']);
        }

        $this->title = 'Paiement (simulation) | VIE';
        $this->render('payment-simulate', ['paiement' => $paiement, 'ref' => $ref]);
    }

    public function receipt(): void
    {
        $don = $this->ownDonation((int) $this->get('id'));
        if ($don === null || $don['status'] !== 'confirmed') {
            Flash::set('error', 'Reçu indisponible : le don n\'est pas confirmé.');
            $this->redirect('community');
        }

        $stmt = $this->db->prepare("SELECT provider, payment_ref, completed_at FROM paiements WHERE don_id = :id AND status = 'completed' ORDER BY id DESC LIMIT 1");
        $stmt->execute(['id' => $don['id']]);
        $paiement = $stmt->fetch() ?: null;

        $this->title = 'Reçu de don | VIE';
        $this->render('donation-receipt', [
            'don' => $don,
            'paiement' => $paiement,
            'receiptNumber' => donationReceiptNumber($don),
            'justPaid' => $this->get('paid') === '1',
        ]);
    }

    /** Téléchargement du reçu au format PDF (donateur connecté, don confirmé uniquement). */
    public function receiptPdf(): void
    {
        $receipt = ReceiptService::forDonation($this->db, (int) $this->get('id'), $this->user->getId());
        if ($receipt === null) {
            Flash::set('error', 'Reçu indisponible : le don n\'est pas confirmé.');
            $this->redirect('community');
        }
        ReceiptService::send($receipt['filename'], $receipt['pdf'], $this->get('view') === '1');
    }

    private function ownDonation(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT d.id, d.evenement_id, d.montant, d.status, d.message, d.created_at, d.confirmed_at, e.titre AS event_titre
             FROM dons d LEFT JOIN evenements e ON e.id = d.evenement_id
             WHERE d.id = :id AND d.donateur_id = :user LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user' => $this->user->getId()]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function eventAcceptsDonations(int $eventId): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM evenements WHERE id = :id AND status = 'published' AND event_date >= NOW() LIMIT 1");
        $stmt->execute(['id' => $eventId]);
        return (bool) $stmt->fetch();
    }

    private function baseUrl(): string
    {
        $config = require __DIR__ . '/../../config.php';
        $configured = rtrim((string) ($config['app_url'] ?? ''), '/');
        if ($configured !== '') {
            return $configured . '/';
        }
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        if (!preg_match('/^[A-Za-z0-9.\-]+(:[0-9]{1,5})?$/', $host)) {
            $host = 'localhost';
        }
        $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
        return ($https ? 'https' : 'http') . '://' . $host . $dir . '/';
    }
}
