<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model;

use Magento\Framework\Phrase;

/**
 * The sentences the authenticator app's pages tell a customer, each translated
 */
class TotpNotices
{
    /**
     * That the code typed while turning the app on is not one the app shows now
     *
     * @return Phrase
     */
    public function wrongSetupCode(): Phrase
    {
        return __('That code is not right. Check the time on your phone and try again.');
    }

    /**
     * That the setup took longer than it may and starts over
     *
     * @return Phrase
     */
    public function setupExpired(): Phrase
    {
        return __('Setting up took too long. Scan the new QR code and enter the code it shows.');
    }

    /**
     * That the app is on: once turned on, and to a customer who opens the setup with an app on already
     *
     * @return Phrase
     */
    public function turnedOn(): Phrase
    {
        return __('Authenticator app is on.');
    }

    /**
     * That the app is switched off for this website
     *
     * @return Phrase
     */
    public function notAvailable(): Phrase
    {
        return __('The authenticator app is not available.');
    }

    /**
     * That the second-step form was sent without a code
     *
     * @return Phrase
     */
    public function enterCode(): Phrase
    {
        return __('Enter the code from your authenticator app.');
    }
}
