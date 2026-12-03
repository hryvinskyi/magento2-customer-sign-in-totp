<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Controller\Totp;

use Hryvinskyi\CustomerSignInFrontend\Model\NewRecoveryCodesFlashInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\RefusalMessagesInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\StepUpResponderInterface;
use Hryvinskyi\CustomerSignInTotp\Model\Setup\TotpSetup;
use Hryvinskyi\CustomerSignInTotp\Model\SignedInCustomer;
use Hryvinskyi\CustomerSignInTotp\Model\TotpEnrolment;
use Hryvinskyi\CustomerSignInTotp\Model\TotpNotices;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;

/**
 * Turns the authenticator app on with the code it shows for the secret of the setup under way
 *
 * Only after a recent sign-in. A wrong code, or a setup whose time is up, goes back to the setup page and turns
 * nothing on. Once on, the recovery codes created with it are shown once on the Sign-in & Security page.
 */
class Confirm implements HttpPostActionInterface
{
    private const SETUP_PAGE = 'customersignin/totp/setup';
    private const SECURITY_PAGE = 'customersignin/security';

    /**
     * @param RequestInterface $request
     * @param StepUpResponderInterface $stepUp
     * @param SignedInCustomer $customer
     * @param TotpSetup $setup
     * @param TotpEnrolment $enrolment
     * @param NewRecoveryCodesFlashInterface $newCodes
     * @param RedirectFactory $redirects
     * @param ManagerInterface $messages
     * @param TotpNotices $notices
     * @param RefusalMessagesInterface $refusals
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly StepUpResponderInterface $stepUp,
        private readonly SignedInCustomer $customer,
        private readonly TotpSetup $setup,
        private readonly TotpEnrolment $enrolment,
        private readonly NewRecoveryCodesFlashInterface $newCodes,
        private readonly RedirectFactory $redirects,
        private readonly ManagerInterface $messages,
        private readonly TotpNotices $notices,
        private readonly RefusalMessagesInterface $refusals
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $stepUp = $this->stepUp->respond();
        if ($stepUp !== null) {
            return $stepUp;
        }
        $customerId = $this->customer->getId();
        if ($customerId === null) {
            return $this->redirects->create()->setPath(self::SECURITY_PAGE);
        }
        $secret = $this->setup->secretFor($customerId);
        if ($secret === null) {
            $this->messages->addErrorMessage((string)$this->notices->setupExpired());

            return $this->redirects->create()->setPath(self::SETUP_PAGE);
        }

        return $this->turnOn($customerId, $secret);
    }

    /**
     * Turn the app on with the typed code and say how it went
     *
     * @param int $customerId
     * @param string $secret
     * @return ResultInterface
     */
    private function turnOn(int $customerId, string $secret): ResultInterface
    {
        $code = $this->request->getParam('code');
        try {
            $result = $this->enrolment->turnOn($customerId, $secret, is_string($code) ? $code : '');
        } catch (LocalizedException $failure) {
            $this->refusals->show($failure);

            return $this->redirects->create()->setPath(self::SECURITY_PAGE);
        }
        if ($result === null) {
            $this->messages->addErrorMessage((string)$this->notices->wrongSetupCode());

            return $this->redirects->create()->setPath(self::SETUP_PAGE);
        }
        $this->setup->finish();
        $this->newCodes->put($result->getRecoveryCodes() ?? []);
        $this->messages->addSuccessMessage((string)$this->notices->turnedOn());

        return $this->redirects->create()->setPath(self::SECURITY_PAGE);
    }
}
