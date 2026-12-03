<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInTotp\Test\Integration\Fixture;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\Clock\Test\Integration\Fixture\FixedUtcTime;
use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistry;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInTotp\Model\Setup\ProvisioningUri;
use Hryvinskyi\CustomerSignInTotp\Model\Setup\TotpSetup;
use Hryvinskyi\CustomerSignInTotp\Model\TotpCheck;
use Hryvinskyi\CustomerSignInTotp\Model\TotpEnrolment;
use Hryvinskyi\CustomerSignInTotp\Test\Fixture\AuthenticatorApp;
use Hryvinskyi\CustomerSignInTotp\ViewModel\SetupPage;
use Hryvinskyi\Totp\Api\TotpInterface;
use Hryvinskyi\Totp\Model\Totp;
use Laminas\Http\Header\HeaderInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * One browser on the storefront across several requests, at a fixed moment of time
 *
 * Each request after the first starts from an empty request and response, as the browser's next request does, while
 * the session goes on. A new request has verified no password and shows no message of the one before. The time is
 * fixed in the middle of a 30-second step, so the codes an app shows are those the store checks; the services that
 * hold the clock are built anew for each test, so none tells another test's time.
 */
abstract class StorefrontTestCase extends AbstractController
{
    /**
     * The password the customer data fixture gives every customer
     */
    protected const PASSWORD = 'password';

    /**
     * A recovery code as the customer reads it
     */
    protected const RECOVERY_CODE = '/\b[2-9A-HJKMNP-Z]{5}-[2-9A-HJKMNP-Z]{5}\b/';

    /**
     * Services that hold the clock, directly or through the code checker
     */
    private const CLOCK_HOLDERS = [
        Totp::class,
        TotpCheck::class,
        TotpEnrolment::class,
        TotpSetup::class,
        ProvisioningUri::class,
        SetupPage::class,
    ];

    /**
     * @var FixedUtcTime
     */
    private FixedUtcTime $time;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $now = Container::get(UtcClockInterface::class)->now()->getTimestamp();
        $this->time = FixedUtcTime::setTo(gmdate('Y-m-d H:i:s', intdiv($now, 30) * 30 + 10));
        Container::forget(self::CLOCK_HOLDERS);
        Container::get(PasswordCheckRegistry::class)->_resetState();
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        Container::get(SignInFlowInterface::class)->cancelPending();
        $this->session()->logout();
        Container::get(PasswordCheckRegistry::class)->_resetState();
        Container::get(ManagerInterface::class)->getMessages(true);
        unset($_COOKIE['mage-messages']);
        $this->time->restore();
        Container::forget(self::CLOCK_HOLDERS);
        parent::tearDown();
    }

    /**
     * The moment the test runs at
     *
     * @return \DateTimeImmutable
     */
    protected function now(): \DateTimeImmutable
    {
        return $this->time->now();
    }

    /**
     * Turn the authenticator app on for a customer, confirmed with the code the app showed one step ago
     *
     * The step that code matched is the last one accepted, so the app's current code is still unused.
     *
     * @param int $customerId
     * @return array{AuthenticatorApp, int} The customer's app, and the id of its factor
     */
    protected function turnOnApp(int $customerId): array
    {
        $secret = Container::get(TotpInterface::class)->generateSecret();
        $app = new AuthenticatorApp($secret);
        $result = Container::get(TotpEnrolment::class)->turnOn(
            $customerId,
            $secret,
            $app->codeAt($this->now()->modify('-30 seconds'))
        );
        self::assertNotNull($result, 'The app was turned on');

        return [$app, $result->getFactor()->getFactorId()];
    }

    /**
     * The customer's factors of a method
     *
     * @param int $customerId
     * @param string $methodCode
     * @return list<FactorInterface>
     */
    protected function factorsOf(int $customerId, string $methodCode): array
    {
        return array_values(array_filter(
            Container::get(CustomerFactorsInterface::class)->listFor($customerId),
            static fn (FactorInterface $factor): bool => $factor->getMethodCode() === $methodCode
        ));
    }

    /**
     * Post the storefront's sign-in form
     *
     * @param string $email
     * @return void
     */
    protected function signInWithPassword(string $email): void
    {
        $this->post('customer/account/loginPost', ['login' => ['username' => $email, 'password' => self::PASSWORD]]);
    }

    /**
     * Dispatch a storefront GET
     *
     * @param string $uri
     * @return void
     */
    protected function get(string $uri): void
    {
        $this->httpRequest()->setMethod(HttpRequest::METHOD_GET);
        $this->dispatch($uri);
    }

    /**
     * Dispatch a storefront form POST; without a form_key of its own it carries the session's
     *
     * @param string $uri
     * @param array<string, mixed> $fields
     * @return void
     */
    protected function post(string $uri, array $fields = []): void
    {
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue($fields);
        $this->dispatch($uri);
    }

    /**
     * Start the browser's next request: an empty request and response, in the same session
     *
     * The framework's reset of a request keeps the path the request first resolved, so the next dispatch would route
     * the previous address; a new request has none.
     *
     * @return void
     */
    protected function nextRequest(): void
    {
        $request = $this->httpRequest();
        $request->_resetState();
        (new \ReflectionProperty(HttpRequest::class, 'originalPathInfo'))->setValue($request, '');
        $request->setContent('');
        $response = $this->httpResponse();
        $response->clearHeaders();
        $response->setHttpResponseCode(200);
        $response->setBody('');
        Container::get(PasswordCheckRegistry::class)->_resetState();
        Container::get(ManagerInterface::class)->getMessages(true);
        unset($_COOKIE['mage-messages']);
    }

    /**
     * The address the response redirects to, or an empty string
     *
     * @return string
     */
    protected function location(): string
    {
        $header = $this->httpResponse()->getHeader('Location');

        return $this->httpResponse()->isRedirect() && $header instanceof HeaderInterface
            ? $header->getFieldValue()
            : '';
    }

    /**
     * The body of the response
     *
     * @return string
     */
    protected function body(): string
    {
        return $this->httpResponse()->getBody();
    }

    /**
     * Texts of the messages of a type the visitor is shown next
     *
     * A storefront redirect moves the session's messages into the messages cookie, so both are read.
     *
     * @param string $type
     * @return list<string>
     */
    protected function messages(string $type): array
    {
        return array_values(array_map(
            static fn (mixed $message): string => is_scalar($message) || $message instanceof \Stringable
                ? (string)$message
                : '',
            array_merge($this->getSessionMessages($type), $this->getCookieMessages($type))
        ));
    }

    /**
     * The id of the customer signed in to the session, or null
     *
     * @return int|null
     */
    protected function signedInCustomerId(): ?int
    {
        $id = $this->session()->getCustomerId();

        return $this->session()->isLoggedIn() && is_numeric($id) ? (int)$id : null;
    }

    /**
     * Assert that the page the response rendered is one the full-page cache never stores
     *
     * With the cache built into the platform a stored page still leaves with private headers, so the headers do not
     * show it; the layout that rendered the page decides whether it is stored.
     *
     * @return void
     */
    protected function assertNotStoredByThePageCache(): void
    {
        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        self::assertFalse(Container::get(LayoutInterface::class)->isCacheable());
    }

    /**
     * @return Session
     */
    protected function session(): Session
    {
        return Container::get(Session::class);
    }

    /**
     * @return HttpRequest
     */
    private function httpRequest(): HttpRequest
    {
        $request = $this->getRequest();
        if (!$request instanceof HttpRequest) {
            throw new \LogicException('The storefront request is not an HTTP request.');
        }

        return $request;
    }

    /**
     * @return HttpResponse
     */
    private function httpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        if (!$response instanceof HttpResponse) {
            throw new \LogicException('The storefront response is not an HTTP response.');
        }

        return $response;
    }
}
