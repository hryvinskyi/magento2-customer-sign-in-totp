<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Magento\Framework\Encryption\EncryptorInterface;

/**
 * Stores a new app factor's secret, encrypted with the deployment key, and the step of the code that confirmed it
 *
 * One writer serves one enrolment; it comes from its generated factory with the secret and the step.
 */
class TotpFactorWriter implements FactorDataWriterInterface
{
    /**
     * @param TotpFactorStoreInterface $store
     * @param EncryptorInterface $encryptor
     * @param string $secret The Base32 secret the app was set up with
     * @param int $acceptedStep The time step the confirming code matched
     */
    public function __construct(
        private readonly TotpFactorStoreInterface $store,
        private readonly EncryptorInterface $encryptor,
        private readonly string $secret,
        private readonly int $acceptedStep
    ) {
    }

    /**
     * @inheritDoc
     */
    public function write(FactorInterface $factor): void
    {
        $this->store->add($factor->getFactorId(), $this->encryptor->encrypt($this->secret), $this->acceptedStep);
    }
}
