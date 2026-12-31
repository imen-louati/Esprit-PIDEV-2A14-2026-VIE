<?php

namespace App\Core\Payment;

use App\Models\UserModel;
use PDO;

final class PaymentService
{
    private PDO $db;
    private PaymentGateway $gateway;
    private array $config;

    private function __construct(PDO $db, PaymentGateway $gateway, array $config)
    {
        $this->db = $db;
        $this->gateway = $gateway;
        $this->config = $config;
    }

    public static function provider(): string
    {
        $config = require __DIR__ . '/../../../config.php';
        $payment = $config['payment'] ?? [];
        $provider = (string) ($payment['provider'] ?? 'off');
        // Poste de développement sans clé Stripe : repli sur la passerelle simulée (désactiver en production).
        if ($provider === 'stripe' && trim((string) ($payment['stripe']['secret_key'] ?? '')) === '' && !empty($payment['simulation_fallback'])) {
            return 'simulation';
        }
        return in_array($provider, ['stripe', 'konnect', 'simulation'], true) ? $provider : 'off';
    }

    public static function make(PDO $db): ?self
    {
        $config = require __DIR__ . '/../../../config.php';
        $payment = $config['payment'] ?? [];
        $provider = self::provider();

        if ($provider === 'off') {
            return null;
        }
        try {
            if ($provider === 'stripe') {
                $gateway = new StripeGateway($payment['stripe'] ?? []);
            } elseif ($provider === 'konnect') {
                $gateway = new KonnectGateway($payment['konnect'] ?? []);
            } else {
                $gateway = new SimulationGateway($db);
            }
        } catch (PaymentException $e) {
            error_log('Payment disabled: ' . $e->getMessage());
            return null;
        }
        return new self($db, $gateway, $config);
    }

    public function providerName(): string
    {
        return $this->gateway->name();
    }

    public function start(array $don, UserModel $payer, string $baseUrl): array
    {
        $stmt = $this->db->prepare("SELECT * FROM paiements WHERE don_id = :don AND provider = :provider AND status = 'pending' AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
        $stmt->execute(['don' => $don['id'], 'provider' => $this->gateway->name()]);
        $existing = $stmt->fetch();
        if ($existing) {
            return $existing;
        }

        $payment = $this->config['payment'];
        $lifespan = max(5, (int) ($payment['lifespan_minutes'] ?? 30));
        $currency = (string) ($payment['currency'] ?? 'TND');
        $millimes = (int) round(((float) $don['montant']) * 1000);
        $orderId = 'DON-' . (int) $don['id'] . '-' . bin2hex(random_bytes(4));
        $phone = preg_replace('/\D+/', '', $payer->getPhone());
        $phone = is_string($phone) && strlen($phone) >= 8 ? substr($phone, -8) : '';
        $title = $don['event_titre'] !== null ? 'Don VIE - ' . $don['event_titre'] : 'Don VIE - soutien général';

        $init = $this->gateway->init([
            'currency' => $currency,
            'amount_millimes' => $millimes,
            'description' => mb_substr($title, 0, 120),
            'lifespan_minutes' => $lifespan,
            'first_name' => $payer->getFirstName(),
            'last_name' => $payer->getLastName(),
            'email' => $payer->getEmail(),
            'phone' => $phone,
            'order_id' => $orderId,
            'base_url' => $baseUrl,
            'webhook_url' => $baseUrl . 'index.php?page=payment-webhook',
            'success_url' => $baseUrl . 'index.php?' . http_build_query(['page' => 'payment-return', 'order' => $orderId, 'result' => 'success']),
            'fail_url' => $baseUrl . 'index.php?' . http_build_query(['page' => 'payment-return', 'order' => $orderId, 'result' => 'fail']),
        ]);

        $stmt = $this->db->prepare(
            'INSERT INTO paiements (don_id, provider, payment_ref, order_id, amount_millimes, currency, status, pay_url, expires_at)
             VALUES (:don_id, :provider, :payment_ref, :order_id, :amount, :currency, \'pending\', :pay_url, :expires_at)'
        );
        $stmt->execute([
            'don_id' => $don['id'],
            'provider' => $this->gateway->name(),
            'payment_ref' => $init['payment_ref'],
            'order_id' => $orderId,
            'amount' => $millimes,
            'currency' => $currency,
            'pay_url' => $init['pay_url'],
            'expires_at' => date('Y-m-d H:i:s', time() + $lifespan * 60),
        ]);

        return $this->find((int) $this->db->lastInsertId()) ?? [];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM paiements WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function sync(int $id): ?array
    {
        $paiement = $this->find($id);
        if ($paiement === null || $paiement['provider'] !== $this->gateway->name()) {
            return $paiement;
        }
        if ($paiement['status'] !== 'pending') {
            return $paiement;
        }

        $remote = $this->gateway->fetch($paiement['payment_ref']);
        $status = $remote['status'];

        if ($remote['order_id'] !== null && $remote['order_id'] !== $paiement['order_id']) {
            error_log('Payment order mismatch for ref ' . $paiement['payment_ref']);
            $status = 'failed';
        }
        if ($status === 'pending' && $paiement['expires_at'] < date('Y-m-d H:i:s')) {
            $status = 'failed';
            $remote['raw_status'] = 'expired';
        }

        if ($status === 'pending') {
            return $paiement;
        }

        $justCompleted = false;
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare('SELECT id, status, don_id FROM paiements WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $locked = $stmt->fetch();

            if ($locked && $locked['status'] === 'pending') {
                $stmt = $this->db->prepare('UPDATE paiements SET status = :status, raw_status = :raw, completed_at = :completed WHERE id = :id');
                $stmt->execute([
                    'status' => $status,
                    'raw' => mb_substr($remote['raw_status'], 0, 50),
                    'completed' => $status === 'completed' ? date('Y-m-d H:i:s') : null,
                    'id' => $id,
                ]);
                if ($status === 'completed') {
                    $stmt = $this->db->prepare("UPDATE dons SET status = 'confirmed', confirmed_at = NOW() WHERE id = :don AND status <> 'confirmed'");
                    $stmt->execute(['don' => $locked['don_id']]);
                    $justCompleted = true;
                }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Payment sync failed: ' . $e->getMessage());
            throw new PaymentException('Impossible de mettre à jour le paiement.');
        }

        if ($justCompleted) {
            $this->notifyReceipt((int) $paiement['don_id']);
        }

        return $this->find($id);
    }

    /** Envoie au donateur un e-mail de confirmation avec le lien de son reçu PDF (échec silencieux). */
    private function notifyReceipt(int $donId): void
    {
        try {
            $stmt = $this->db->prepare('SELECT d.id, d.montant, u.email, u.first_name FROM dons d INNER JOIN users u ON u.id = d.donateur_id WHERE d.id = :id LIMIT 1');
            $stmt->execute(['id' => $donId]);
            $row = $stmt->fetch();
            if (!$row || (string) $row['email'] === '') {
                return;
            }
            $base = rtrim((string) ($this->config['app_url'] ?? ''), '/');
            $access = $base !== ''
                ? "Votre reçu officiel (PDF) est disponible après connexion :\n" . $base . '/index.php?page=donation-receipt&id=' . (int) $row['id']
                : 'Votre reçu officiel (PDF) est disponible dans votre espace VIE, rubrique « Événements », encadré « Mes dons ».';
            $body = 'Bonjour ' . $row['first_name'] . ",\n\nNous avons bien reçu votre don de " . number_format((float) $row['montant'], 2, ',', ' ')
                . " TND. Merci pour votre générosité !\n\n" . $access . "\n\nL'équipe VIE";
            \App\Core\Mailer::send((string) $row['email'], 'VIE : confirmation de votre don et reçu', $body);
        } catch (\Throwable $e) {
            error_log('Receipt notification failed: ' . $e->getMessage());
        }
    }
}
