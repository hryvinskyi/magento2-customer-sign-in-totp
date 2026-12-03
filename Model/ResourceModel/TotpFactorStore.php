<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model\ResourceModel;

use Hryvinskyi\CustomerSignInTotp\Model\TotpFactorStoreInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * Keeps the app data as rows of its table, one per factor
 *
 * The row goes with its factor: a foreign key deletes it when the factor, or the customer, is deleted. A step is
 * accepted by one conditional update, so the database decides which of two parallel requests wins.
 */
class TotpFactorStore implements TotpFactorStoreInterface
{
    public const TABLE = 'hryvinskyi_customer_sign_in_totp';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function add(int $factorId, string $encryptedSecret, int $lastStep): void
    {
        $this->resource->getConnection()->insert($this->table(), [
            'factor_id' => $factorId,
            'secret' => $encryptedSecret,
            'last_step' => $lastStep,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function find(int $factorId): ?array
    {
        $connection = $this->resource->getConnection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->table(), ['secret', 'last_step'])
                ->where('factor_id = ?', $factorId)
        );
        if (!is_array($row) || !is_string($row['secret'] ?? null)) {
            return null;
        }
        $lastStep = $row['last_step'] ?? null;

        return ['secret' => $row['secret'], 'lastStep' => is_numeric($lastStep) ? (int)$lastStep : null];
    }

    /**
     * @inheritDoc
     */
    public function acceptStep(int $factorId, int $step): bool
    {
        return $this->resource->getConnection()->update(
            $this->table(),
            ['last_step' => $step],
            ['factor_id = ?' => $factorId, '(last_step IS NULL OR last_step < ?)' => $step]
        ) === 1;
    }

    /**
     * The table's name with the installation's prefix
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE);
    }
}
