<?php

declare(strict_types=1);

namespace ByTIC\DocumentGenerator\LetterFields\Models;

use ByTIC\DocumentGenerator\Base\Models\BaseManager;
use ByTIC\DocumentGenerator\Letters\Models\Letters;
use ByTIC\DocumentGenerator\Utility\DocumentGeneratorModels;
use ByTIC\DocumentGenerator\Utility\PackageConfig;
use Nip\Utility\Traits\SingletonTrait;

/**
 *
 */
class LetterFields extends BaseManager
{
    public const TABLE = 'letter_fields';
    public const CONTROLLER = 'letter-fields';

    use FieldsTrait;
    use SingletonTrait;

    public function getPrimaryKey(): string
    {
        return 'id';
    }

    public function generateTable(): string
    {
        return PackageConfig::tableName(DocumentGeneratorModels::LETTER_FIELDS, static::TABLE);
    }

    public function getLetterManager()
    {
        return Letters::instance();
    }
}
