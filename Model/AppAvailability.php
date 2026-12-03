<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model;

use Magento\Store\Model\StoreManagerInterface;

/**
 * Whether the authenticator app is offered on the website the request runs on
 */
class AppAvailability
{
    /**
     * @param TotpMethod $method
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly TotpMethod $method,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * Whether customers of this website can set up the app
     *
     * @return bool
     */
    public function isOffered(): bool
    {
        return $this->method->isEnabled((int)$this->storeManager->getStore()->getWebsiteId());
    }
}
