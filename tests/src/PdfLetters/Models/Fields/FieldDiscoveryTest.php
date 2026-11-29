<?php

namespace ByTIC\DocumentGenerator\Tests\Letters\Models\Fields;

use ByTIC\DocumentGenerator\LetterFields\Models\LetterFields;
use ByTIC\DocumentGenerator\LetterFieldsTypes\Types\AbstractType;
use ByTIC\DocumentGenerator\LetterFieldsTypes\Types\Behaviors\BarcodeTypeTrait;
use ByTIC\DocumentGenerator\LetterFieldsTypes\FieldFolderBuilders;
use ByTIC\DocumentGenerator\Tests\AbstractTest;
use ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\FieldRecord;
use Nip\Config\Config;
use Nip\Container\Container;

class FieldDiscoveryTest extends AbstractTest
{
    private $originalConfig;

    protected function setUp(): void
    {
        $container = Container::getInstance();
        $this->originalConfig = $container->get('config');

        $config = $this->originalConfig->toArray();
        $config['document-generator']['fields']['discovery']['paths'] = [
            'discovered' => [
                'namespace' => 'ByTIC\\DocumentGenerator\\Tests\\Fixtures\\Models\\Letters\\Fields\\DiscoveredTypes',
                'path' => TEST_FIXTURE_PATH . '/Models/Letters/Fields/DiscoveredTypes',
            ],
            'additional' => [
                'namespace' => 'ByTIC\\DocumentGenerator\\Tests\\Fixtures\\Models\\Letters\\Fields\\AdditionalTypes',
                'path' => TEST_FIXTURE_PATH . '/Models/Letters/Fields/AdditionalTypes',
            ],
            'missing' => [
                'namespace' => 'ByTIC\\DocumentGenerator\\Tests\\Fixtures\\Models\\Letters\\Fields\\MissingTypes',
                'path' => TEST_FIXTURE_PATH . '/Models/Letters/Fields/MissingTypes',
            ],
        ];
        $container->set('config', new Config($config, true));
    }

    protected function tearDown(): void
    {
        Container::getInstance()->set('config', $this->originalConfig);
    }

    public function testDefaultTypeLocationAndClassesAreAutoloadable(): void
    {
        $config = require PROJECT_BASE_PATH . '/config/document-generator.php';
        $defaultTypes = $config['fields']['discovery']['paths']['document-generator'];

        self::assertSame('ByTIC\\DocumentGenerator\\LetterFieldsTypes\\Types', $defaultTypes['namespace']);
        self::assertSame(
            realpath(PROJECT_BASE_PATH . '/src/LetterFieldsTypes/Types'),
            realpath($defaultTypes['path'])
        );
        self::assertTrue(class_exists(AbstractType::class));
        self::assertTrue(class_exists(FieldFolderBuilders::class));
        self::assertTrue(trait_exists(BarcodeTypeTrait::class));
    }

    public function testDiscoversConfiguredFieldTypesAlongsideManagerTypes(): void
    {
        $types = $this->newManager()->getTypes();
        $typeClasses = array_map(static fn ($type) => get_class($type), $types);

        self::assertContains(
            \ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\Types\CodeField::class,
            $typeClasses
        );
        self::assertContains(
            \ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\DiscoveredTypes\MultiTagType::class,
            $typeClasses
        );
        self::assertContains(
            \ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\DiscoveredTypes\Nested\NestedTagType::class,
            $typeClasses
        );
        self::assertContains(
            \ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\AdditionalTypes\AlternateFieldType::class,
            $typeClasses
        );
        self::assertNotContains(
            \ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\DiscoveredTypes\NonInstantiableFieldType::class,
            $typeClasses
        );
        self::assertNotContains(
            \ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\DiscoveredTypes\UnrelatedClass::class,
            $typeClasses
        );
    }

    public function testMergeTagsResolveToTypesBoundToTheirFieldRecord(): void
    {
        $manager = $this->newManager();
        $firstType = $manager->getFieldTypeFromMergeTag('merge_first');
        $secondType = $manager->getFieldTypeFromMergeTag('merge_second');

        self::assertNotNull($firstType);
        self::assertSame($firstType, $secondType);
        self::assertNull($manager->getFieldTypeFromMergeTag('unknown_merge_tag'));

        $field = new FieldRecord();
        $field->setManager($manager);
        $field->field = 'merge_second';

        $type = $field->getType();

        self::assertInstanceOf(
            \ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\DiscoveredTypes\MultiTagType::class,
            $type
        );
        self::assertSame($field, $type->getItem());

        $field->field = 'unknown_merge_tag';
        self::assertNull($field->getTypeValue());
    }

    private function newManager(): LetterFields
    {
        return new class() extends LetterFields {
            public function getTypeItemsDirectory(): string
            {
                return TEST_FIXTURE_PATH . '/Models/Letters/Fields/Types';
            }

            public function getTypeItemsRootNamespace(): string
            {
                return 'ByTIC\\DocumentGenerator\\Tests\\Fixtures\\Models\\Letters\\Fields\\Types\\';
            }
        };
    }
}