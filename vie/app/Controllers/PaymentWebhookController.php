<?php

namespace App\Controllers;

use App\Core\Payment\PaymentService;

class PaymentWebhookController extends Controller
{
    protected string $page = 'payment-webhook';

    public function handle(): void
    {
        header('Content-Type: text/plain; charset=utf-8');

        $ref = $_GET['payment_ref'] ?? ($_POST['payment_ref'] ?? '');
        if ($ref === '') {
            // Stripe envoie un événement JSON ; l'identifiant de session sert seulement de déclencheur.
            $event = json_decode((string) file_get_contents('php://input'), true);
            $objectId = is_array($event) ? ($event['data']['object']['id'] ?? '') : '';
            $ref = is_string($objectId) && strncmp($objectId, 'cs_', 3) === 0 ? $objectId : '';
        }
        if (!is_string($ref) || !preg_match('/^[A-Za-z0-9_\-]{6,100}$/', $ref)) {
            http_response_code(400);
            exit('invalid reference');
        }

        $stmt = $this->db->prepare('SELECT id FROM paiements WHERE payment_ref = :ref LIMIT 1');
        $stmt->execute(['ref' => $ref]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            http_response_code(404);
            exit('unknown payment');
        }

        $service = PaymentService::make($this->db);
        if ($service === null) {
            http_response_code(503);
            exit('payments disabled');
        }

        try {
            $service->sync((int) $id);
        } catch (\Throwable $e) {
            error_log('Webhook sync failed: ' . $e->getMessage());
            http_response_code(500);
            exit('error');
        }

        exit('OK');
    }
}
