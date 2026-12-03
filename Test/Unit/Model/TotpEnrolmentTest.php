<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Unit\Model;

use Hryvinskyi\CustomerSignInTotp\Model\TotpEnrolment;
use Hryvinskyi\CustomerSignInTotp\Model\TotpFactorWriter;
use Hryvinskyi\CustomerSignInTotp\Model\TotpFactorWriterFactory;
use Hryvinskyi\CustomerSignInTotp\Model\TotpMethod;
use Hryvinskyi\CustomerSignInTotp\Test\Fixture\AuthenticatorApp;
use Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake\EnrolmentFake;
use Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake\Encryption;
use Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake\FactorFake;
use Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake\FixedClock;
use Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake\TotpFactorStoreFake;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

/**
 * Turning the authenticator app on takes one current code from the app:
 * - the right code enrols one app factor, keeps its secret only encrypted, and records the step the code matched,
 *   so that same code cannot sign in afterwards;
 * - a wrong code turns nothing on;
 * - a customer has one app: a second one is refused.
 */
class TotpEnrolmentTest extends TestCase
{
    private const CUSTOMER = 42;
    private const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    /**
     * @var FixedClock
     */
    private FixedClock $clock;

    /**
     * @var AuthenticatorApp
     */
    private AuthenticatorApp $app;

    /**
     * @var EnrolmentFake
     */
    private EnrolmentFake $engine;

    /**
     * @var TotpFactorStoreFake
     */
    private TotpFactorStoreFake $store;

    protected function setUp(): void
    {
        $this->clock = new FixedClock(new \DateTimeImmutable('2026-12-02 10:00:10', new \DateTimeZone('UTC')));
        $this->app = new AuthenticatorApp(self::SECRET);
        $this->engine = new EnrolmentFake();
        $this->store = new TotpFactorStoreFake();
    }

    public function testTheRightCodeEnrolsTheAppWithItsSecretEncryptedAndTheMatchedStepAccepted(): void
    {
        $result = $this->enrolment()->turnOn(self::CUSTOMER, self::SECRET, $this->app->codeAt($this->clock->now()));

        self::assertNotNull($result);
        $factor = $result->getFactor();
        self::assertSame(
            [[self::CUSTOMER, 'totp', 'Authenticator app']],
            array_map(
                static fn ($enrolled): array => [
                    $enrolled->getCustomerId(),
                    $enrolled->getMethodCode(),
                    $enrolled->getLabel(),
                ],
                $this->engine->factors
            )
        );
        self::assertSame(
            [$factor->getFactorId() => ['secret' => Encryption::of(self::SECRET), 'lastStep' => $this->clock->step()]],
            $this->store->rows
        );
    }

    public function testAWrongCodeTurnsNothingOn(): void
    {
        $result = $this->enrolment()->turnOn(
            self::CUSTOMER,
            self::SECRET,
            $this->app->wrongCodeAt($this->clock->now())
        );

        self::assertNull($result);
        self::assertSame([], $this->engine->factors);
        self::assertSame([], $this->store->rows);
    }

    public function testACustomerWhoHasAnAppCannotTurnOnASecond(): void
    {
        $this->engine->factors[] = new FactorFake(3, self::CUSTOMER, 'totp', 'Authenticator app');
        $enrolment = $this->enrolment();

        try {
            $enrolment->turnOn(self::CUSTOMER, self::SECRET, $this->app->codeAt($this->clock->now()));
            self::fail('A second app was turned on');
        } catch (LocalizedException) {
            self::assertCount(1, $this->engine->factors);
            self::assertSame([], $this->store->rows);
        }
    }

    /**
     * @return TotpEnrolment
     */
    private function enrolment(): TotpEnrolment
    {
        $writers = $this->createStub(TotpFactorWriterFactory::class);
        $writers->method('create')->willReturnCallback(
            fn (array $data): TotpFactorWriter => new TotpFactorWriter(
                $this->store,
                new Encryption(),
                is_string($data['secret'] ?? null) ? $data['secret'] : '',
                is_int($data['acceptedStep'] ?? null) ? $data['acceptedStep'] : -1
            )
        );

        return new TotpEnrolment(
            $this->engine,
            $this->engine,
            $this->clock->totp(),
            new TotpMethod($this->createStub(ScopeConfigInterface::class)),
            $writers
        );
    }
}
