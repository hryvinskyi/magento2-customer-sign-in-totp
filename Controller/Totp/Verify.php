<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Controller\Totp;

use Hryvinskyi\CustomerSignInApi\Api\VerificationGateInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\OutcomeResponderInterface;
use Hryvinskyi\CustomerSignInTotp\Model\TotpCheck;
use Hryvinskyi\CustomerSignInTotp\Model\TotpNotices;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;

/**
 * Answers the waiting sign-in's second step with a code from the customer's authenticator app
 *
 * The verification gate decides whether the code may be checked and what follows; a form sent without a code uses
 * no entry.
 */
class Verify implements HttpPostActionInterface
{
    private const SECOND_STEP_PAGE = 'customersignin/verify';

    /**
     * @param RequestInterface $request
     * @param VerificationGateInterface $gate
     * @param TotpCheck $check
     * @param OutcomeResponderInterface $responder
     * @param RedirectFactory $redirects
     * @param ManagerInterface $messages
     * @param TotpNotices $notices
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly VerificationGateInterface $gate,
        private readonly TotpCheck $check,
        private readonly OutcomeResponderInterface $responder,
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
        $code = $this->request->getParam('code');
        $code = is_string($code) ? trim($code) : '';
        if ($code === '') {
            $this->messages->addErrorMessage((string)$this->notices->enterCode());

            return $this->redirects->create()->setPath(self::SECOND_STEP_PAGE);
        }
        $factorId = $this->request->getParam('factor_id');
        $factorId = is_numeric($factorId) ? (int)$factorId : 0;

        return $this->responder->respond(
            $this->gate->verify($factorId, fn (): bool => $this->check->passes($factorId, $code))
        );
    }
}
