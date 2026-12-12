<?php

declare(strict_types=1);

namespace ByTIC\DocumentGenerator\LetterStats\Models;

use ByTIC\DocumentGenerator\Base\Models\BaseManager;
use ByTIC\DocumentGenerator\LetterStats\Models\StatsTrait;
use ByTIC\DocumentGenerator\Utility\DocumentGeneratorModels;
use ByTIC\DocumentGenerator\Utility\PackageConfig;
use Nip\Utility\Traits\SingletonTrait;

class LetterStats extends BaseManager
{
    public const TABLE = 'letter_stats';
    public const CONTROLLER = 'letter-stats';

    use StatsTrait;
    use SingletonTrait;

    public function getPrimaryKey(): string
    {
        return 'id';
    }

    public function generateTable(): string
    {
        return PackageConfig::tableName(DocumentGeneratorModels::LETTER_STATS, static::TABLE);
    }
}
