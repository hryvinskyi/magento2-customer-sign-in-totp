<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Unit\Fake;

use Magento\Framework\Encryption\EncryptorInterface;

/**
 * A reversible stand-in for the deployment's encryption
 *
 * A value it did not encrypt decrypts to an empty string, as the platform's does for data it cannot read. Hashing is
 * not used by the code under test.
 */
class Encryption implements EncryptorInterface
{
    private const MARK = 'encrypted:';

    /**
     * The value as this stand-in encrypts it
     *
     * @param string $value
     * @return string
     */
    public static function of(string $value): string
    {
        return self::MARK . strrev($value);
    }

    /**
     * @inheritDoc
     */
    public function encrypt($data)
    {
        return self::of((string)$data);
    }

    /**
     * @inheritDoc
     */
    public function decrypt($data)
    {
        $data = (string)$data;

        return str_starts_with($data, self::MARK) ? strrev(substr($data, strlen(self::MARK))) : '';
    }

    /**
     * @inheritDoc
     */
    public function getHash($password, $salt = false)
    {
        throw new \LogicException('Not used by the code under test.');
    }

    /**
     * @inheritDoc
     */
    public function hash($data)
    {
        throw new \LogicException('Not used by the code under test.');
    }

    /**
     * @inheritDoc
     */
    public function validateHash($password, $hash)
    {
        throw new \LogicException('Not used by the code under test.');
    }

    /**
     * @inheritDoc
     */
    public function isValidHash($password, $hash)
    {
        throw new \LogicException('Not used by the code under test.');
    }

    /**
     * @inheritDoc
     */
    public function validateHashVersion($hash, $validateCount = false)
    {
        throw new \LogicException('Not used by the code under test.');
    }

    /**
     * @inheritDoc
     */
    public function validateKey($key)
    {
        throw new \LogicException('Not used by the code under test.');
    }
}
