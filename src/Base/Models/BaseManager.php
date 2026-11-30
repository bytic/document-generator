<?php

declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Base\Models;

use ByTIC\DocumentGenerator\Utility\PackageConfig;
use Nip\Records\RecordManager;

/**
 *
 */
abstract class BaseManager extends RecordManager
{
    use \ByTIC\Records\Behaviors\I18n\I18nRecordsTrait;

    public function generateTable(): string
    {
        $key = $this->getTableKey();
        $default = $this->defaultTableName();

        return PackageConfig::tableName($key, $default) ?? $default;
    }

    protected function getTableKey(): string
    {
        return strtolower((new \ReflectionClass($this))->getShortName());
    }

    protected function defaultTableName(): string
    {
        if (defined('static::TABLE')) {
            return static::TABLE;
        }

        return strtolower((new \ReflectionClass($this))->getShortName());
    }

    /**
     * @return string
     */
    public function getTranslateRoot()
    {
        return $this->getController();
    }

    protected function generateController(): string
    {
        if (defined('static::CONTROLLER')) {
            return static::CONTROLLER;
        }

        return $this->getTable();
    }
}
