<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\EnrolmentResultInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The engine's factors and enrolment, in memory: an enrolment adds a factor of the next id and runs the method's
 * writer for it, as the engine does inside its transaction
 */
class EnrolmentFake implements FactorEnrolmentInterface, CustomerFactorsInterface
{
    /**
     * @var list<FactorInterface>
     */
    public array $factors = [];

    /**
     * @param int $nextFactorId
     */
    public function __construct(private int $nextFactorId = 7)
    {
    }

    /**
     * @inheritDoc
     */
    public function enrol(
        int $customerId,
        string $methodCode,
        string $label,
        FactorDataWriterInterface $writer
    ): EnrolmentResultInterface {
        $factor = new FactorFake($this->nextFactorId++, $customerId, $methodCode, $label);
        $writer->write($factor);
        $this->factors[] = $factor;

        return new class ($factor) implements EnrolmentResultInterface {
            /**
             * @param FactorInterface $factor
             */
            public function __construct(private readonly FactorInterface $factor)
            {
            }

            /**
             * @inheritDoc
             */
            public function getFactor(): FactorInterface
            {
                return $this->factor;
            }

            /**
             * @inheritDoc
             */
            public function getRecoveryCodes(): ?array
            {
                return null;
            }
        };
    }

    /**
     * @inheritDoc
     */
    public function remove(int $customerId, int $factorId, RemovalActor $actor): void
    {
        throw new \LogicException('Not used by the code under test.');
    }

    /**
     * @inheritDoc
     */
    public function removeAll(int $customerId, RemovalActor $actor): void
    {
        throw new \LogicException('Not used by the code under test.');
    }

    /**
     * @inheritDoc
     */
    public function markUsed(int $factorId): void
    {
        throw new \LogicException('Not used by the code under test.');
    }

    /**
     * @inheritDoc
     */
    public function listFor(int $customerId): array
    {
        return array_values(array_filter(
            $this->factors,
            static fn (FactorInterface $factor): bool => $factor->getCustomerId() === $customerId
        ));
    }

    /**
     * @inheritDoc
     */
    public function get(int $customerId, int $factorId): FactorInterface
    {
        foreach ($this->listFor($customerId) as $factor) {
            if ($factor->getFactorId() === $factorId) {
                return $factor;
            }
        }
        throw new NoSuchEntityException();
    }

    /**
     * @inheritDoc
     */
    public function requiresVerification(int $customerId): bool
    {
        throw new \LogicException('Not used by the code under test.');
    }
}
