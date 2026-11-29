<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\LetterFieldsTypes;

use ByTIC\Models\SmartProperties\Definitions\Builders\FolderBuilders;
use ReflectionClass;

/**
 *
 */
class FieldFolderBuilders extends FolderBuilders
{
    protected function getItemsFromFiles(): array
    {
        $directories = $this->definition->getPropertiesNamespaces();
        $configuredPaths = function_exists('config')
            ? config('document-generator.fields.discovery.paths', [])
            : [];
        if (is_object($configuredPaths) && method_exists($configuredPaths, 'toArray')) {
            $configuredPaths = $configuredPaths->toArray();
        }

        foreach ((array)$configuredPaths as $configuredPath) {
            if (is_object($configuredPath) && method_exists($configuredPath, 'toArray')) {
                $configuredPath = $configuredPath->toArray();
            }
            if (!is_array($configuredPath)) {
                continue;
            }

            $namespace = $configuredPath['namespace'] ?? null;
            $directory = $configuredPath['path'] ?? null;
            if (!is_string($namespace) || !is_string($directory)) {
                continue;
            }

            $directories[rtrim($namespace, '\\') . '\\'] = $directory;
        }

        $items = [];
        foreach ($directories as $namespace => $directory) {
            if (!is_dir($directory)) {
                continue;
            }
            $items = array_merge($items, $this->getItemsFromDirectory($directory, $namespace));
        }

        return $items;
    }

    protected function checkPropertyClass($class): ?string
    {
        $class = parent::checkPropertyClass($class);
        if ($class === null) {
            return null;
        }

        return (new ReflectionClass($class))->isInstantiable() ? $class : null;
    }
}