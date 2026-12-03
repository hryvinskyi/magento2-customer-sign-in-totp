<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Controller\Totp;

use Hryvinskyi\CustomerSignInFrontend\Model\StepUpResponderInterface;
use Hryvinskyi\CustomerSignInTotp\Model\AppAvailability;
use Hryvinskyi\CustomerSignInTotp\Model\Setup\TotpSetup;
use Hryvinskyi\CustomerSignInTotp\Model\SignedInCustomer;
use Hryvinskyi\CustomerSignInTotp\Model\TotpEnrolment;
use Hryvinskyi\CustomerSignInTotp\Model\TotpNotices;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\View\Result\PageFactory;

/**
 * The page that sets up the authenticator app: its QR code, the secret to type instead, and the code to confirm
 *
 * Only after a recent sign-in. A website where the app is switched off, and a customer who has one already, go back
 * to the Sign-in & Security page with a message.
 */
class Setup implements HttpGetActionInterface
{
    private const SECURITY_PAGE = 'customersignin/security';

    /**
     * @param StepUpResponderInterface $stepUp
     * @param SignedInCustomer $customer
     * @param AppAvailability $availability
     * @param TotpEnrolment $enrolment
     * @param TotpSetup $setup
     * @param PageFactory $pages
     * @param RedirectFactory $redirects
     * @param ManagerInterface $messages
     * @param TotpNotices $notices
     */
    public function __construct(
        private readonly StepUpResponderInterface $stepUp,
        private readonly SignedInCustomer $customer,
        private readonly AppAvailability $availability,
        private readonly TotpEnrolment $enrolment,
        private readonly TotpSetup $setup,
        private readonly PageFactory $pages,
        private readonly RedirectFactory $redirects,
        private readonly ManagerInterface $messages,
        private readonly TotpNotices $notices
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
        if (!$this->availability->isOffered()) {
            $this->messages->addErrorMessage((string)$this->notices->notAvailable());

            return $this->redirects->create()->setPath(self::SECURITY_PAGE);
        }
        if ($this->enrolment->hasApp($customerId)) {
            $this->messages->addNoticeMessage((string)$this->notices->turnedOn());

            return $this->redirects->create()->setPath(self::SECURITY_PAGE);
        }
        $this->setup->begin($customerId);

        return $this->pages->create();
    }
}
