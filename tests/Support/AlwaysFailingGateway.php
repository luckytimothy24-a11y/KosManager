<?php

namespace Tests\Support;

use App\Services\PaymentGateway\PaymentGatewayContract;
use RuntimeException;

/**
 * Driver gateway yang selalu gagal membuat charge.
 * Dipakai untuk menguji kompensasi payment/tagihan yang menggantung.
 */
class AlwaysFailingGateway implements PaymentGatewayContract
{
    public function __construct(protected array $config = []) {}

    public function id(): string
    {
        return 'failing';
    }

    public function label(): string
    {
        return 'Failing Gateway';
    }

    public function paymentMethod(): string
    {
        return 'qris';
    }

    public function createCharge(array $order): array
    {
        throw new RuntimeException('Simulated provider outage');
    }

    public function verifySignature(array $payload, string $signature): bool
    {
        return false;
    }
}
