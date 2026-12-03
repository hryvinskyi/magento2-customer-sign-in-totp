<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model;

use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The authenticator app: a time-based code from any app that reads the standard QR code
 *
 * It answers a second step, and having it makes a second step due for every later sign-in of its customer. It
 * cannot sign in alone. It is switched on per website, and on unless configured otherwise.
 */
class TotpMethod implements SignInMethodInterface
{
    public const CODE = 'totp';

    private const ENABLED = 'customer_sign_in/totp/enabled';

    /**
     * @param ScopeConfigInterface $config
     */
    public function __construct(private readonly ScopeConfigInterface $config)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string)__('Authenticator app');
    }

    /**
     * @inheritDoc
     */
    public function getRoles(): array
    {
        return [SignInRole::Verification, SignInRole::Enforcement];
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return $this->config->isSetFlag(self::ENABLED, ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }
}
