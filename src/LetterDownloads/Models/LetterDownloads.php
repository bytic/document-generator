<?php

declare(strict_types=1);

namespace ByTIC\DocumentGenerator\LetterDownloads\Models;

use ByTIC\DocumentGenerator\Base\Models\BaseManager;
use ByTIC\DocumentGenerator\LetterDownloads\Models\DownloadsTrait;
use ByTIC\DocumentGenerator\Utility\DocumentGeneratorModels;
use ByTIC\DocumentGenerator\Utility\PackageConfig;
use Nip\Utility\Traits\SingletonTrait;

/**
 *
 */
class LetterDownloads extends BaseManager
{
    public const TABLE = 'letter_downloads';
    public const CONTROLLER = 'letter-downloads';

    use DownloadsTrait;
    use SingletonTrait;

    public function getPrimaryKey(): string
    {
        return 'id';
    }

    public function generateTable(): string
    {
        return PackageConfig::tableName(DocumentGeneratorModels::LETTER_DOWNLOADS, static::TABLE);
    }
}
