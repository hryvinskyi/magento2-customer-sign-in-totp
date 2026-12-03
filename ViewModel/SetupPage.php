<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\ViewModel;

use Hryvinskyi\CustomerSignInTotp\Model\QrMarkup;
use Hryvinskyi\CustomerSignInTotp\Model\Setup\ProvisioningUri;
use Hryvinskyi\CustomerSignInTotp\Model\Setup\TotpSetup;
use Hryvinskyi\CustomerSignInTotp\Model\SignedInCustomer;
use Hryvinskyi\Totp\Api\ProvisioningQrInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The setup under way of the signed-in customer's authenticator app, for the setup page
 *
 * The page prints the customer's secret, so it is never stored by the full-page cache.
 */
class SetupPage implements ArgumentInterface
{
    /**
     * @param SignedInCustomer $customer
     * @param TotpSetup $setup
     * @param ProvisioningUri $uri
     * @param ProvisioningQrInterface $qr
     * @param QrMarkup $markup
     */
    public function __construct(
        private readonly SignedInCustomer $customer,
        private readonly TotpSetup $setup,
        private readonly ProvisioningUri $uri,
        private readonly ProvisioningQrInterface $qr,
        private readonly QrMarkup $markup
    ) {
    }

    /**
     * Get the QR code an app scans, as an inline SVG element
     *
     * @return string Empty when no setup is under way
     * @throws LocalizedException
     */
    public function getQrSvg(): string
    {
        $customerId = $this->customer->getId();
        $secret = $customerId === null ? null : $this->setup->secretFor($customerId);
        if ($customerId === null || $secret === null) {
            return '';
        }

        return $this->markup->inline($this->qr->svg($this->uri->forCustomer($customerId, $secret)));
    }

    /**
     * Get the secret for typing into an app that cannot scan, in groups of four characters
     *
     * @return string Empty when no setup is under way
     */
    public function getSecretInGroups(): string
    {
        $customerId = $this->customer->getId();
        $secret = $customerId === null ? null : $this->setup->secretFor($customerId);

        return $secret === null ? '' : implode(' ', str_split($secret, 4));
    }
}
