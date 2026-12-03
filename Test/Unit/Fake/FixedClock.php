<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\Totp\Model\RandomBytesInterface;
use Hryvinskyi\Totp\Model\Totp;

/**
 * A clock that always tells one moment, and the authenticator-app codes as the store checks them at that moment
 */
class FixedClock implements UtcClockInterface
{
    /**
     * @param \DateTimeImmutable $now
     */
    public function __construct(private readonly \DateTimeImmutable $now)
    {
    }

    /**
     * @inheritDoc
     */
    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }

    /**
     * The time step of the moment
     *
     * @return int
     */
    public function step(): int
    {
        return intdiv($this->now->getTimestamp(), 30);
    }

    /**
     * The code checker of the time-based codes block, at this moment
     *
     * @return Totp
     */
    public function totp(): Totp
    {
        return new Totp($this, new class implements RandomBytesInterface {
            /**
             * @inheritDoc
             */
            public function bytes(int $length): string
            {
                return str_repeat("\0", $length);
            }
        });
    }
}
