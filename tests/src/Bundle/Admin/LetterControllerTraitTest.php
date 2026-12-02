<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Tests\Bundle\Admin;

use ByTIC\DocumentGenerator\Bundle\Admin\Controllers\LetterControllerTrait;
use ByTIC\DocumentGenerator\Bundle\Admin\Controllers\LetterEditorControllerTrait;
use ByTIC\DocumentGenerator\Bundle\Admin\Forms\Letters\DetailsForm;
use ByTIC\DocumentGenerator\Letters\Models\Letter;
use ByTIC\DocumentGenerator\Letters\Models\LetterTrait;
use ByTIC\DocumentGenerator\Tests\AbstractTest;
use Nip\Controllers\Traits\ActionCallTrait;
use Nip\Http\Response\ResponseAwareTrait;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;

class LetterControllerTraitTest extends AbstractTest
{
    public function testEditorUrlsTargetTheRecordActions(): void
    {
        $controller = new EditorTestController(Request::create('/editor?id=16'), new EditorTestLetter());

        self::assertSame('/letters/editorSave?id=16', $controller->editorSaveUrl());
        self::assertSame('/letters/editorData?id=16', $controller->editorDataUrl());
    }

    public function testEditorJsonActionsAreAcceptedByDispatcher(): void
    {
        foreach (['editorData', 'editorSave'] as $action) {
            $controller = new EditorDispatchTestController(
                Request::create('/editor', 'POST', [], [], [], [], '{"fields":[{"name":"title"}]}'),
                new EditorTestLetter()
            );

            $response = $controller->callAction($action);

            self::assertInstanceOf(ResponseInterface::class, $response);
            self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
            self::assertSame(
                $action === 'editorData' ? ['fields' => ['original']] : ['fields' => [['name' => 'title']], 'availableFields' => ['title']],
                json_decode((string) $response->getBody(), true)
            );
        }
    }

    public function testEditorPdfStreamsTheLetterFileInline(): void
    {
        $controller = new EditorTestController(Request::create('/editorPdf?id=16'), new EditorTestLetter());

        $response = $controller->editorPdf();

        self::assertSame('%PDF-1.3 test', $response->getContent());
        self::assertSame('application/pdf', $response->headers->get('Content-Type'));
        self::assertStringStartsWith('inline', $response->headers->get('Content-Disposition'));
    }

    public function testDetailsFormClassIsSelected(): void
    {
        $controller = new EditorTestController(Request::create('/editor'), null);

        self::assertSame(DetailsForm::class, $controller->detailsFormClass());
    }

    public function testEditorDataAndSaveUseTheRequestLetter(): void
    {
        $letter = new EditorTestLetter();
        $controller = new EditorTestController(Request::create('/editor', 'POST', [], [], [], [], '{"fields":[{"name":"title"}]}'), $letter);

        self::assertSame(['fields' => ['original']], json_decode($controller->editorData()->getContent(), true));
        self::assertSame(
            ['fields' => [['name' => 'title']], 'availableFields' => ['title']],
            json_decode($controller->editorSave()->getContent(), true)
        );
    }

    public function testEditorSaveFallsBackToFormDataAndRejectsNonArrayFields(): void
    {
        $letter = new EditorTestLetter();
        $controller = new EditorTestController(Request::create('/editor', 'POST', ['fields' => 'invalid'], [], [], [], 'invalid json'), $letter);

        self::assertSame(
            ['fields' => [], 'availableFields' => ['title']],
            json_decode($controller->editorSave()->getContent(), true)
        );
    }

    public function testEditorRequiresALetter(): void
    {
        $controller = new EditorTestController(Request::create('/editor'), null);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No letter available for editor');
        $controller->editorData();
    }
}

class EditorDispatchTestController
{
    use LetterEditorControllerTrait;
    use ActionCallTrait;
    use ResponseAwareTrait;

    protected $letter;
    private $request;

    public function __construct(Request $request, $letter)
    {
        $this->request = $request;
        $this->letter = $letter;
    }

    public function getRequest()
    {
        return $this->request;
    }

    protected function invokeStage($stage): void
    {
    }
}

class EditorTestController
{
    use LetterControllerTrait;

    protected $letter;
    private $request;
    private $requestLetter;

    public function editorSaveUrl(): string
    {
        return $this->getLetterEditorSaveUrl();
    }

    public function editorDataUrl(): string
    {
        return $this->getLetterEditorDataUrl();
    }

    public function detailsFormClass(): string
    {
        return $this->getModelFormClass($this->requestLetter);
    }

    public function __construct(Request $request, $letter)
    {
        $this->request = $request;
        $this->requestLetter = $letter;
    }

    public function getRequest($autoInit = false)
    {
        return $this->request;
    }

    /**
     * @return Letter|LetterTrait
     */
    public function getModelFromRequest()
    {
        return $this->requestLetter;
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
        return 'editor';
    }

    protected function redirect($url, $code = null)
    {
    }

    protected function flashRedirect($message, $url, $type = 'success', $name = false)
    {
    }
}

class EditorTestLetter
{
    public function compileURL(string $action): string
    {
        return '/letters/' . $action . '?id=16';
    }

    public function getEditorPayload(): array
    {
        return ['fields' => ['original']];
    }

    public function syncEditorFields(array $fields): array
    {
        return $fields;
    }

    public function getAvailableEditorFields(): array
    {
        return ['title'];
    }

    public function getFile()
    {
        return new class {
            public function read(): string
            {
                return '%PDF-1.3 test';
            }
        };
    }
}