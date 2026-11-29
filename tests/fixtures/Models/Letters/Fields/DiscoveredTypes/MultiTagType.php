<?php

namespace ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\DiscoveredTypes;

use ByTIC\DocumentGenerator\LetterFieldsTypes\Types\AbstractType;

class MultiTagType extends AbstractType
{
    public function getCategory()
    {
        return 'custom';
    }

    public function providesTags()
    {
        return ['merge_first', 'merge_second'];
    }
}