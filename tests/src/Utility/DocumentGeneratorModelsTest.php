<?php

namespace ByTIC\DocumentGenerator\Tests\Utility;

use ByTIC\DocumentGenerator\LetterDownloads\Models\LetterDownloads;
use ByTIC\DocumentGenerator\LetterDownloads\Models\LetterDownload;
use ByTIC\DocumentGenerator\LetterFields\Models\LetterField;
use ByTIC\DocumentGenerator\LetterFields\Models\LetterFields;
use ByTIC\DocumentGenerator\LetterIssuers\Models\LetterIssuer;
use ByTIC\DocumentGenerator\LetterIssuers\Models\LetterIssuers;
use ByTIC\DocumentGenerator\Letters\Models\Letter;
use ByTIC\DocumentGenerator\Letters\Models\Letters;
use ByTIC\DocumentGenerator\LetterStats\Models\LetterStat;
use ByTIC\DocumentGenerator\LetterStats\Models\LetterStats;
use ByTIC\DocumentGenerator\Utility\DocumentGeneratorModels;
use Nip\Config\Config;
use Nip\Container\Container;
use PHPUnit\Framework\TestCase;

class DocumentGeneratorModelsTest extends TestCase
{
    public function testDefaultModelAccessorsAndControllers(): void
    {
        $container = Container::getInstance();
        $originalConfig = $container->get('config');
        $container->set('config', new Config([], true));

        try {
            $models = [
                ['letters', Letters::class, Letter::class, 'letter_letters', 'letter-letters'],
                ['letterFields', LetterFields::class, LetterField::class, 'letter_fields', 'letter-fields'],
                ['letterDownloads', LetterDownloads::class, LetterDownload::class, 'letter_downloads', 'letter-downloads'],
                ['letterStats', LetterStats::class, LetterStat::class, 'letter_stats', 'letter-stats'],
                ['letterIssuers', LetterIssuers::class, LetterIssuer::class, 'letter_issuers', 'letter-issuers'],
            ];

            foreach ($models as [$name, $class, $recordClass, $table, $controller]) {
                self::assertSame($class, DefaultDocumentGeneratorModels::{$name . 'Class'}());
                self::assertSame($table, DefaultDocumentGeneratorModels::{$name . 'Table'}());
                self::assertSame($table, (new $class())->generateTable());
                self::assertSame($table, (new $recordClass())->generateTable());
                self::assertSame($controller, (new $class())->getController());
            }
        } finally {
            $container->set('config', $originalConfig);
        }
    }

    public function testModelAndTableAccessorsHonorConfiguration(): void
    {
        $container = Container::getInstance();
        $originalConfig = $container->get('config');
        $container->set('config', new Config([
            'document-generator' => [
                'models' => ['letter_issuers' => LetterFields::class],
                'tables' => [
                    'letters' => 'custom_letters',
                    'letter_fields' => 'custom_fields',
                    'letter_downloads' => 'custom_downloads',
                    'letter_stats' => 'custom_stats',
                    'letter_issuers' => 'custom_issuers',
                ],
            ],
        ], true));

        try {
            self::assertSame(LetterFields::class, ConfiguredDocumentGeneratorModels::letterIssuersClass());
            self::assertSame('custom_letters', ConfiguredDocumentGeneratorModels::lettersTable());
            self::assertSame('custom_fields', ConfiguredDocumentGeneratorModels::letterFieldsTable());
            self::assertSame('custom_downloads', ConfiguredDocumentGeneratorModels::letterDownloadsTable());
            self::assertSame('custom_stats', ConfiguredDocumentGeneratorModels::letterStatsTable());
            self::assertSame('custom_issuers', ConfiguredDocumentGeneratorModels::letterIssuersTable());
        } finally {
            $container->set('config', $originalConfig);
        }
    }
}

class DefaultDocumentGeneratorModels extends DocumentGeneratorModels
{
}

class ConfiguredDocumentGeneratorModels extends DocumentGeneratorModels
{
}

