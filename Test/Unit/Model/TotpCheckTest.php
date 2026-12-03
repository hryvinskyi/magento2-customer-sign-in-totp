<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Unit\Model;

use Hryvinskyi\CustomerSignInTotp\Model\TotpCheck;
use Hryvinskyi\CustomerSignInTotp\Test\Fixture\AuthenticatorApp;
use Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake\Encryption;
use Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake\FixedClock;
use Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake\TotpFactorStoreFake;
use PHPUnit\Framework\TestCase;

/**
 * A code from the app answers the second step once:
 * - a current code passes, and its time step becomes the last one accepted for the factor;
 * - a wrong code fails and changes nothing;
 * - a code of a step at or below the last accepted one fails, so a code that signed in once never signs in again;
 * - when a parallel request accepts the same step first, this one fails;
 * - a factor without app data, or whose secret cannot be decrypted, fails rather than throwing.
 */
class TotpCheckTest extends TestCase
{
    private const FACTOR = 7;
    private const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    /**
     * @var FixedClock
     */
    private FixedClock $clock;

    /**
     * @var AuthenticatorApp
     */
    private AuthenticatorApp $app;

    protected function setUp(): void
    {
        $this->clock = new FixedClock(new \DateTimeImmutable('2026-12-02 10:00:10', new \DateTimeZone('UTC')));
        $this->app = new AuthenticatorApp(self::SECRET);
    }

    public function testACurrentCodePassesAndItsStepBecomesTheLastAccepted(): void
    {
        $store = $this->storeWithApp(lastStep: $this->clock->step() - 5);

        self::assertTrue($this->check($store)->passes(self::FACTOR, $this->app->codeAt($this->clock->now())));
        self::assertSame($this->clock->step(), $store->rows[self::FACTOR]['lastStep']);
    }

    public function testAWrongCodeFailsAndChangesNothing(): void
    {
        $store = $this->storeWithApp(lastStep: $this->clock->step() - 5);

        self::assertFalse($this->check($store)->passes(self::FACTOR, $this->app->wrongCodeAt($this->clock->now())));
        self::assertSame($this->clock->step() - 5, $store->rows[self::FACTOR]['lastStep']);
    }

    public function testTheCodeOfTheLastAcceptedStepFails(): void
    {
        $store = $this->storeWithApp(lastStep: $this->clock->step());

        self::assertFalse($this->check($store)->passes(self::FACTOR, $this->app->codeAt($this->clock->now())));
    }

    public function testACodeWhoseStepAParallelRequestAcceptedFirstFails(): void
    {
        $store = new TotpFactorStoreFake(anotherRequestWins: true);
        $store->add(self::FACTOR, Encryption::of(self::SECRET), $this->clock->step() - 5);

        self::assertFalse($this->check($store)->passes(self::FACTOR, $this->app->codeAt($this->clock->now())));
    }

    public function testAFactorWithoutAppDataFails(): void
    {
        self::assertFalse(
            $this->check(new TotpFactorStoreFake())->passes(self::FACTOR, $this->app->codeAt($this->clock->now()))
        );
    }

    public function testASecretThatCannotBeDecryptedFails(): void
    {
        $store = new TotpFactorStoreFake();
        $store->add(self::FACTOR, 'not readable with this deployment key', $this->clock->step() - 5);

        self::assertFalse($this->check($store)->passes(self::FACTOR, $this->app->codeAt($this->clock->now())));
    }

    /**
     * @param int $lastStep
     * @return TotpFactorStoreFake
     */
    private function storeWithApp(int $lastStep): TotpFactorStoreFake
    {
        $store = new TotpFactorStoreFake();
        $store->add(self::FACTOR, Encryption::of(self::SECRET), $lastStep);

        return $store;
    }

    /**
     * @param TotpFactorStoreFake $store
     * @return TotpCheck
     */
    private function check(TotpFactorStoreFake $store): TotpCheck
    {
        return new TotpCheck($store, new Encryption(), $this->clock->totp());
    }
}
