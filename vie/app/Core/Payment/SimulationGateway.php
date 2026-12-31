<?php

namespace App\Core\Payment;

use PDO;

final class SimulationGateway implements PaymentGateway
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function name(): string
    {
        return 'simulation';
    }

    public function init(array $payment): array
    {
        $ref = 'SIM' . bin2hex(random_bytes(10));
        return [
            'payment_ref' => $ref,
            'pay_url' => $payment['base_url'] . 'index.php?' . http_build_query(['page' => 'payment-simulate', 'ref' => $ref]),
        ];
    }

    public function fetch(string $paymentRef): array
    {
        $stmt = $this->db->prepare('SELECT raw_status, order_id FROM paiements WHERE provider = :provider AND payment_ref = :ref LIMIT 1');
        $stmt->execute(['provider' => 'simulation', 'ref' => $paymentRef]);
        $row = $stmt->fetch();
        $raw = $row ? (string) $row['raw_status'] : '';

        if ($raw === 'sim_completed') {
            return ['status' => 'completed', 'raw_status' => $raw, 'order_id' => $row['order_id']];
        }
        if ($raw === 'sim_failed') {
            return ['status' => 'failed', 'raw_status' => $raw, 'order_id' => $row['order_id']];
        }
        return ['status' => 'pending', 'raw_status' => $raw !== '' ? $raw : 'sim_pending', 'order_id' => $row ? $row['order_id'] : null];
    }
}
