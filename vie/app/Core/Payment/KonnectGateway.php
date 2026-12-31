<?php

namespace App\Core\Payment;

final class KonnectGateway implements PaymentGateway
{
    private string $apiKey;
    private string $walletId;
    private string $baseUrl;
    private array $options;

    public function __construct(array $config)
    {
        $this->apiKey = (string) ($config['api_key'] ?? '');
        $this->walletId = (string) ($config['wallet_id'] ?? '');
        $this->baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $this->options = $config;

        if ($this->apiKey === '' || $this->walletId === '' || $this->baseUrl === '') {
            throw new PaymentException('Konnect n\'est pas configuré (clé API, wallet ou URL manquants).');
        }
        if (!preg_match('#^https://#', $this->baseUrl) && !preg_match('#^http://(localhost|127\.0\.0\.1)(:[0-9]+)?/#', $this->baseUrl . '/')) {
            throw new PaymentException('L\'URL de l\'API Konnect doit utiliser HTTPS.');
        }
    }

    public function name(): string
    {
        return 'konnect';
    }

    public function init(array $payment): array
    {
        $body = [
            'receiverWalletId' => $this->walletId,
            'token' => $payment['currency'],
            'amount' => $payment['amount_millimes'],
            'type' => 'immediate',
            'description' => $payment['description'],
            'acceptedPaymentMethods' => $this->options['accepted_methods'] ?? ['wallet', 'bank_card', 'e-DINAR'],
            'lifespan' => $payment['lifespan_minutes'],
            'checkoutForm' => true,
            'addPaymentFeesToAmount' => (bool) ($this->options['add_fees_to_amount'] ?? false),
            'firstName' => $payment['first_name'],
            'lastName' => $payment['last_name'],
            'email' => $payment['email'],
            'orderId' => $payment['order_id'],
            'webhook' => $payment['webhook_url'],
            'silentWebhook' => true,
            'successUrl' => $payment['success_url'],
            'failUrl' => $payment['fail_url'],
            'theme' => $this->options['theme'] ?? 'light',
        ];
        if ($payment['phone'] !== '') {
            $body['phoneNumber'] = $payment['phone'];
        }

        $data = $this->request('POST', '/payments/init-payment', $body);
        $ref = $data['paymentRef'] ?? null;
        $url = $data['payUrl'] ?? null;
        if (!is_string($ref) || $ref === '' || !is_string($url) || !preg_match('#^https?://#', $url)) {
            error_log('Konnect init: réponse inattendue');
            throw new PaymentException('Réponse inattendue de la passerelle de paiement.');
        }

        return ['payment_ref' => $ref, 'pay_url' => $url];
    }

    public function fetch(string $paymentRef): array
    {
        $data = $this->request('GET', '/payments/' . rawurlencode($paymentRef), null);
        $payment = isset($data['payment']) && is_array($data['payment']) ? $data['payment'] : $data;
        $raw = strtolower((string) ($payment['status'] ?? ''));

        if ($raw === 'completed') {
            $status = 'completed';
        } elseif ($raw === 'pending' || $raw === '') {
            $status = 'pending';
        } else {
            $status = 'failed';
        }

        return [
            'status' => $status,
            'raw_status' => $raw !== '' ? $raw : 'unknown',
            'order_id' => isset($payment['orderId']) && is_string($payment['orderId']) ? $payment['orderId'] : null,
        ];
    }

    private function request(string $method, string $path, ?array $body): array
    {
        $ch = curl_init($this->baseUrl . $path);
        $headers = ['x-api-key: ' . $this->apiKey, 'Accept: application/json'];
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
        ];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $options);

        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            error_log('Konnect transport error: ' . $error);
            throw new PaymentException('La passerelle de paiement est injoignable. Réessayez dans un instant.');
        }

        $data = json_decode((string) $response, true);
        if ($status < 200 || $status >= 300 || !is_array($data)) {
            error_log('Konnect HTTP ' . $status . ' sur ' . $method . ' ' . $path . ' : ' . mb_substr((string) $response, 0, 300));
            throw new PaymentException('La passerelle de paiement a refusé la demande.');
        }

        return $data;
    }
}
