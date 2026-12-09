<?php

namespace App\Core\Payment;

interface PaymentGateway
{
    public function name(): string;

    public function init(array $payment): array;

    public function fetch(string $paymentRef): array;
}
