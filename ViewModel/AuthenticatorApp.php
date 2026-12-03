<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\ViewModel;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInTotp\Model\AppAvailability;
use Hryvinskyi\CustomerSignInTotp\Model\TotpMethod;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The authenticator app's parts of the second-step page and of the Sign-in & Security page
 */
class AuthenticatorApp implements ArgumentInterface
{
    /**
     * @param TotpMethod $method
     * @param AppAvailability $availability
     * @param TimezoneInterface $timezone
     */
    public function __construct(
        private readonly TotpMethod $method,
        private readonly AppAvailability $availability,
        private readonly TimezoneInterface $timezone
    ) {
    }

    /**
     * Get the code of the app's sign-in method, which its factors carry
     *
     * @return string
     */
    public function getMethodCode(): string
    {
        return $this->method->getCode();
    }

    /**
     * Whether the app is offered on this website: its account section is shown only then
     *
     * @return bool
     */
    public function isOffered(): bool
    {
        return $this->availability->isOffered();
    }

    /**
     * Get the day the app was turned on, in the store's time zone and locale
     *
     * @param FactorInterface $factor
     * @return string
     */
    public function getOnSince(FactorInterface $factor): string
    {
        return $this->timezone->formatDateTime(
            $factor->getCreatedAt(),
            \IntlDateFormatter::MEDIUM,
            \IntlDateFormatter::NONE
        );
    }
}
