<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Unit\Model\Setup;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignInTotp\Model\Setup\TotpSetup;
use Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake\SetupSecretStoreFake;
use Hryvinskyi\Totp\Api\TotpInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The secret an app is being set up with lives ten minutes, for the customer it was made for:
 * - within that time the setup page shows the same secret again, so a QR code already scanned keeps working after
 *   a wrong code or a reload;
 * - from the tenth minute on, and for anyone else, it is gone and a new one is made.
 */
class TotpSetupTest extends TestCase
{
    private const NOW = 1_800_000_000;
    private const CUSTOMER = 42;
    private const KEPT = 'KEPTSECRETKEPTSECRETKEPTSECRET23';
    private const NEW = 'NEWSECRETNEWSECRETNEWSECRETNEW23';

    /**
     * @return array<string, array{array{customerId: int, secret: string, startedAt: int}|null, string|null}>
     */
    public static function keptSecrets(): array
    {
        return [
            'one second before ten minutes have passed: still the setup' => [
                ['customerId' => self::CUSTOMER, 'secret' => self::KEPT, 'startedAt' => self::NOW - 599],
                self::KEPT,
            ],
            'ten minutes after it began: gone' => [
                ['customerId' => self::CUSTOMER, 'secret' => self::KEPT, 'startedAt' => self::NOW - 600],
                null,
            ],
            'made for another customer of the same browser: not theirs' => [
                ['customerId' => self::CUSTOMER + 1, 'secret' => self::KEPT, 'startedAt' => self::NOW - 1],
                null,
            ],
            'no setup begun' => [null, null],
        ];
    }

    /**
     * @param array{customerId: int, secret: string, startedAt: int}|null $kept
     * @param string|null $expected
     */
    #[DataProvider('keptSecrets')]
    public function testTheSecretOfASetupCountsForItsCustomerForTenMinutes(?array $kept, ?string $expected): void
    {
        $store = new SetupSecretStoreFake($kept);

        self::assertSame($expected, $this->setupOver($store)->secretFor(self::CUSTOMER));
    }

    public function testBeginningAgainWithinTheTimeShowsTheSameSecret(): void
    {
        $kept = ['customerId' => self::CUSTOMER, 'secret' => self::KEPT, 'startedAt' => self::NOW - 120];
        $store = new SetupSecretStoreFake($kept);

        self::assertSame(self::KEPT, $this->setupOver($store)->begin(self::CUSTOMER));
        self::assertSame($kept, $store->current(), 'The setup keeps its first moment, so reloading never extends it');
    }

    public function testBeginningAfterTheTimeMakesAndKeepsANewSecret(): void
    {
        $store = new SetupSecretStoreFake(
            ['customerId' => self::CUSTOMER, 'secret' => self::KEPT, 'startedAt' => self::NOW - 600]
        );

        self::assertSame(self::NEW, $this->setupOver($store)->begin(self::CUSTOMER));
        self::assertSame(
            ['customerId' => self::CUSTOMER, 'secret' => self::NEW, 'startedAt' => self::NOW],
            $store->current()
        );
    }

    public function testFinishingForgetsTheSecret(): void
    {
        $store = new SetupSecretStoreFake(
            ['customerId' => self::CUSTOMER, 'secret' => self::KEPT, 'startedAt' => self::NOW - 1]
        );

        $this->setupOver($store)->finish();

        self::assertNull($store->current());
    }

    /**
     * @param SetupSecretStoreFake $store
     * @return TotpSetup
     */
    private function setupOver(SetupSecretStoreFake $store): TotpSetup
    {
        $totp = $this->createStub(TotpInterface::class);
        $totp->method('generateSecret')->willReturn(self::NEW);
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('@' . self::NOW));

        return new TotpSetup($store, $totp, $clock);
    }
}
