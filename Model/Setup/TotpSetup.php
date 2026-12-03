<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model\Setup;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\Totp\Api\TotpInterface;

/**
 * The secret an authenticator app is set up with, between showing its QR code and confirming a code from the app
 *
 * A setup lasts ten minutes from its first page view, for the customer it was made for. Within that time every view
 * of the setup page shows the same secret, so a QR code already scanned keeps working after a wrong code or a
 * reload; reloading does not extend it. After that, or for anyone else, it is gone and the next view makes a new one.
 */
class TotpSetup
{
    private const LIFETIME_SECONDS = 600;

    /**
     * @param SetupSecretStoreInterface $store
     * @param TotpInterface $totp
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly SetupSecretStoreInterface $store,
        private readonly TotpInterface $totp,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * Get the secret of the customer's setup, beginning a new setup when none is under way
     *
     * @param int $customerId
     * @return string
     */
    public function begin(int $customerId): string
    {
        $secret = $this->secretFor($customerId);
        if ($secret !== null) {
            return $secret;
        }
        $secret = $this->totp->generateSecret();
        $this->store->keep($customerId, $secret, $this->clock->now());

        return $secret;
    }

    /**
     * Get the secret of the customer's setup under way
     *
     * @param int $customerId
     * @return string|null Null when none was begun, it was begun for another customer, or its time is up
     */
    public function secretFor(int $customerId): ?string
    {
        $kept = $this->store->current();
        if ($kept === null || $kept['customerId'] !== $customerId) {
            return null;
        }

        return $this->clock->now()->getTimestamp() - $kept['startedAt'] < self::LIFETIME_SECONDS
            ? $kept['secret']
            : null;
    }

    /**
     * End the setup: its secret leaves the session
     *
     * @return void
     */
    public function finish(): void
    {
        $this->store->forget();
    }
}
