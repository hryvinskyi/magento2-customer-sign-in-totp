<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Fixture;

use ParagonIE\ConstantTime\Base32;

/**
 * The customer's phone: the codes any authenticator app shows for a shared secret, RFC 6238 with HMAC-SHA1,
 * 6 digits and 30-second steps
 *
 * Written here from the RFC rather than taken from the code under test, as an app on a phone computes them.
 */
class AuthenticatorApp
{
    /**
     * @param string $secret The Base32 secret the customer typed or scanned; spaces are ignored
     */
    public function __construct(private readonly string $secret)
    {
    }

    /**
     * The code the app shows at a moment
     *
     * @param \DateTimeImmutable $at
     * @return string
     */
    public function codeAt(\DateTimeImmutable $at): string
    {
        $key = Base32::decodeUpper(str_replace(' ', '', $this->secret));
        $hmac = hash_hmac('sha1', pack('J', intdiv($at->getTimestamp(), 30)), $key, true);
        $offset = ord($hmac[19]) & 0x0f;
        $value = ((ord($hmac[$offset]) & 0x7f) << 24)
            | (ord($hmac[$offset + 1]) << 16)
            | (ord($hmac[$offset + 2]) << 8)
            | ord($hmac[$offset + 3]);

        return str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * A 6-digit code the app shows at none of the moments a check at $at accepts: that step and one either side
     *
     * @param \DateTimeImmutable $at
     * @return string
     */
    public function wrongCodeAt(\DateTimeImmutable $at): string
    {
        $accepted = [
            $this->codeAt($at->modify('-30 seconds')),
            $this->codeAt($at),
            $this->codeAt($at->modify('+30 seconds')),
        ];
        $candidate = 0;
        while (in_array(sprintf('%06d', $candidate), $accepted, true)) {
            $candidate++;
        }

        return sprintf('%06d', $candidate);
    }
}
