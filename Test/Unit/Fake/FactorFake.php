<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;

/**
 * A factor of a customer
 */
class FactorFake implements FactorInterface
{
    /**
     * @param int $factorId
     * @param int $customerId
     * @param string $methodCode
     * @param string $label
     */
    public function __construct(
        private readonly int $factorId,
        private readonly int $customerId,
        private readonly string $methodCode,
        private readonly string $label = 'A factor'
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getFactorId(): int
    {
        return $this->factorId;
    }

    /**
     * @inheritDoc
     */
    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    /**
     * @inheritDoc
     */
    public function getMethodCode(): string
    {
        return $this->methodCode;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-01-01 00:00:00', new \DateTimeZone('UTC'));
    }

    /**
     * @inheritDoc
     */
    public function getLastUsedAt(): ?\DateTimeImmutable
    {
        return null;
    }
}
