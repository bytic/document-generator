<?php

namespace ByTIC\DocumentGenerator\Tests\Letters\Models\Letters;

use ByTIC\DocumentGenerator\Letters\Dto\Format;
use ByTIC\DocumentGenerator\Letters\Dto\Orientation;
use ByTIC\DocumentGenerator\Tests\AbstractTest;
use ByTIC\DocumentGenerator\Tests\Fixtures\Models\MediaRecords\MediaRecord;
use ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Letter;
use ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Letters;
use ByTIC\DocumentGenerator\Tests\Fixtures\Models\Recipients\Recipient;
use ByTIC\DocumentGenerator\PdfWriter\Tcpdf7;
use ByTIC\DocumentGenerator\PdfWriter\TextLine;
use ByTIC\MediaLibrary\Media\Media;
use Nip\Filesystem\File;
use setasign\Fpdi\Tcpdf\Fpdi;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use TCPDF;

/**
 * Class PdfLetterTraitTest
 * @package ByTIC\DocumentGenerator\Tests\Letters
 */
class PdfLetterTraitTest extends AbstractTest
{
    public function testPdfBuilderLoadsDefaultAndTextFonts()
    {
        $pdf = Letter::newPdfBuilder(Orientation::Landscape->pdfValue());
        self::assertInstanceOf(Tcpdf7::class, $pdf);
        $pdf->AddPage();
        $pdf->SetFont('freesans', '', 12);
        $pdf->Write(0, 'Test');

        self::assertStringStartsWith('%PDF-', $pdf->Output('output.pdf', 'S'));
    }

    public function testUploadFromRequestValid()
    {
        do {
            $letterId = random_int(1000000, 9999999);
            $targetDirectory = TEST_FIXTURE_PATH . '/files/letter_letters/' . $letterId;
        } while (file_exists($targetDirectory));

        $fileName = 'test original name ' . bin2hex(random_bytes(8)) . '.pdf';
        $targetFilePath = $targetDirectory . '/' . $fileName;

        $letter = new Letter();
        $letter->id = $letterId;

        $letter->setManager(Letters::instance());

        $uploadedFile = new UploadedFile(
            TEST_FIXTURE_PATH . '/files/file.pdf',
            $fileName,
            'application/pdf',
            null,
            true
        );

        try {
            $response = $letter->uploadFromRequest($uploadedFile);
            parent::assertInstanceOf(Media::class, $response);
            self::assertFileExists($targetFilePath);
        } finally {
            if (is_file($targetFilePath)) {
                unlink($targetFilePath);
            }
            if (is_dir($targetDirectory) && array_diff(scandir($targetDirectory), ['.', '..']) === []) {
                rmdir($targetDirectory);
            }
        }
    }

    public function testUploadFromRequestWithInvalidFileType()
    {
        $letter = new Letter();
        $letter->id = 10;

        $letter->setManager(Letters::instance());

        $uploadedFile = new UploadedFile(
            TEST_FIXTURE_PATH . '/files/file.pdf',
            'test original name.doc',
            null,
            null,
            true
        );

        $response = $letter->uploadFromRequest($uploadedFile);
        parent::assertSame('INVALID_MIME_TYPE_ERROR', $response);
    }

    public function testUploadFromRequestWithInvalidPdfContent()
    {
        $letter = new Letter();
        $letter->id = 10;

        $letter->setManager(Letters::instance());

        $uploadedFile = new UploadedFile(
            TEST_FIXTURE_PATH . '/files/not-a-pdf.txt',
            'broken.pdf',
            'application/pdf',
            null,
            true
        );

        $response = $letter->uploadFromRequest($uploadedFile);
        parent::assertSame('INVALID_PDF_CONTENT_ERROR', $response);
    }

    public function testLetterOrientation(): void
    {
        $letter = new Letter();
        self::assertSame('L', $letter->getPdfOrientation());

        $letter->setOrientation('P');
        self::assertSame(Orientation::Portrait, $letter->getOrientation());
        self::assertSame('p', $letter->toArray()['orientation']);
        self::assertSame('P', $letter->getPdfOrientation());

        $letter->setOrientation(null);
        self::assertSame(Orientation::Landscape, $letter->getOrientation());

        $letter->orientation = Orientation::Portrait;
        self::assertSame(Orientation::Portrait, $letter->orientation);
        self::assertSame('p', $letter->toArray()['orientation']);

        $letter->setAttribute('orientation', 'invalid');
        self::assertSame(Orientation::Landscape, $letter->getOrientation());
    }

    public function testLetterFormat(): void
    {
        $letter = new Letter();
        self::assertSame(Format::A4, $letter->getFormat());

        $letter->setFormat(' a3 ');
        self::assertSame(Format::A3, $letter->getFormat());
        self::assertSame('A3', $letter->toArray()['format']);
        self::assertSame('A3', $letter->getPdfFormat());

        $letter->setFormat(null);
        self::assertSame('A4', $letter->toArray()['format']);

        $letter->format = Format::A3;
        self::assertSame(Format::A3, $letter->format);
        self::assertSame('A3', $letter->toArray()['format']);

        $letter->setAttribute('format', 'invalid');
        self::assertSame(Format::A4, $letter->getFormat());
    }

    public function testGenerateNewPdfObj()
    {
        $letter = new class() extends Letter {
            public Media $mockedFile;

            public function getFile()
            {
                return $this->mockedFile;
            }
        };
        $letter->id = 99;
        $letter->setAttribute('orientation', null);
        $letter->setAttribute('format', null);

        $mediaFile = new Media();
        $mediaFile->setFile(new File($letter->getMediaFilesystemDisk(), '/files/file.pdf'));
        $letter->mockedFile = $mediaFile;

        $letter->setManager(Letters::instance());

        $pdf = $letter->generateNewPdfObj();
        self::assertGreaterThan(0, $pdf->getNumPages());

        $field = new class {
            public $x = 10;
            public $y = 10;
            public $size = 12;
            public $align = 'left';

            public function getPage(): int
            {
                return 1;
            }

            public function getColorArray(): array
            {
                return [0, 0, 0];
            }

            public function getMetaData($name)
            {
                return null;
            }
        };
        TextLine::fromField($field, 'Imported PDF field', $pdf)->write();

        $output = $pdf->Output('output.pdf', 'S');

        parent::assertStringStartsWith('%PDF-1.7', $output);
        parent::assertStringContainsString('%%EOF', $output);
    }

    public function testGenerateFileWithMediaObject()
    {
        $letter = new class() extends Letter {
            public Media $mockedFile;

            public function getFile()
            {
                return $this->mockedFile;
            }

            public function getLetterFields()
            {
                return [];
            }
        };

        $letter->setManager(Letters::instance());
        $letter->id = 99;
        $letter->setOrientation(Orientation::Landscape);
        $letter->setFormat(Format::A4);

        $mediaFile = new Media();
        $mediaFile->setFile(new File($letter->getMediaFilesystemDisk(), '/files/file.pdf'));
        $letter->mockedFile = $mediaFile;

        $recipient = new Recipient();
        $mediaRecord = new class() extends MediaRecord {
            public function addFileFromContent($content, $name)
            {
                return null;
            }
        };

        $pdf = $letter->generateFile($recipient, $mediaRecord);
        self::assertInstanceOf(TCPDF::class, $pdf);
        if (class_exists(\Com\Tecnick\Pdf\Tcpdf::class)) {
            self::assertInstanceOf(Tcpdf7::class, $pdf);
        } else {
            self::assertInstanceOf(Fpdi::class, $pdf);
        }
    }
}
