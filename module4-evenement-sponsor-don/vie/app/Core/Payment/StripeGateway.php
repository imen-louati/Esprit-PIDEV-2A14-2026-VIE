<?php

namespace App\Core\Payment;

/**
 * Passerelle Stripe (Checkout hébergé par Stripe, appels REST via cURL, sans SDK).
 * Stripe ne gère pas le dinar tunisien : le don (TND) est converti dans la devise
 * configurée (EUR par défaut) avec le taux `tnd_per_unit` (nombre de TND pour 1 unité).
 */
final class StripeGateway implements PaymentGateway
{
    private const API = 'https://api.stripe.com/v1';
    private const MIN_MINOR_UNITS = 50;

    private string $secretKey;
    private string $currency;
    private float $rate;
    private string $locale;

    public function __construct(array $config)
    {
        $this->secretKey = trim((string) ($config['secret_key'] ?? ''));
        $this->currency = strtolower(trim((string) ($config['currency'] ?? 'eur')));
        $this->rate = (float) ($config['tnd_per_unit'] ?? 0);
        $this->locale = (string) ($config['locale'] ?? 'fr');

        if ($this->secretKey === '') {
            throw new PaymentException('Stripe n\'est pas configuré (clé secrète manquante).');
        }
        if (!preg_match('/^(sk|rk)_(test|live)_[A-Za-z0-9]{10,}$/', $this->secretKey)) {
            throw new PaymentException('Clé Stripe invalide : utilisez la clé SECRÈTE (sk_test_… ou sk_live_…), pas la clé publiable (pk_…).');
        }
        if (!preg_match('/^[a-z]{3}$/', $this->currency) || $this->rate <= 0) {
            throw new PaymentException('Configuration Stripe invalide (devise ou taux de change).');
        }
    }

    public function name(): string
    {
        return 'stripe';
    }

    public function init(array $payment): array
    {
        $minor = (int) round(($payment['amount_millimes'] / 1000) / $this->rate * 100);
        if ($minor < self::MIN_MINOR_UNITS) {
            throw new PaymentException('Montant trop faible pour le paiement par carte (minimum Stripe : 0,50 ' . strtoupper($this->currency) . ').');
        }

        $body = [
            'mode' => 'payment',
            'success_url' => $payment['success_url'],
            'cancel_url' => $payment['fail_url'],
            'client_reference_id' => $payment['order_id'],
            'locale' => $this->locale,
            'expires_at' => time() + max(1860, (int) $payment['lifespan_minutes'] * 60),
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => $this->currency,
                    'unit_amount' => $minor,
                    'product_data' => ['name' => $payment['description']],
                ],
            ]],
            'metadata' => [
                'order_id' => $payment['order_id'],
                'montant_tnd' => number_format($payment['amount_millimes'] / 1000, 3, '.', ''),
            ],
            'payment_intent_data' => [
                'description' => $payment['description'],
                'metadata' => ['order_id' => $payment['order_id']],
            ],
        ];
        if ($payment['email'] !== '') {
            $body['customer_email'] = $payment['email'];
        }

        $data = $this->request('POST', '/checkout/sessions', $body, $payment['order_id']);
        $ref = $data['id'] ?? null;
        $url = $data['url'] ?? null;
        if (!is_string($ref) || $ref === '' || !is_string($url) || !preg_match('#^https://#', $url)) {
            error_log('Stripe init: réponse inattendue');
            throw new PaymentException('Réponse inattendue de la passerelle de paiement.');
        }

        return ['payment_ref' => $ref, 'pay_url' => $url];
    }

    public function fetch(string $paymentRef): array
    {
        $data = $this->request('GET', '/checkout/sessions/' . rawurlencode($paymentRef), null, null);
        $paymentStatus = (string) ($data['payment_status'] ?? '');
        $sessionStatus = (string) ($data['status'] ?? '');

        if ($paymentStatus === 'paid' || $paymentStatus === 'no_payment_required') {
            $status = 'completed';
        } elseif ($sessionStatus === 'expired') {
            $status = 'failed';
        } else {
            $status = 'pending';
        }

        return [
            'status' => $status,
            'raw_status' => mb_substr($paymentStatus . '/' . $sessionStatus, 0, 50),
            'order_id' => isset($data['client_reference_id']) && is_string($data['client_reference_id']) ? $data['client_reference_id'] : null,
        ];
    }

    private function request(string $method, string $path, ?array $body, ?string $idempotencyKey): array
    {
        $ch = curl_init(self::API . $path);
        $headers = ['Authorization: Bearer ' . $this->secretKey, 'Accept: application/json'];
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        ];
        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = http_build_query($body);
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            if ($idempotencyKey !== null) {
                $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
            }
        }
        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $options);

        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            error_log('Stripe transport error: ' . $error);
            throw new PaymentException('La passerelle de paiement est injoignable. Réessayez dans un instant.');
        }

        $data = json_decode((string) $response, true);
        if ($status < 200 || $status >= 300 || !is_array($data)) {
            $message = is_array($data) && isset($data['error']['message']) ? (string) $data['error']['message'] : mb_substr((string) $response, 0, 200);
            error_log('Stripe HTTP ' . $status . ' sur ' . $method . ' ' . $path . ' : ' . $message);
            throw new PaymentException('La passerelle de paiement a refusé la demande.');
        }

        return $data;
    }
}
