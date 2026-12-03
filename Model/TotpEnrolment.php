<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Model;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\EnrolmentResultInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\Totp\Api\TotpInterface;

/**
 * Turns a customer's authenticator app on with one current code from the app
 *
 * A customer has at most one app. The step the confirming code matched is stored as the last one accepted, so that
 * code cannot also finish a sign-in afterwards.
 */
class TotpEnrolment
{
    /**
     * @param CustomerFactorsInterface $factors
     * @param FactorEnrolmentInterface $enrolment
     * @param TotpInterface $totp
     * @param TotpMethod $method
     * @param TotpFactorWriterFactory $writers
     */
    public function __construct(
        private readonly CustomerFactorsInterface $factors,
        private readonly FactorEnrolmentInterface $enrolment,
        private readonly TotpInterface $totp,
        private readonly TotpMethod $method,
        private readonly TotpFactorWriterFactory $writers
    ) {
    }

    /**
     * Turn the app on when the code is one the app shows now for the secret
     *
     * @param int $customerId
     * @param string $secret The secret the app was set up with
     * @param string $code The code the customer typed
     * @return EnrolmentResultInterface|null Null when the code is not right; nothing is turned on then
     * @throws SignInRefusedException When the customer has an app already, or the engine refuses the enrolment
     */
    public function turnOn(int $customerId, string $secret, string $code): ?EnrolmentResultInterface
    {
        if ($this->hasApp($customerId)) {
            throw new SignInRefusedException(__('You already use an authenticator app.'));
        }
        $step = $this->totp->verify($secret, $code, null);
        if ($step === null) {
            return null;
        }

        return $this->enrolment->enrol(
            $customerId,
            $this->method->getCode(),
            $this->method->getLabel(),
            $this->writers->create(['secret' => $secret, 'acceptedStep' => $step])
        );
    }

    /**
     * Whether the customer has turned an app on
     *
     * @param int $customerId
     * @return bool
     */
    public function hasApp(int $customerId): bool
    {
        foreach ($this->factors->listFor($customerId) as $factor) {
            if ($this->isApp($factor)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a factor is an app
     *
     * @param FactorInterface $factor
     * @return bool
     */
    private function isApp(FactorInterface $factor): bool
    {
        return $factor->getMethodCode() === $this->method->getCode();
    }
}
