<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model\Setup;

use Magento\Customer\Model\Session;
use Magento\Customer\Model\Session\Storage;

/**
 * Keeps the setup's secret in the customer session under a key of this module
 *
 * Only the session of the browser that began the setup holds it; nothing is written to the database before the
 * customer confirms a code.
 */
class CustomerSessionSetupSecretStore implements SetupSecretStoreInterface
{
    private const SESSION_KEY = 'hryvinskyi_customer_sign_in_totp_setup';

    /**
     * @param Session $session Started here, which binds its storage
     * @param Storage $storage The customer session's data: the session writes only through magic methods
     */
    public function __construct(
        private readonly Session $session,
        private readonly Storage $storage
    ) {
    }

    /**
     * @inheritDoc
     */
    public function keep(int $customerId, string $secret, \DateTimeImmutable $startedAt): void
    {
        $this->session->start();
        $this->storage->setData(self::SESSION_KEY, [
            'customer_id' => $customerId,
            'secret' => $secret,
            'started_at' => $startedAt->getTimestamp(),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function current(): ?array
    {
        $this->session->start();
        $kept = $this->storage->getData(self::SESSION_KEY);
        if (!is_array($kept)
            || !is_int($kept['customer_id'] ?? null)
            || !is_string($kept['secret'] ?? null)
            || !is_int($kept['started_at'] ?? null)
        ) {
            return null;
        }

        return ['customerId' => $kept['customer_id'], 'secret' => $kept['secret'], 'startedAt' => $kept['started_at']];
    }

    /**
     * @inheritDoc
     */
    public function forget(): void
    {
        $this->session->start();
        $this->storage->unsetData(self::SESSION_KEY);
    }
}
