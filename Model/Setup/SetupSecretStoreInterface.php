<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model\Setup;

/**
 * The secret of an authenticator app being set up in the current session, before it is turned on
 */
interface SetupSecretStoreInterface
{
    /**
     * Keep a setup's secret, replacing any kept before
     *
     * @param int $customerId The customer it was made for
     * @param string $secret
     * @param \DateTimeImmutable $startedAt
     * @return void
     */
    public function keep(int $customerId, string $secret, \DateTimeImmutable $startedAt): void;

    /**
     * Get the setup kept in the session, however old
     *
     * @return array{customerId: int, secret: string, startedAt: int}|null The start as a Unix time; null when none
     */
    public function current(): ?array;

    /**
     * Forget the kept setup
     *
     * @return void
     */
    public function forget(): void;
}
