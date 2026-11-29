<?php

namespace ByTIC\DocumentGenerator\Tests\Bundle\Frontend;

use ByTIC\DocumentGenerator\Bundle\Frontend\Controllers\LetterControllerTrait;
use ByTIC\DocumentGenerator\Tests\AbstractTest;
use Nip\Controllers\Response\ResponsePayload;
use Symfony\Component\HttpFoundation\Request;

class LetterControllerTraitTest extends AbstractTest
{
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
}

class LetterDownloadTestController
{
    use LetterControllerTrait;

    private $request;
    private $recipient;
    private $modelManager;
    private $payload;

    public function __construct($request, $recipient, $modelManager, $payload)
    {
        $this->request = $request;
        $this->recipient = $recipient;
        $this->modelManager = $modelManager;
        $this->payload = $payload;
    }

    protected function getLetterRecipientFromRequest()
    {
        return $this->recipient;
    }

    protected function getLetterFromRecipient($recipient)
    {
        return null;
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

    protected function redirect($url, $code = null)
    {
    }

    protected function flashRedirect($message, $url, $type = 'success', $name = false)
    {
    }
}