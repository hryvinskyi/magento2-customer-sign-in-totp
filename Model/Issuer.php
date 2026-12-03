<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The name an authenticator app shows above the store's codes, for the store view of the request
 *
 * The configured issuer when there is one, else the store's name from its store information, else the host of the
 * store's address. A value of only spaces counts as none.
 */
class Issuer
{
    private const ISSUER = 'customer_sign_in/totp/issuer';
    private const STORE_NAME = 'general/store_information/name';

    /**
     * @param ScopeConfigInterface $config
     * @param UrlInterface $urls
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly UrlInterface $urls
    ) {
    }

    /**
     * Get the issuer name
     *
     * @return string
     */
    public function name(): string
    {
        foreach ([self::ISSUER, self::STORE_NAME] as $path) {
            $value = $this->config->getValue($path, ScopeInterface::SCOPE_STORE);
            $value = is_string($value) ? trim($value) : '';
            if ($value !== '') {
                return $value;
            }
        }

        return preg_match('#^[a-z][a-z0-9+.-]*://([^/:?\#]+)#i', $this->urls->getBaseUrl(), $match) === 1
            ? $match[1]
            : '';
    }
}
