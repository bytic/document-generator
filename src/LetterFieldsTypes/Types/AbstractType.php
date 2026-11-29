<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\LetterFieldsTypes\Types;

use ByTIC\DocumentGenerator\LetterFields\Models\FieldTrait;
use ByTIC\DocumentGenerator\LetterFieldsTypes\Types\Behaviors\TextTypeTrait;

/**
 * Class AbstractType
 * @package ByTIC\DocumentGenerator\LetterFieldsTypes\Types
 *
 * @method FieldTrait getItem()
 */
abstract class AbstractType extends \ByTIC\Models\SmartProperties\Properties\Types\Generic
{
    use TextTypeTrait;

    /**
     * @param $model
     * @return null
     */
    public function getValue($model)
    {
        return null;
    }

    /**
     * @return string
     */
    public function providesTags()
    {
        return $this->getName();
    }

    /**
     * @return string
     */
    abstract public function getCategory();

    /**
     * @return mixed
     */
    protected function getFieldName()
    {
        return $this->getItem()->field;
    }
}
