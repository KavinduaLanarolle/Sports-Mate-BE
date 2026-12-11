<?php

namespace App\Services\Payments;

final class PaymentResult
{
    public function __construct(
        public readonly string $orderId,
        public readonly bool $paid,
        public readonly ?string $providerRef = null,
        public readonly ?int $amount = null,
        public readonly array $raw = [],
    ) {}
}
