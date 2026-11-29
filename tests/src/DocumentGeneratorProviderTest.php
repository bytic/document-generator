<?php

namespace ByTIC\DocumentGenerator\Tests;

use ByTIC\DocumentGenerator\DocumentGeneratorProvider;
use ByTIC\DocumentGenerator\Utility\PathsHelpers;
use Nip\I18n\Loader\PhpFileLoader;
use Nip\I18n\Translator;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class DocumentGeneratorProviderTest extends TestCase
{
    public function testTranslationCatalogsAreSplitByRootAndMatchAcrossLocales(): void
    {
        $english = $this->loadCatalog('en');
        $romanian = $this->loadCatalog('ro');

        $englishKeys = array_keys($english);
        $romanianKeys = array_keys($romanian);
        sort($englishKeys);
        sort($romanianKeys);

        self::assertSame($englishKeys, $romanianKeys);
        self::assertSame('Your download will start in', $english['letter-downloads.labels.loading.countdown']);
        self::assertSame('Descarcarea va incepe in', $romanian['letter-downloads.labels.loading.countdown']);
    }

    public function testTranslationLoaderMergesTheRootCatalogFiles(): void
    {
        $translator = new Translator('en');
        $translator->addLoader('php', new PhpFileLoader());
        $translator->addResource('php', PathsHelpers::resources('/lang/en'), 'en');

        self::assertSame('Letters', $translator->trans('letters.labels.title'));
        self::assertSame('Letter fields', $translator->trans('letter-fields.labels.title'));
        self::assertSame('Preparing your letter', $translator->trans('letter-downloads.labels.loading.title'));
    }

    private function loadCatalog(string $locale): array
    {
        $catalog = [];
        foreach (['letters', 'letter-fields', 'letter-downloads'] as $root) {
            $path = PathsHelpers::resources('/lang/' . $locale . '/' . $root . '.php');
            self::assertFileExists($path);

            $messages = require $path;
            foreach (array_keys($messages) as $key) {
                self::assertStringStartsWith($root . '.', $key);
            }
            $catalog = array_merge($catalog, $messages);
        }

        self::assertFileDoesNotExist(PathsHelpers::resources('/lang/' . $locale . '/document-generator.php'));

        return $catalog;
    }

    public function testProviderRegistersThePackageLanguageDirectory(): void
    {
        $provider = (new \ReflectionClass(DocumentGeneratorProvider::class))->newInstanceWithoutConstructor();
        $translationsPath = new ReflectionMethod(DocumentGeneratorProvider::class, 'translationsPath');

        self::assertSame(PathsHelpers::resources('/lang'), $translationsPath->invoke($provider));
    }
}