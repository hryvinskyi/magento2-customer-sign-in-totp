<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model;

/**
 * Each app factor's encrypted secret and the last time step a code of it was accepted for
 */
interface TotpFactorStoreInterface
{
    /**
     * Store the data of a newly enrolled app factor
     *
     * @param int $factorId
     * @param string $encryptedSecret
     * @param int $lastStep The step of the code that confirmed the app
     * @return void
     */
    public function add(int $factorId, string $encryptedSecret, int $lastStep): void;

    /**
     * Get the data of an app factor
     *
     * @param int $factorId
     * @return array{secret: string, lastStep: int|null}|null The encrypted secret; null when the factor has none
     */
    public function find(int $factorId): ?array;

    /**
     * Record that a code of a step was accepted, unless a step as late or later already was
     *
     * One atomic change: of two requests with codes of the same step, exactly one is answered true.
     *
     * @param int $factorId
     * @param int $step
     * @return bool Whether this call recorded the step
     */
    public function acceptStep(int $factorId, int $step): bool;
}
