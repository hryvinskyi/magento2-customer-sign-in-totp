<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInTotp\Model\TotpFactorStoreInterface;

/**
 * The apps' secrets and last accepted steps, in memory, with the table's rule for accepting a step: only a step
 * later than the last one is stored
 */
class TotpFactorStoreFake implements TotpFactorStoreInterface
{
    /**
     * @var array<int, array{secret: string, lastStep: int|null}>
     */
    public array $rows = [];

    /**
     * @param bool $anotherRequestWins When set, every step was accepted by a parallel request a moment earlier
     */
    public function __construct(private readonly bool $anotherRequestWins = false)
    {
    }

    /**
     * @inheritDoc
     */
    public function add(int $factorId, string $encryptedSecret, int $lastStep): void
    {
        $this->rows[$factorId] = ['secret' => $encryptedSecret, 'lastStep' => $lastStep];
    }

    /**
     * @inheritDoc
     */
    public function find(int $factorId): ?array
    {
        return $this->rows[$factorId] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function acceptStep(int $factorId, int $step): bool
    {
        $row = $this->rows[$factorId] ?? null;
        if ($this->anotherRequestWins || $row === null || ($row['lastStep'] !== null && $row['lastStep'] >= $step)) {
            return false;
        }
        $this->rows[$factorId]['lastStep'] = $step;

        return true;
    }
}
