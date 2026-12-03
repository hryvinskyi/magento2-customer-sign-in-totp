<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Unit\Model;

use Hryvinskyi\CustomerSignInTotp\Model\QrMarkup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The QR code is printed into the page as it is drawn, so only SVG markup is printed, without the XML declaration
 * that may only open a document; anything else prints nothing
 */
class QrMarkupTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function drawings(): array
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"><rect/></svg>';

        return [
            'an XML declaration before the drawing is dropped' => [
                "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n" . $svg . "\n",
                $svg,
            ],
            'a bare drawing is printed as it is' => [$svg, $svg],
            'markup that is not a drawing prints nothing' => ['<script>alert(1)</script>' . $svg, ''],
        ];
    }

    #[DataProvider('drawings')]
    public function testOnlyTheSvgDrawingIsPrintedInline(string $drawn, string $printed): void
    {
        self::assertSame($printed, (new QrMarkup())->inline($drawn));
    }
}
