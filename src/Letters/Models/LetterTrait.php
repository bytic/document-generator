<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Letters\Models;

use ByTIC\DocumentGenerator\Helpers;
use ByTIC\DocumentGenerator\LetterDownloads\Models\DownloadsTrait;
use ByTIC\DocumentGenerator\LetterFields\Models\FieldTrait;
use ByTIC\DocumentGenerator\Letters\Actions\Manage\UploadFromRequest;
use ByTIC\DocumentGenerator\Letters\Dto\Format;
use ByTIC\DocumentGenerator\Letters\Dto\Orientation;
use ByTIC\DocumentGenerator\PdfWriter\DrawGuidelines;
use ByTIC\DocumentGenerator\PdfWriter\Tcpdf7;
use ByTIC\MediaLibrary\HasMedia\HasMediaTrait;
use ByTIC\MediaLibrary\HasMedia\Interfaces\HasMedia;
use ByTIC\MediaLibrary\Media\Media;
use ByTIC\MediaLibrary\MediaRepository\MediaRepository;
use ByTIC\Records\Behaviors\HasForms\HasFormsRecordTrait;
use ByTIC\Records\Behaviors\HasSerializedOptions\HasSerializedOptionsRecordTrait;
use DateTime;
use Nip\Records\AbstractModels\RecordManager;
use Nip\Records\Locator\ModelLocator;
use Nip\Records\Record;
use Nip\Records\Traits\AbstractTrait\RecordTrait as AbstractRecordTrait;
use setasign\Fpdi;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use TCPDF;

/**
 * Class LetterTrait
 * @package ByTIC\DocumentGenerator\Letters
 *
 * @method FieldTrait[] getLetterFields()
 *
 * @property int $id_item
 * @property string $type
 * @property-read Orientation $orientation
 * @property-write Orientation|string|null $orientation
 * @property-read Format $format
 * @property-write Format|string|null $format
 */
trait LetterTrait
{
    use AbstractRecordTrait;
    use HasMediaTrait;
    use HasFormsRecordTrait;
    use HasSerializedOptionsRecordTrait;

    public function getOrientation(): Orientation
    {
        return Orientation::normalize($this->getAttribute('orientation'));
    }

    public function setOrientation(Orientation|string|null $orientation): void
    {
        $this->setAttribute('orientation', Orientation::normalize($orientation)->value);
    }

    public function getPdfOrientation(): string
    {
        return $this->getOrientation()->pdfValue();
    }

    public function getFormat(): Format
    {
        return Format::normalize($this->getAttribute('format'));
    }

    public function setFormat(Format|string|null $format): void
    {
        $this->setAttribute('format', Format::normalize($format)->value);
    }

    public function getPdfFormat(): string
    {
        return $this->getFormat()->pdfValue();
    }

    /**
     * @return string
     */
    public function getName()
    {
        return $this->getManager()->getLabel('title.singular') . ' #' . $this->id;
    }

    /**
     * @inheritDoc
     */
    public function insert()
    {
        $this->serializeOptions();
        return parent::insert();
    }

    /**
     * @inheritDoc
     */
    public function update()
    {
        $this->serializeOptions();
        return parent::update();
    }

    /**
     * @return bool
     */
    public function hasFile()
    {
        return $this->getFile() instanceof Media;
    }

    /**
     * @return bool|Media
     */
    public function getFile()
    {
        $files = $this->getFiles();
        if (count($files) == 1) {
            return $files->first();
        }

        return false;
    }

    /**
     * @return mixed
     */
    public function delete()
    {
        $this->deleteLetters();

        /** @noinspection PhpUndefinedClassInspection */
        return parent::delete();
    }

    public function deleteLetters()
    {
        $this->getFiles()->delete();
    }

    public function downloadExample($modelExample = null)
    {
        $model = $modelExample ?: $this->getModelExample();
        /** @noinspection PhpUndefinedFieldInspection */
        $model->demo = true;

        $this->download($model);
    }

    /**
     * @param AbstractRecordTrait $model
     */
    public function download($model)
    {
        $pdf = $this->generatePdfObj($model);

        $pdf->Output($this->getFileNameFromModel($model) . '.pdf', 'D');
        die();
    }

    public function downloadBlank()
    {
        $file = $this->getFile();
        $model = $this->getModelExample();
        $name = $this->getFileNameFromModel($model) . '.pdf';

        header('Content-Type: application/pdf');
        header('Content-Description: File Transfer');
        header('Cache-Control: private, must-revalidate, post-check=0, pre-check=0, max-age=1');
        header('Pragma: public');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Content-Disposition: attachment; filename="' . $name . '";');
        header("Content-Transfer-Encoding: Binary");
        echo $file->read();
        die();
    }

    /**
     * @param Record $recipient
     */
    public function addDownload($recipient)
    {
        /** @var DownloadsTrait $downloadsManager */
        $downloadsManager = $this->getManager()->getRelation('Downloads')->getWith();
        $downloadsManager->createForRecipient($recipient, $this);
    }

    /**
     * @param $model
     * @param $output
     * @return bool|Fpdi|TCPDF
     */
    public function generateFile($model, $output = null)
    {
        $pdf = $this->generatePdfObj($model);

        if ($model->demo === true) {
            DrawGuidelines::forPdf($pdf)->draw();
        }
        $fileName = $this->getFileNameFromModel($model) . '.pdf';
        if (is_string($output) && is_dir($output)) {
            return $pdf->Output($output . $fileName, 'F');
        }
        if ($output instanceof HasMedia) {
            /** @var HasMediaTrait $output */
            $output->addFileFromContent(
                $pdf->Output($fileName, 'S'),
                $fileName
            );
        }
        return $pdf;
    }

    /**
     * @param AbstractRecordTrait $model
     * @return FPDI|TCPDF
     */
    public function generatePdfObj($model)
    {
        $pdf = $this->generateNewPdfObj();

        /** @noinspection PhpUndefinedFieldInspection */
        if ($model->demo === true) {
            DrawGuidelines::forPdf($pdf)->draw();
        }

        $this->addFieldsToPDF($pdf, $model);

        return $pdf;
    }

    public function getEditorPayload(): array
    {
        return [
            'pdfSource' => $this->getEditorPdfSource(),
            'pages' => $this->getEditorPages(),
            'fields' => $this->getEditorFields(),
            'availableFields' => $this->getAvailableEditorFields(),
        ];
    }

    public function getEditorPages(): array
    {
        $pdf = $this->generateNewPdfObj();
        $pages = [];
        $pageCount = $pdf->getNumPages();
        for ($page = 1; $page <= $pageCount; $page++) {
            $pdf->setPage($page);
            $pages[] = [
                'number' => $page,
                'width' => (float)$pdf->getPageWidth(),
                'height' => (float)$pdf->getPageHeight(),
            ];
        }
        if ($pageCount > 0) {
            $pdf->setPage(1);
        }

        return $pages;
    }

    public function getEditorFields(): array
    {
        $fields = [];
        foreach ($this->getLetterFields() as $field) {
            $fields[] = $field->toEditorArray();
        }

        return $fields;
    }

    public function getEditorPdfSource(): string
    {
        $file = $this->getFile();
        if (!$file) {
            return '';
        }

        // Served via URL: large data: URIs (>2MB) render blank in Chromium's PDF viewer iframe.
        return $this->compileURL('editorPdf');
    }

    public function getAvailableEditorFields(): array
    {
        $manager = $this->getLetterFieldsManager();
        $mergeFields = $manager->getMergeFields();
        $counters = $this->getEditorFieldCounters();
        $data = [];
        foreach ($mergeFields as $category => $fields) {
            $categoryFields = [];
            foreach ($fields as $field) {
                $categoryFields[] = [
                    'name' => $field,
                    'label' => translator()->trans($field),
                    'type' => $manager->getFieldTypeFromMergeTag($field),
                    'count' => $counters[$field] ?? 0,
                ];
            }
            $data[] = [
                'name' => $category,
                'label' => translator()->trans($category),
                'fields' => $categoryFields,
            ];
        }

        return $data;
    }

    public function syncEditorFields(array $fields): array
    {
        $manager = $this->getLetterFieldsManager();
        $existingFields = [];
        foreach ($this->getLetterFields() as $field) {
            if (isset($field->id)) {
                $existingFields[(int)$field->id] = $field;
            }
        }

        $persisted = [];
        $submittedIds = [];
        foreach ($fields as $definition) {
            if (!is_array($definition) || empty($definition['field'])) {
                continue;
            }

            $fieldId = isset($definition['id']) ? (int)$definition['id'] : 0;
            $isExisting = $fieldId > 0 && isset($existingFields[$fieldId]);
            $field = $isExisting ? $existingFields[$fieldId] : $manager->getNew();

            if (!$isExisting) {
                $field->populateFromLetter($this);
            }

            $field->fillFromEditorData($definition);
            if ($isExisting) {
                $field->save();
            } else {
                $field->insert();
            }

            if (isset($field->id)) {
                $submittedIds[(int)$field->id] = true;
            }
            $persisted[] = $field->toEditorArray();
        }

        foreach ($existingFields as $fieldId => $field) {
            if (!isset($submittedIds[$fieldId])) {
                $field->delete();
            }
        }

        return $persisted;
    }

    /**
     * @return Fpdi\Tcpdf\Fpdi|Tcpdf7
     * @throws Fpdi\PdfParser\CrossReference\CrossReferenceException
     * @throws Fpdi\PdfParser\Filter\FilterException
     * @throws Fpdi\PdfParser\PdfParserException
     * @throws Fpdi\PdfParser\Type\PdfTypeException
     * @throws Fpdi\PdfReader\PdfReaderException
     */
    public function generateNewPdfObj()
    {
        $orientation = $this->getPdfOrientation();
        $format = $this->getPdfFormat();
        $pdf = static::newPdfBuilder($orientation);

        $mediaFile = $this->getFile();
        $source = $this->getPdfSource($mediaFile);
        if ($source === null) {
            return $pdf;
        }

        $shouldDeleteSource = is_string($source);
        $pageCount = 0;
        try {
            $pageCount = $pdf->setSourceFile($source);
            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $tplidx = $pdf->importPage($pageNo, '/MediaBox');

                $pdf->AddPage($orientation, $format);
                $pdf->useTemplate($tplidx);
                $pdf->endPage();
            }
            $pdf->setPage(1);
        } finally {
            if ($shouldDeleteSource) {
                @unlink($source);
            }
        }

        return $pdf;
    }

    /**
     * @param mixed $mediaFile
     * @return resource|string|null
     */
    protected function getPdfSource($mediaFile)
    {
        if (!$mediaFile) {
            return null;
        }

        $stream = $mediaFile->getFile()->readStream();
        if (is_resource($stream)) {
            $metadata = stream_get_meta_data($stream);
            if (!empty($metadata['seekable'])) {
                if (!rewind($stream)) {
                    return null;
                }

                return $stream;
            }

            $contents = stream_get_contents($stream);
            if (!is_string($contents)) {
                return null;
            }

            return $this->temporaryPdfFileFromContents($contents);
        }

        $contents = $mediaFile->read();
        if (!is_string($contents) || $contents === '') {
            return null;
        }

        return $this->temporaryPdfFileFromContents($contents);
    }

    /**
     * @param string $contents
     * @return string|null
     */
    protected function temporaryPdfFileFromContents(string $contents)
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'fpdi_');
        if ($tmpFile === false) {
            return null;
        }

        if (file_put_contents($tmpFile, $contents) === false) {
            @unlink($tmpFile);

            return null;
        }

        return $tmpFile;
    }

    /**
     * @param mixed ...$params
     * @return Fpdi\Tcpdf\Fpdi|Tcpdf7
     */
    public static function newPdfBuilder(...$params)
    {
        if (class_exists(\Com\Tecnick\Pdf\Tcpdf::class)
            && method_exists(\Com\Tecnick\Pdf\Tcpdf::class, 'setImportSourceData')) {
            $pdf = new Tcpdf7(...$params);
        } else {
            $pdf = new Fpdi\Tcpdf\Fpdi(...$params);
        }
        $pdf->setPrintHeader(false);
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor(Helpers::author());

        return $pdf;
    }

    /**
     * @return AbstractRecordTrait
     */
    public function getItem()
    {
        $manager = $this->getItemsManager();

        return $manager->findOne($this->id_item);
    }

    /**
     * @param UploadedFile $uploadedFile
     * @return string|Media
     */
    public function uploadFromRequest(UploadedFile $uploadedFile)
    {
        return UploadFromRequest::for($this)->withUploadedFile($uploadedFile)->handle();
    }

    public function getItemsManager(): RecordManager
    {
        return ModelLocator::get($this->type);
    }

    /**
     * @return AbstractRecordTrait
     */
    abstract public function getModelExample();

    /**
     * @return DateTime
     */
    abstract public function getIssueDate(): DateTime;

    /**
     * @param $pdf
     * @param $model
     */
    protected function addFieldsToPDF($pdf, $model)
    {
        /** @var FieldTrait[] $fields */
        $fields = $this->getLetterFields();
        foreach ($fields as $field) {
            $field->addToPdf($pdf, $model);
        }
    }

    /**
     * @return string
     */
    protected function getFileNameDefault()
    {
        return 'letter';
    }

    /** @noinspection PhpUnusedParameterInspection
     * @param $model
     * @return string
     */
    protected function getFileNameFromModel($model)
    {
        return $this->getFileNameDefault();
    }

    /**
     * @param MediaRepository $mediaRepository
     * @return MediaRepository
     */
    protected function hydrateMediaRepositoryCustom($mediaRepository)
    {
        $filesCollection = $mediaRepository->getCollection('files');
        $filesCollection->getConstraint()->mimeTypes = ['application/pdf'];
        return $mediaRepository;
    }

    protected function getLetterFieldsManager()
    {
        return $this->getManager()->getRelation('LetterFields')->getWith();
    }

    protected function getEditorFieldCounters(): array
    {
        $counters = [];
        foreach ($this->getLetterFields() as $field) {
            $counters[$field->field] = ($counters[$field->field] ?? 0) + 1;
        }

        return $counters;
    }
}
