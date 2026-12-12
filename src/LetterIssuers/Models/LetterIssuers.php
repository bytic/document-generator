<?php

declare(strict_types=1);

namespace ByTIC\DocumentGenerator\LetterIssuers\Models;

use ByTIC\DocumentGenerator\Base\Models\BaseManager;
use ByTIC\DocumentGenerator\Utility\DocumentGeneratorModels;
use ByTIC\DocumentGenerator\Utility\PackageConfig;
use Nip\Utility\Traits\SingletonTrait;

class LetterIssuers extends BaseManager
{
    public const TABLE = 'letter_issuers';
    public const CONTROLLER = 'letter-issuers';

    use SingletonTrait;

    public function getPrimaryKey(): string
    {
        return 'id';
    }

    public function generateTable(): string
    {
        return PackageConfig::tableName(DocumentGeneratorModels::LETTER_ISSUERS, static::TABLE);
    }
}
