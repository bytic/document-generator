<?php

namespace ByTIC\DocumentGenerator\Tests\Bundle\Frontend;

use ByTIC\DocumentGenerator\Bundle\Frontend\Controllers\LetterControllerTrait;
use ByTIC\DocumentGenerator\Tests\AbstractTest;
use Nip\Config\Config;
use Nip\Container\Container;
use Nip\Controllers\Response\ResponsePayload;
use Symfony\Component\HttpFoundation\Request;

class LetterControllerTraitTest extends AbstractTest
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

    public function testRecaptchaIsDisabledByDefaultInPackageConfig(): void
    {
        $config = require PROJECT_BASE_PATH . '/config/document-generator.php';

        self::assertFalse($config['recaptcha']['enabled']);
    }

    public function testDownloadBuildsGenerationAndReturnUrlsFromTheRecipient(): void
    {
        $request = Request::create('/letters/download?campaign=spring&type=old&id_item=999');
        $recipient = new class {
            public int $id = 42;

            public function getManager()
            {
                return new class {
                    public function getMorphName(): string
                    {
                        return 'event';
                    }
                };
            }

            public function getURL(): string
            {
                return '/events/42';
            }
        };
        $modelManager = new class {
            public function compileURL(string $action, array $query): string
            {
                return '/letters/' . $action . '?' . http_build_query($query);
            }
        };
        $payload = new ResponsePayload();
        $controller = new LetterDownloadTestController($request, $recipient, $modelManager, $payload);

        $controller->download();

        self::assertSame('html', $payload->getFormat());
        self::assertSame(
            '/letters/generate?campaign=spring&type=event&id_item=42',
            $payload->data->get('generationUrl')
        );
        self::assertSame('/events/42', $payload->data->get('returnUrl'));
        self::assertSame(3, $payload->data->get('countdown'));
    }

    public function testDownloadExposesEnabledRecaptchaConfiguration(): void
    {
        $this->setRecaptchaConfig(true);
        $request = Request::create('/letters/download?campaign=spring');
        $recipient = new class {
            public int $id = 42;

            public function getManager()
            {
                return new class {
                    public function getMorphName(): string
                    {
                        return 'event';
                    }
                };
            }

            public function getURL(): string
            {
                return '/events/42';
            }
        };
        $modelManager = new class {
            public function compileURL(string $action, array $query): string
            {
                return '/letters/' . $action . '?' . http_build_query($query);
            }
        };
        $payload = new ResponsePayload();
        $manager = new class {
            public function isEnabled(): bool
            {
                return true;
            }

            public function getSiteKey(): string
            {
                return 'public-site-key';
            }
        };
        $controller = new LetterDownloadTestController($request, $recipient, $modelManager, $payload, $manager);

        $controller->download();

        self::assertTrue($payload->data->get('recaptchaEnabled'));
        self::assertSame('public-site-key', $payload->data->get('recaptchaSiteKey'));
    }

    public function testDownloadShowsRecaptchaWhenManagerReportsDisabled(): void
    {
        $this->setRecaptchaConfig(true);
        $request = Request::create('/letters/download');
        $recipient = $this->createRecipient();
        $modelManager = $this->createModelManager();
        $payload = new ResponsePayload();
        $manager = $this->createRecaptchaManager(false, true);
        $controller = new LetterDownloadTestController($request, $recipient, $modelManager, $payload, $manager);

        $controller->download();

        self::assertTrue($payload->data->get('recaptchaEnabled'));
        self::assertSame('public-site-key', $payload->data->get('recaptchaSiteKey'));
    }

    public function testGenerateRedirectsMissingRecaptchaResponseWithoutDownloading(): void
    {
        $this->setRecaptchaConfig(true);
        $manager = $this->createRecaptchaManager(true, true, false, null);
        $controller = $this->createGenerationController(
            Request::create('/letters/generate?campaign=spring&type=old&id_item=999', 'POST'),
            $manager
        );

        $controller->generate();

        self::assertSame(
            '/letters/download?campaign=spring&type=event&id_item=42&recaptcha_failed=1',
            $controller->redirectedUrl
        );
        self::assertFalse($controller->generationStarted);
        self::assertSame(0, $controller->letter->downloadCount);
        self::assertSame([], $manager->responses);
    }

    public function testGenerateRedirectsInvalidRecaptchaResponseWithoutDownloading(): void
    {
        $this->setRecaptchaConfig(true);
        $manager = $this->createRecaptchaManager(true, false);
        $controller = $this->createGenerationController(
            Request::create(
                '/letters/generate?campaign=spring&type=old&id_item=999',
                'POST',
                ['g-recaptcha-response' => 'invalid-token']
            ),
            $manager
        );

        $controller->generate();

        self::assertNotNull($controller->redirectedUrl);
        self::assertFalse($controller->generationStarted);
        self::assertSame(0, $controller->letter->downloadCount);
        self::assertSame(['invalid-token'], $manager->responses);
    }

    public function testGenerateDownloadsAfterSuccessfulRecaptchaResponse(): void
    {
        $this->setRecaptchaConfig(true);
        $manager = $this->createRecaptchaManager(false, true);
        $controller = $this->createGenerationController(
            Request::create(
                '/letters/generate?campaign=spring&type=old&id_item=999',
                'POST',
                ['g-recaptcha-response' => 'valid-token']
            ),
            $manager
        );

        $controller->generate();

        self::assertTrue($controller->generationStarted);
        self::assertSame(1, $controller->letter->downloadCount);
        self::assertSame(['valid-token'], $manager->responses);
        self::assertNull($controller->redirectedUrl);
    }

    public function testGenerateDownloadsWhenRecaptchaIsDisabled(): void
    {
        $manager = $this->createRecaptchaManager(true);
        $controller = $this->createGenerationController(
            Request::create('/letters/generate?campaign=spring&type=old&id_item=999', 'POST'),
            $manager
        );

        $controller->generate();

        self::assertTrue($controller->generationStarted);
        self::assertSame(1, $controller->letter->downloadCount);
        self::assertSame([], $manager->responses);
    }

    public function testGenerateRedirectsWhenRecaptchaVerificationThrows(): void
    {
        $this->setRecaptchaConfig(true);
        $manager = $this->createRecaptchaManager(true, true, true);
        $controller = $this->createGenerationController(
            Request::create(
                '/letters/generate?campaign=spring&type=old&id_item=999',
                'POST',
                ['g-recaptcha-response' => 'valid-token']
            ),
            $manager
        );

        $controller->generate();

        self::assertNotNull($controller->redirectedUrl);
        self::assertFalse($controller->generationStarted);
        self::assertSame(0, $controller->letter->downloadCount);
    }

    public function testGenerateFailsClosedWhenRecaptchaIsEnabledButManagerIsMissing(): void
    {
        $this->setRecaptchaConfig(true);
        $controller = $this->createGenerationController(
            Request::create('/letters/generate?campaign=spring&type=old&id_item=999', 'POST'),
            null
        );

        $controller->generate();

        self::assertNotNull($controller->redirectedUrl);
        self::assertFalse($controller->generationStarted);
        self::assertSame(0, $controller->letter->downloadCount);
    }

    private function setRecaptchaConfig(bool $enabled): void
    {
        $config = $this->originalConfig->toArray();
        $config['document-generator']['recaptcha']['enabled'] = $enabled;
        Container::getInstance()->set('config', new Config($config, true));
    }

    private function createRecipient()
    {
        return new class {
            public int $id = 42;

            public function getManager()
            {
                return new class {
                    public function getMorphName(): string
                    {
                        return 'event';
                    }
                };
            }

            public function getURL(): string
            {
                return '/events/42';
            }
        };
    }

    private function createModelManager()
    {
        return new class {
            public function compileURL(string $action, array $query): string
            {
                return '/letters/' . $action . '?' . http_build_query($query);
            }
        };
    }

    private function createGenerationController(Request $request, $manager): LetterDownloadTestController
    {
        $recipient = $this->createRecipient();
        $modelManager = $this->createModelManager();
        $letter = new class {
            public int $downloadCount = 0;

            public function addDownload($recipient): void
            {
                $this->downloadCount++;
            }

            public function download($recipient): void
            {
            }
        };

        return new LetterDownloadTestController(
            $request,
            $recipient,
            $modelManager,
            new ResponsePayload(),
            $manager,
            $letter
        );
    }

    private function createRecaptchaManager(
        bool $enabled,
        bool $successful = true,
        bool $throws = false,
        ?string $siteKey = 'public-site-key'
    ): object {
        return new class($enabled, $successful, $throws, $siteKey) {
            public array $responses = [];

            private bool $enabled;
            private bool $successful;
            private bool $throws;
            private ?string $siteKey;

            public function __construct(bool $enabled, bool $successful, bool $throws, ?string $siteKey)
            {
                $this->enabled = $enabled;
                $this->successful = $successful;
                $this->throws = $throws;
                $this->siteKey = $siteKey;
            }

            public function isEnabled(): bool
            {
                return $this->enabled;
            }

            public function getSiteKey(): ?string
            {
                return $this->siteKey;
            }

            public function verify(string $response): object
            {
                $this->responses[] = $response;
                if ($this->throws) {
                    throw new \RuntimeException('Verification failed');
                }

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

class LetterDownloadTestController
{
    use LetterControllerTrait;

    private $request;
    private $recipient;
    private $modelManager;
    private $payload;
    private $recaptchaManager;
    public $letter;
    public $redirectedUrl;
    public bool $generationStarted = false;

    public function __construct($request, $recipient, $modelManager, $payload, $recaptchaManager = null, $letter = null)
    {
        $this->request = $request;
        $this->recipient = $recipient;
        $this->modelManager = $modelManager;
        $this->payload = $payload;
        $this->recaptchaManager = $recaptchaManager;
        $this->letter = $letter;
    }

    protected function getLetterRecipientFromRequest()
    {
        return $this->recipient;
    }

    protected function getLetterFromRecipient($recipient)
    {
        return $this->letter;
    }

    public function getModelManager()
    {
        return $this->modelManager;
    }

    public function payload()
    {
        return $this->payload;
    }

    public function getRequest($autoInit = false)
    {
        return $this->request;
    }

    public function getResponse($autoInit = false)
    {
        return null;
    }

    public function getConfig()
    {
        return null;
    }

    public function getView()
    {
        return null;
    }

    public function getAction()
    {
        return 'download';
    }

    protected function getRecaptchaManager()
    {
        return $this->recaptchaManager;
    }

    protected function redirect($url, $code = null)
    {
        $this->redirectedUrl = $url;
    }

    protected function generateDownload($diploma, $recipient): void
    {
        $this->generationStarted = true;
        $diploma->addDownload($recipient);
        $diploma->download($recipient);
    }

    protected function flashRedirect($message, $url, $type = 'success', $name = false)
    {
    }
}