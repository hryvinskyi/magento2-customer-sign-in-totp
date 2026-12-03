<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model;

use Hryvinskyi\Totp\Api\TotpInterface;
use Magento\Framework\Encryption\EncryptorInterface;

/**
 * Checks a code from the app against an app factor, accepting each time step once
 *
 * A code passes when it is one the app shows now or one step either side, its step is later than the last one
 * accepted for the factor, and this request is the one that records that step: of two requests with the same code,
 * one passes. A factor without app data, or whose secret the deployment key cannot decrypt, fails like a wrong code.
 */
class TotpCheck
{
    /**
     * @param TotpFactorStoreInterface $store
     * @param EncryptorInterface $encryptor
     * @param TotpInterface $totp
     */
    public function __construct(
        private readonly TotpFactorStoreInterface $store,
        private readonly EncryptorInterface $encryptor,
        private readonly TotpInterface $totp
    ) {
    }

    /**
     * Whether the code answers the factor now
     *
     * @param int $factorId
     * @param string $code
     * @return bool
     */
    public function passes(int $factorId, string $code): bool
    {
        $data = $this->store->find($factorId);
        if ($data === null) {
            return false;
        }
        $secret = $this->encryptor->decrypt($data['secret']);
        if ($secret === '') {
            return false;
        }
        $step = $this->totp->verify($secret, $code, $data['lastStep']);

        return $step !== null && $this->store->acceptStep($factorId, $step);
    }
}
