<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\DiscoveredTypes;

use ByTIC\DocumentGenerator\LetterFieldsTypes\Types\AbstractType;

/**
 *
 */
abstract class NonInstantiableFieldType extends AbstractType
{
    public function getCategory(): string
    {
        return 'custom';
    }
}