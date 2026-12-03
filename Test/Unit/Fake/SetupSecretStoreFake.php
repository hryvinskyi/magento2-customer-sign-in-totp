<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInTotp\Model\Setup\SetupSecretStoreInterface;

/**
 * The customer session's setup secret, in memory
 */
class SetupSecretStoreFake implements SetupSecretStoreInterface
{
    /**
     * @param array{customerId: int, secret: string, startedAt: int}|null $kept
     */
    public function __construct(private ?array $kept)
    {
    }

    /**
     * @inheritDoc
     */
    public function keep(int $customerId, string $secret, \DateTimeImmutable $startedAt): void
    {
        $this->kept = ['customerId' => $customerId, 'secret' => $secret, 'startedAt' => $startedAt->getTimestamp()];
    }

    /**
     * @inheritDoc
     */
    public function current(): ?array
    {
        return $this->kept;
    }

    /**
     * @inheritDoc
     */
    public function forget(): void
    {
        $this->kept = null;
    }
}
