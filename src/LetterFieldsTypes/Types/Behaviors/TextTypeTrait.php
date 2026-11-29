<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\LetterFieldsTypes\Types\Behaviors;

use ByTIC\DocumentGenerator\PdfWriter\TextLine;
use Nip\Records\Traits\AbstractTrait\RecordTrait as Record;
use TCPDF;

/**
 * Trait TextTypeTrait
 * @package ByTIC\DocumentGenerator\LetterFieldsTypes\Types
 */
trait TextTypeTrait
{
    /**
     * @param TCPDF $pdf
     * @param Record $model
     */
    public function addToPdf($pdf, $model)
    {
        TextLine::fromField($this->getItem(), $this->getItem()->getValue($model), $pdf)
            ->write();
    }
}
