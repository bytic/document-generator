<?php

namespace ByTIC\DocumentGenerator\Tests\Bundle\Admin;

use ByTIC\DocumentGenerator\Utility\PathsHelpers;
use Nip\Container\Utility\Container;
use Nip\I18n\Loader\PhpFileLoader;
use Nip\I18n\Translator;
use PHPUnit\Framework\TestCase;

class LetterParentPanelViewTest extends TestCase
{
    public function testPanelShowsConfiguredLetterAndEscapesDynamicContent(): void
    {
        $this->withTranslator(function (): void {
            $item = $this->createItem();
            $manager = $this->createLettersManager();
            $letter = new class {
                public string $type = 'team';

                public function getURL(): string
                {
                    return '/letters/4?next=a&name="letter"';
                }

                public function getName(): string
                {
                    return '<Letter & name>';
                }
            };

            $html = $this->renderPanel($letter, $item, $manager);

            self::assertStringContainsString('Letter', $html);
            self::assertStringContainsString('href="/letters/4?next=a&amp;name=&quot;letter&quot;"', $html);
            self::assertStringContainsString('&lt;Letter &amp; name&gt;', $html);
            self::assertStringContainsString('href="/items/42?next=a&amp;name=&quot;parent&quot;"', $html);
            self::assertStringContainsString('&lt;Parent &amp; name&gt;', $html);
            self::assertStringContainsString('team', $html);
            self::assertStringNotContainsString('<Letter & name>', $html);
        });
    }

    public function testPanelShowsUploadFormForMissingLetterAndUsesParentMorphName(): void
    {
        $this->withTranslator(function (): void {
            $item = $this->createItem('team&"division');
            $manager = $this->createLettersManager();
            $html = $this->renderPanel(null, $item, $manager);

            self::assertStringContainsString('The letter does not exist', $html);
            self::assertStringContainsString(
                'action="/letters/upload?next=a&amp;name=&quot;upload&quot;" method="post" enctype="multipart/form-data"',
                $html
            );
            self::assertStringContainsString('name="type" value="team&amp;&quot;division"', $html);
            self::assertStringContainsString('name="id_item" value="42"', $html);
            self::assertStringContainsString('type="file" name="letter"', $html);
            self::assertStringContainsString('Upload files', $html);
            self::assertStringNotContainsString('href=', $html);
            self::assertStringNotContainsString('<Parent & name>', $html);
        });
    }

    public function testPanelDoesNotRenderUploadFormWhenParentIsMissing(): void
    {
        $this->withTranslator(function (): void {
            $html = $this->renderPanel(null, null, $this->createLettersManager());

            self::assertStringContainsString('The letter does not exist', $html);
            self::assertStringNotContainsString('<form', $html);
        });
    }

    public function testSharedUploadViewRetainsLettersContextAndEscapesValues(): void
    {
        $parent = (object)['id' => '42&"'];
        $view = new class($parent, $this->createLettersManager()) {
            public $letter_parent;
            public $letter_type = 'letter&"type';
            public $lettersManager;

            public function __construct($parent, $lettersManager)
            {
                $this->letter_parent = $parent;
                $this->lettersManager = $lettersManager;
            }
        };

        $html = $this->renderUploadView($view);

        self::assertStringContainsString('name="type" value="letter&amp;&quot;type"', $html);
        self::assertStringContainsString('name="id_item" value="42&amp;&quot;"', $html);
        self::assertStringContainsString('action="/letters/upload?next=a&amp;name=&quot;upload&quot;"', $html);
    }

    private function renderPanel($letter, $item, $lettersManager): string
    {
        $view = new class($letter, $item, $lettersManager) {
            public $letter;
            public $letter_parent;
            public $lettersManager;
            public ?string $letter_type;

            public function __construct($letter, $item, $lettersManager)
            {
                $this->letter = $letter;
                $this->letter_parent = $item;
                $this->letter_type = $item?->getManager()->getMorphName();
                $this->lettersManager = $lettersManager;
            }

            public function Messages(): object
            {
                return new class {
                    public function info($message): string
                    {
                        return '<div class="alert alert-info">' . $message . '</div>';
                    }
                };
            }

            public function load(string $viewPath): string
            {
                if ($viewPath !== '/letter-letters/modules/item/upload') {
                    throw new \RuntimeException('Unexpected view path: ' . $viewPath);
                }

                return $this->renderUploadView();
            }

            private function renderUploadView(): string
            {
                $bufferLevel = ob_get_level();
                ob_start();
                try {
                    include PathsHelpers::views('/admin/letter-letters/modules/item/upload.php');

                    return (string)ob_get_clean();
                } finally {
                    while (ob_get_level() > $bufferLevel) {
                        ob_end_clean();
                    }
                }
            }
        };

        $render = function (): string {
            $bufferLevel = ob_get_level();
            ob_start();
            try {
                include PathsHelpers::views('/admin/letter-parents/modules/panels/item-letter.php');

                return (string)ob_get_clean();
            } finally {
                while (ob_get_level() > $bufferLevel) {
                    ob_end_clean();
                }
            }
        };

        return $render->call($view);
    }

    private function renderUploadView(object $view): string
    {
        $render = function (): string {
            $bufferLevel = ob_get_level();
            ob_start();
            try {
                include PathsHelpers::views('/admin/letter-letters/modules/item/upload.php');

                return (string)ob_get_clean();
            } finally {
                while (ob_get_level() > $bufferLevel) {
                    ob_end_clean();
                }
            }
        };

        return $render->call($view);
    }

    private function createItem(string $morphName = 'team')
    {
        return new class($morphName) {
            public int $id = 42;

            private string $morphName;

            public function __construct(string $morphName)
            {
                $this->morphName = $morphName;
            }

            public function getURL(): string
            {
                return '/items/42?next=a&name="parent"';
            }

            public function getName(): string
            {
                return '<Parent & name>';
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

    private function createLettersManager(): object
    {
        return new class {
            public function getLabel(string $key): string
            {
                return [
                    'title.singular' => 'Letter',
                    'upload' => 'Upload letter',
                ][$key] ?? $key;
            }

            public function getMessage(string $key): string
            {
                return $key === 'dnx' ? 'The letter does not exist' : $key;
            }

            public function getUploadURL(): string
            {
                return '/letters/upload?next=a&name="upload"';
            }
        };
    }

    private function withTranslator(callable $callback): void
    {
        $container = Container::container();
        $previousTranslator = $container->has('translator') ? $container->get('translator') : null;
        $translator = new Translator('en');
        $translator->addLoader('php', new PhpFileLoader());
        $translator->addResource('php', PathsHelpers::resources('/lang/en'), 'en');
        $container->set('translator', $translator);

        try {
            $callback();
        } finally {
            if ($previousTranslator) {
                $container->set('translator', $previousTranslator);
            } else {
                $container->set('translator', null);
            }
        }
    }
}