<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Tests\Bundle\Admin;

use ByTIC\DocumentGenerator\Bundle\Admin\Controllers\LetterControllerTrait;
use ByTIC\DocumentGenerator\Bundle\Admin\Forms\Letters\DetailsForm;
use ByTIC\DocumentGenerator\Tests\AbstractTest;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;

class LetterControllerTraitTest extends AbstractTest
{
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

class EditorTestController
{
    use LetterControllerTrait;

    protected $letter;
    private $request;
    private $requestLetter;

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
}