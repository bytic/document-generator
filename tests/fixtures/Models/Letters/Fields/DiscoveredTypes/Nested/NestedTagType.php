<?php

namespace ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\DiscoveredTypes\Nested;

use ByTIC\DocumentGenerator\LetterFieldsTypes\Types\AbstractType;

class NestedTagType extends AbstractType
{
    public function getCategory()
    {
        return 'custom';
    }
}