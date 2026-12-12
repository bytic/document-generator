<?php

namespace ByTIC\DocumentGenerator\Tests\Bundle\Admin;

use ByTIC\DocumentGenerator\Bundle\Admin\Controllers\LetterParentControllerTrait;
use PHPUnit\Framework\TestCase;
use Nip\View\View;

class LetterParentControllerTraitTest extends TestCase
{
    public function testViewAddsExistingLetterAndParentToPayload(): void
    {
        $requestItem = $this->createItem('request', 10);
        $item = $this->createItem();
        $letter = new \stdClass();
        $manager = $this->createLettersManager($letter);
        $controller = $this->createController($requestItem, $manager, $item);

        $controller->view();

        self::assertTrue($controller->parentViewCalled);
        self::assertSame($item, $controller->payloadData['letter_parent']);
        self::assertSame($letter, $controller->payloadData['letter']);
        self::assertSame('team', $controller->payloadData['letter_type']);
        self::assertSame(['team', 42], $manager->lookup);
    }

    public function testViewAddsNullLetterToPayloadWhenNoLetterExists(): void
    {
        $item = $this->createItem();
        $manager = $this->createLettersManager(false);
        $controller = $this->createController($item, $manager, $item);

        $controller->view();

        self::assertTrue($controller->parentViewCalled);
        self::assertSame($item, $controller->payloadData['letter_parent']);
        self::assertNull($controller->payloadData['letter']);
        self::assertSame('team', $controller->payloadData['letter_type']);
        self::assertSame(['team', 42], $manager->lookup);
    }

    public function testViewAddsNullParentWithoutLookingUpLetter(): void
    {
        $manager = $this->createLettersManager(false);
        $controller = $this->createController($this->createItem(), $manager, null);

        $controller->view();

        self::assertTrue($controller->parentViewCalled);
        self::assertNull($controller->payloadData['letter_parent']);
        self::assertNull($controller->payloadData['letter']);
        self::assertNull($controller->payloadData['letter_type']);
        self::assertSame([], $manager->lookup);
    }

    private function createController($requestItem, $lettersManager, $parentForView)
    {
        return new class($requestItem, $lettersManager, $parentForView) extends LetterParentControllerTraitTestBase {
            use LetterParentControllerTrait;

            private $lettersManager;
            private $parentForView;

            public function __construct($requestItem, $lettersManager, $parentForView)
            {
                parent::__construct($requestItem);
                $this->lettersManager = $lettersManager;
                $this->parentForView = $parentForView;
            }

            public function view(): void
            {
                parent::view();
                $this->prepareLetterParentView($this->parentForView);
            }

            protected function getLettersManager()
            {
                return $this->lettersManager;
            }
        };
    }

    private function createItem(string $morphName = 'team', int $id = 42)
    {
        return new class($morphName, $id) {
            public int $id;

            private string $morphName;

            public function __construct(string $morphName, int $id)
            {
                $this->morphName = $morphName;
                $this->id = $id;
            }

            public function getManager(): object
            {
                return new class($this->morphName) {
                    private string $morphName;

                    public function __construct(string $morphName)
                    {
                        $this->morphName = $morphName;
                    }

                    public function getMorphName(): string
                    {
                        return $this->morphName;
                    }
                };
            }
        };
    }

    private function createLettersManager($letter)
    {
        return new class($letter) {
            public array $lookup = [];

            private $letter;

            public function __construct($letter)
            {
                $this->letter = $letter;
            }

            public function getByItem(string $type, int $idItem)
            {
                $this->lookup = [$type, $idItem];

                return $this->letter;
            }
        };
    }
}

class LetterParentControllerTraitTestBase
{
    public $parentViewCalled = false;
    public array $payloadData = [];

    private $item;

    public function __construct($item)
    {
        $this->item = $item;
    }

    public function registerViewPaths(View $view): void
    {
    }

    public function view()
    {
        $this->parentViewCalled = true;
    }

    public function getModelFromRequest()
    {
        return $this->item;
    }

    public function getResponse($autoInit = false)
    {
        return null;
    }

    public function getRequest($autoInit = false)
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
        return 'view';
    }

    protected function redirect($url, $code = null)
    {
    }

    protected function flashRedirect($message, $url, $type = 'success', $name = false)
    {
    }

    public function payload(): object
    {
        return new class($this) {
            private $controller;

            public function __construct($controller)
            {
                $this->controller = $controller;
            }

            public function with(array $data): void
            {
                $this->controller->payloadData = array_merge($this->controller->payloadData, $data);
            }
        };
    }
}