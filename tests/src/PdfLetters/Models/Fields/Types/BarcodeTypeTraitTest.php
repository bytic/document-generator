<?php

namespace ByTIC\DocumentGenerator\Tests\Letters\Models\Fields\Types;

use ByTIC\DocumentGenerator\Tests\AbstractTest;
use ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\FieldRecord;
use ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Fields\Types\CodeField;
use ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Letter;
use Nip\Records\Record;

/**
 * Class BarcodeTypeTraitTest
 * @package ByTIC\DocumentGenerator\Tests\Letters\Fields\Types
 */
class BarcodeTypeTraitTest extends AbstractTest
{
    public function test_addToPdf()
    {
        $pdf = Letter::newPdfBuilder();
        $pdf->AddPage();
        $codeField = new CodeField();

        $field = new FieldRecord();
        $field->x = 50;
        $field->y = 50;
        $field->field = 'CODE';
        $codeField->setItem($field);

        $model = new Record();
        $codeField->addToPdf($pdf, $model);
        $output = $pdf->Output('output.pdf', 'S');

        $blankPdf = Letter::newPdfBuilder();
        $blankPdf->AddPage();
        $blankOutput = $blankPdf->Output('output.pdf', 'S');

        self::assertStringStartsWith('%PDF-', $output);
        self::assertStringContainsString('%%EOF', $output);
        self::assertGreaterThan(strlen($blankOutput) + 100, strlen($output));
    }
}
