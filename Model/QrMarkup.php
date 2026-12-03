<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model;

/**
 * Makes a QR code's SVG document printable inside an HTML page
 *
 * The page prints the drawing as markup, so it must be SVG and nothing else. An XML declaration may only open a
 * document, never stand inside one, so it is dropped.
 */
class QrMarkup
{
    /**
     * Get the drawing as an inline SVG element
     *
     * @param string $document The QR code as drawn
     * @return string The `<svg>` element, or an empty string when the drawing is not SVG
     */
    public function inline(string $document): string
    {
        $markup = trim($document);
        if (str_starts_with($markup, '<?xml')) {
            $end = strpos($markup, '?>');
            $markup = $end === false ? '' : ltrim(substr($markup, $end + 2));
        }

        return str_starts_with($markup, '<svg') ? $markup : '';
    }
}
