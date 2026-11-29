<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator;

use ByTIC\DocumentGenerator\Letters\Console\DownloadStatsProcess;
use ByTIC\DocumentGenerator\Letters\LettersManager;
use ByTIC\DocumentGenerator\Utility\PackageConfig;
use ByTIC\DocumentGenerator\Utility\PathsHelpers;
use ByTIC\PackageBase\BaseBootableServiceProvider;

/**
 * Class DocumentGeneratorProvider
 * @package ByTIC\DocumentGenerator
 */
class DocumentGeneratorProvider extends BaseBootableServiceProvider
{
    public const NAME = 'document-generator';

    /**
     * @inheritdoc
     */
    public function provides()
    {
        return ['dg.letters.manager'];
    }

    /**
     * @inheritdoc
     */
    public function register()
    {
        $this->registerLettersManager();
    }

    protected function registerLettersManager()
    {
        $this->getContainer()->share('dg.letters.manager', function () {
            return new LettersManager();
        });
    }

    protected function translationsPath(): ?string
    {
        return PathsHelpers::resources('/lang');
    }

    protected function registerCommands()
    {
        $this->commands(
            DownloadStatsProcess::class
        );
    }

    public function migrations(): ?string
    {
        if (!PackageConfig::shouldRunMigrations()) {
            return null;
        }

        return PathsHelpers::migrations();
    }
}
