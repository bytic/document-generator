<?php

namespace ByTIC\DocumentGenerator\Tests;

use ByTIC\DocumentGenerator\DocumentGeneratorProvider;
use ByTIC\DocumentGenerator\LetterDownloads\Models\LetterDownloads;
use ByTIC\DocumentGenerator\LetterFields\Models\LetterFields;
use ByTIC\DocumentGenerator\LetterIssuers\Models\LetterIssuers;
use ByTIC\DocumentGenerator\Letters\Models\Letters;
use ByTIC\DocumentGenerator\LetterStats\Models\LetterStats;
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

        self::assertSame('Letters', $translator->trans('letter-letters.labels.title'));
        self::assertSame('Letter fields', $translator->trans('letter-fields.labels.title'));
        self::assertSame('Preparing your letter', $translator->trans('letter-downloads.labels.loading.title'));
    }

    public function testEachModelResolvesItsControllerRootTranslations(): void
    {
        $models = [
            [Letters::class, 'Letters', 'Scrisori'],
            [LetterFields::class, 'Letter fields', 'Campuri scrisoare'],
            [LetterDownloads::class, 'Download letter', 'Descarca scrisoarea'],
            [LetterStats::class, 'Letter statistics', 'Statistici scrisori'],
            [LetterIssuers::class, 'Letter issuers', 'Emitenti scrisori'],
        ];

        foreach (['en' => 1, 'ro' => 2] as $locale => $titleIndex) {
            $translator = new Translator($locale);
            $translator->addLoader('php', new PhpFileLoader());
            $translator->addResource('php', PathsHelpers::resources('/lang/' . $locale), $locale);

            foreach ($models as $model) {
                $manager = new $model[0]();
                $manager->setTranslator($translator);
                self::assertSame($model[$titleIndex], $manager->getLabel('title'));
            }
        }
    }

    private function loadCatalog(string $locale): array
    {
        $catalog = [];
        foreach ([Letters::CONTROLLER, LetterFields::CONTROLLER, LetterDownloads::CONTROLLER, LetterStats::CONTROLLER, LetterIssuers::CONTROLLER] as $root) {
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