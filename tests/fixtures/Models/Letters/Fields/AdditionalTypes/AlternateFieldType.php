<?php

namespace ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\AdditionalTypes;

use ByTIC\DocumentGenerator\LetterFieldsTypes\Types\AbstractType;

class AlternateFieldType extends AbstractType
{
    public function getCategory()
    {
        return 'custom';
    }
}