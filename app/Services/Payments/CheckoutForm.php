<?php

namespace App\Services\Payments;

final class CheckoutForm
{
    /** @param array<string, string> $fields */
    public function __construct(
        public readonly string $action,
        public readonly array $fields = [],
        public readonly string $method = 'POST',
    ) {}
}
