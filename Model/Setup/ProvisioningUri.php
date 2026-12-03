<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model\Setup;

use Hryvinskyi\CustomerSignInTotp\Model\Issuer;
use Hryvinskyi\Totp\Api\TotpInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The address an authenticator app scans to add the store's codes: the store as issuer, the customer's e-mail
 * address as the account
 */
class ProvisioningUri
{
    /**
     * @param TotpInterface $totp
     * @param Issuer $issuer
     * @param CustomerRepositoryInterface $customers
     */
    public function __construct(
        private readonly TotpInterface $totp,
        private readonly Issuer $issuer,
        private readonly CustomerRepositoryInterface $customers
    ) {
    }

    /**
     * Get the provisioning URI of a customer's secret
     *
     * @param int $customerId
     * @param string $secret
     * @return string
     * @throws NoSuchEntityException When the customer does not exist
     * @throws LocalizedException
     */
    public function forCustomer(int $customerId, string $secret): string
    {
        return $this->totp->provisioningUri(
            $secret,
            $this->issuer->name(),
            (string)$this->customers->getById($customerId)->getEmail()
        );
    }
}
