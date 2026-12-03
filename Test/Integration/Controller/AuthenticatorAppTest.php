<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\NewRecoveryCodesFlashInterface;
use Hryvinskyi\CustomerSignInTotp\Model\Setup\TotpSetup;
use Hryvinskyi\CustomerSignInTotp\Test\Fixture\AuthenticatorApp;
use Hryvinskyi\CustomerSignInTotp\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInTotp\Test\Integration\Fixture\StorefrontTestCase;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * The authenticator app on the storefront:
 * - a customer who signed in recently turns it on from a page the full-page cache never stores, by scanning its QR
 *   code and entering a current code; a wrong code leaves it off and the same QR code still works; once on, the app
 *   is listed and the recovery codes are shown once;
 * - each test renders at most one page: the test application shares one layout object between the requests of a
 *   test, so a second page would be built on top of the first one's layout, which no real request ever is;
 * - a right password of a customer with the app leads to the second-step page, where a current app code signs them
 *   in; the same code in a later sign-in within its time step is refused;
 * - a form sent without a code uses no entry, and five wrong codes send the customer back to sign in;
 * - an app switched off for the website cannot be set up, but a customer who has one is still asked for it and it
 *   still signs them in.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class AuthenticatorAppTest extends StorefrontTestCase
{
    private const SETUP = 'customersignin/totp/setup';
    private const CONFIRM = 'customersignin/totp/confirm';
    private const VERIFY = 'customersignin/totp/verify';
    private const SECRET = '#<code class="customer-signin-totp-secret">([A-Z2-7 ]+)</code>#';

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testARecentlySignedInCustomerTurnsTheAppOnWithACurrentCodeAndAWrongCodeLeavesItOff(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->signInWithPassword(Container::fixtureEmail('customer'));
        $this->nextRequest();

        $this->get(self::SETUP);

        $this->assertNotStoredByThePageCache();
        self::assertStringContainsString('<svg', $this->body(), 'The QR code is drawn into the page');
        self::assertStringNotContainsString('<?xml', $this->body());
        $app = new AuthenticatorApp($this->shownSecret());

        $this->nextRequest();
        $this->post(self::CONFIRM, ['code' => $app->wrongCodeAt($this->now())]);

        self::assertStringContainsString(self::SETUP, $this->location());
        self::assertSame(
            ['That code is not right. Check the time on your phone and try again.'],
            $this->messages('error')
        );
        self::assertSame([], $this->factorsOf($customerId, 'totp'), 'A wrong code leaves the app off');

        $this->nextRequest();
        $this->post(self::CONFIRM, ['code' => $app->codeAt($this->now())]);

        self::assertStringContainsString('customersignin/security', $this->location());
        self::assertSame(['Authenticator app is on.'], $this->messages('success'));
        self::assertCount(1, $this->factorsOf($customerId, 'totp'), 'The QR code scanned before still works');
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAnAppJustTurnedOnIsListedAsOnWithTheRecoveryCodesShownOnce(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->signInWithPassword(Container::fixtureEmail('customer'));
        $this->nextRequest();
        $app = new AuthenticatorApp(Container::get(TotpSetup::class)->begin($customerId));
        $this->post(self::CONFIRM, ['code' => $app->codeAt($this->now())]);
        $this->nextRequest();

        $this->get('customersignin/security');

        self::assertStringContainsString('On since', $this->body(), 'The app is listed as on');
        preg_match_all(self::RECOVERY_CODE, $this->body(), $shown);
        self::assertCount(10, array_unique($shown[0]));
        self::assertSame(
            [],
            Container::get(NewRecoveryCodesFlashInterface::class)->take(),
            'The recovery codes are not kept for a second view'
        );
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testACurrentAppCodeFinishesThePasswordSignInAndTheSameCodeIsRefusedInTheNextSignIn(): void
    {
        $customerId = Container::fixtureId('customer');
        $email = Container::fixtureEmail('customer');
        [$app, $factorId] = $this->turnOnApp($customerId);

        $this->signInWithPassword($email);

        self::assertStringContainsString('customersignin/verify', $this->location());
        self::assertNull($this->signedInCustomerId(), 'A right password alone opens no session');

        $this->nextRequest();
        $this->get('customersignin/verify');

        self::assertStringContainsString(self::VERIFY, $this->body(), 'The second-step page asks for the app code');

        $this->nextRequest();
        $this->post(self::VERIFY, ['factor_id' => (string)$factorId, 'code' => $app->codeAt($this->now())]);

        self::assertSame($customerId, $this->signedInCustomerId());

        $this->session()->logout();
        $this->nextRequest();
        $this->signInWithPassword($email);
        $this->nextRequest();
        $this->post(self::VERIFY, ['factor_id' => (string)$factorId, 'code' => $app->codeAt($this->now())]);

        self::assertNull($this->signedInCustomerId(), 'A code that signed in once is refused within its time step');
        self::assertSame(['That did not work. Try again.'], $this->messages('error'));
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAnEmptyCodeUsesNoEntryAndFiveWrongCodesSendTheCustomerBackToSignIn(): void
    {
        [$app, $factorId] = $this->turnOnApp(Container::fixtureId('customer'));
        $this->signInWithPassword(Container::fixtureEmail('customer'));
        $this->nextRequest();

        $this->post(self::VERIFY, ['factor_id' => (string)$factorId, 'code' => ' ']);

        self::assertSame(['Enter the code from your authenticator app.'], $this->messages('error'));

        for ($entry = 1; $entry <= 4; $entry++) {
            $this->nextRequest();
            $this->post(self::VERIFY, ['factor_id' => (string)$factorId, 'code' => $app->wrongCodeAt($this->now())]);
        }

        self::assertStringContainsString('customersignin/verify', $this->location(), 'One entry is still left');

        $this->nextRequest();
        $this->post(self::VERIFY, ['factor_id' => (string)$factorId, 'code' => $app->wrongCodeAt($this->now())]);

        self::assertStringContainsString('customer/account/login', $this->location());
        self::assertNull(Container::get(SignInFlowInterface::class)->pending(), 'The password is needed again');
        self::assertNull($this->signedInCustomerId());
    }

    #[
        Config('customer_sign_in/totp/enabled', 0, ScopeInterface::SCOPE_WEBSITE, 'base'),
        DataFixture(CustomerFixture::class, as: 'newcomer'),
        DataFixture(CustomerFixture::class, as: 'owner')
    ]
    public function testASwitchedOffAppCannotBeSetUpButAnExistingOneStillAnswersTheSecondStep(): void
    {
        $ownerId = Container::fixtureId('owner');
        [$app, $factorId] = $this->whileTheAppIsOn(fn (): array => $this->turnOnApp($ownerId));

        $this->signInWithPassword(Container::fixtureEmail('newcomer'));
        $this->nextRequest();
        $this->get(self::SETUP);

        self::assertStringContainsString('customersignin/security', $this->location());
        self::assertSame(['The authenticator app is not available.'], $this->messages('error'));

        $this->session()->logout();
        $this->nextRequest();
        $this->signInWithPassword(Container::fixtureEmail('owner'));
        $this->nextRequest();
        $this->get('customersignin/verify');

        self::assertStringContainsString(self::VERIFY, $this->body(), 'The owner is still asked for the app code');

        $this->nextRequest();
        $this->post(self::VERIFY, ['factor_id' => (string)$factorId, 'code' => $app->codeAt($this->now())]);

        self::assertSame($ownerId, $this->signedInCustomerId());
    }

    /**
     * The secret the setup page shows for typing into the app, without its spaces
     *
     * @return string
     */
    private function shownSecret(): string
    {
        $secret = preg_match(self::SECRET, $this->body(), $match) === 1 ? str_replace(' ', '', $match[1]) : '';
        self::assertNotSame('', $secret, 'The page shows the secret');

        return $secret;
    }

    /**
     * Run something while the app is switched on for the website, then switch it off again
     *
     * @template T
     * @param callable(): T $action
     * @return T
     */
    private function whileTheAppIsOn(callable $action): mixed
    {
        $config = Container::get(MutableScopeConfigInterface::class);
        $config->setValue('customer_sign_in/totp/enabled', '1', ScopeInterface::SCOPE_WEBSITE, 'base');
        try {
            return $action();
        } finally {
            $config->setValue('customer_sign_in/totp/enabled', '0', ScopeInterface::SCOPE_WEBSITE, 'base');
        }
    }
}
