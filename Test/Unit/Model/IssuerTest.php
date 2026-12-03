<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Unit\Model;

use Hryvinskyi\CustomerSignInTotp\Model\Issuer;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The name an authenticator app shows above the store's codes: the configured issuer, else the store's name, else
 * the store's host; a value of only spaces counts as none
 */
class IssuerTest extends TestCase
{
    /**
     * @return array<string, array{string|null, string|null, string}>
     */
    public static function names(): array
    {
        return [
            'the configured issuer comes first' => ['Ann’s Shop', 'Main Store', 'Ann’s Shop'],
            'without one, the store name' => ['   ', 'Main Store', 'Main Store'],
            'without either, the host of the store' => [null, ' ', 'shop.example.com'],
        ];
    }

    #[DataProvider('names')]
    public function testTheIssuerFallsBackFromTheConfiguredNameToTheStoreNameToTheHost(
        ?string $configured,
        ?string $storeName,
        string $expected
    ): void {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturnMap([
            ['customer_sign_in/totp/issuer', 'store', null, $configured],
            ['general/store_information/name', 'store', null, $storeName],
        ]);
        $urls = $this->createStub(UrlInterface::class);
        $urls->method('getBaseUrl')->willReturn('https://shop.example.com/en/');

        self::assertSame($expected, (new Issuer($config, $urls))->name());
    }
}
