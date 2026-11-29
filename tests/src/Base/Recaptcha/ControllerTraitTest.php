<?php

namespace ByTIC\DocumentGenerator\Tests\Base\Recaptcha;

use ByTIC\DocumentGenerator\Base\Recaptcha\ControllerTrait;
use ByTIC\DocumentGenerator\Tests\AbstractTest;
use Nip\Config\Config;
use Nip\Container\Container;
use Symfony\Component\HttpFoundation\Request;

class ControllerTraitTest extends AbstractTest
{
    private $originalConfig;

    protected function setUp(): void
    {
        $this->originalConfig = Container::getInstance()->get('config');
        $this->setRecaptchaConfig(false);
    }

    protected function tearDown(): void
    {
        Container::getInstance()->set('config', $this->originalConfig);
    }

    public function testDisabledRecaptchaDoesNotAccessTheManager(): void
    {
        $controller = new RecaptchaControllerTraitTestController(Request::create('/download'), $this->createManager(true));

        self::assertFalse($controller->recaptchaEnabled());
        self::assertTrue($controller->recaptchaValid());
        self::assertNull($controller->recaptchaSiteKey());
        self::assertSame(0, $controller->managerLookups);
    }

    public function testEnabledRecaptchaExposesSiteKeyAndFailureMarker(): void
    {
        $this->setRecaptchaConfig(true);
        $controller = new RecaptchaControllerTraitTestController(
            Request::create('/download?recaptcha_failed=1'),
            $this->createManager(true, 'public-site-key')
        );

        self::assertTrue($controller->recaptchaEnabled());
        self::assertSame('public-site-key', $controller->recaptchaSiteKey());
        self::assertTrue($controller->recaptchaFailed());
    }

    public function testVerificationAcceptsOnlyAValidResponse(): void
    {
        $this->setRecaptchaConfig(true);
        $validManager = $this->createManager(true);
        $validController = new RecaptchaControllerTraitTestController(
            Request::create('/generate', 'POST', ['g-recaptcha-response' => 'valid-token']),
            $validManager
        );
        $invalidController = new RecaptchaControllerTraitTestController(
            Request::create('/generate', 'POST', ['g-recaptcha-response' => 'invalid-token']),
            $this->createManager(false)
        );

        self::assertTrue($validController->recaptchaValid());
        self::assertSame(['valid-token'], $validManager->responses);
        self::assertFalse($invalidController->recaptchaValid());
    }

    public function testUnavailableOrThrowingManagerFailsClosed(): void
    {
        $this->setRecaptchaConfig(true);
        $request = Request::create('/generate', 'POST', ['g-recaptcha-response' => 'valid-token']);
        $missingManager = new RecaptchaControllerTraitTestController($request, null);
        $throwingManager = new RecaptchaControllerTraitTestController($request, null, true);

        self::assertFalse($missingManager->recaptchaValid());
        self::assertNull($missingManager->recaptchaSiteKey());
        self::assertFalse($throwingManager->recaptchaValid());
        self::assertNull($throwingManager->recaptchaSiteKey());
    }

    private function setRecaptchaConfig(bool $enabled): void
    {
        $config = $this->originalConfig->toArray();
        $config['document-generator']['recaptcha']['enabled'] = $enabled;
        Container::getInstance()->set('config', new Config($config, true));
    }

    private function createManager(bool $successful, ?string $siteKey = null): object
    {
        return new class($successful, $siteKey) {
            public array $responses = [];

            private bool $successful;
            private ?string $siteKey;

            public function __construct(bool $successful, ?string $siteKey)
            {
                $this->successful = $successful;
                $this->siteKey = $siteKey;
            }

            public function getSiteKey(): ?string
            {
                return $this->siteKey;
            }

            public function verify(string $response): object
            {
                $this->responses[] = $response;

                return new class($this->successful) {
                    private bool $successful;

                    public function __construct(bool $successful)
                    {
                        $this->successful = $successful;
                    }

                    public function isSuccess(): bool
                    {
                        return $this->successful;
                    }
                };
            }
        };
    }
}

class RecaptchaControllerTraitTestController
{
    use ControllerTrait;

    public int $managerLookups = 0;

    private Request $request;
    private $manager;
    private bool $throwOnManagerLookup;

    public function __construct(Request $request, $manager, bool $throwOnManagerLookup = false)
    {
        $this->request = $request;
        $this->manager = $manager;
        $this->throwOnManagerLookup = $throwOnManagerLookup;
    }

    public function recaptchaEnabled(): bool
    {
        return $this->isRecaptchaEnabled();
    }

    public function recaptchaSiteKey(): ?string
    {
        return $this->getRecaptchaSiteKey();
    }

    public function recaptchaFailed(): bool
    {
        return $this->hasRecaptchaFailed();
    }

    public function recaptchaValid(): bool
    {
        return $this->isRecaptchaValid();
    }

    public function getRequest()
    {
        return $this->request;
    }

    protected function getRecaptchaManager()
    {
        $this->managerLookups++;
        if ($this->throwOnManagerLookup) {
            throw new \RuntimeException('Manager unavailable');
        }

        return $this->manager;
    }
}