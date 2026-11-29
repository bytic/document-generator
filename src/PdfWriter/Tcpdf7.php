<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\PdfWriter;

use RuntimeException;
use TCPDF;

class Tcpdf7 extends TCPDF
{
    protected ?string $sourceId = null;

    public function setSourceFile($source): int
    {
        if (is_resource($source)) {
            $contents = stream_get_contents($source);
        } elseif (is_string($source) && is_file($source)) {
            $contents = file_get_contents($source);
        } else {
            throw new RuntimeException('The PDF source must be a readable file or stream.');
        }

        if (!is_string($contents)) {
            throw new RuntimeException('The PDF source could not be read.');
        }

        $this->sourceId = $this->engine()->setImportSourceData($contents);

        return $this->engine()->getSourcePageCount($this->sourceId);
    }

    public function importPage($pageNumber, $box = '/MediaBox')
    {
        if ($this->sourceId === null) {
            throw new RuntimeException('A PDF source must be set before importing a page.');
        }

        return $this->engine()->importPage($this->sourceId, (int) $pageNumber, [
            'box' => trim((string) $box, '/'),
        ]);
    }

    public function useTemplate($template, $x = 0, $y = 0, $width = null, $height = null, $adjustPageSize = false)
    {
        return $this->engine()->useImportedPage(
            $template,
            (float) $x,
            (float) $y,
            is_numeric($width) ? (float) $width : null,
            is_numeric($height) ? (float) $height : null
        );
    }
}