<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Letters\Actions\Manage;

use Bytic\Actions\Action;
use Bytic\Actions\Behaviours\HasSubject\HasSubject;
use ByTIC\DocumentGenerator\Letters\Models\Letter;
use ByTIC\DocumentGenerator\Letters\Models\LetterTrait;
use ByTIC\MediaLibrary\Exceptions\FileCannotBeAdded\FileUnacceptableForCollection;
use ByTIC\MediaLibrary\Media\Media;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use TCPDF;

/**
 *
 */
class UploadFromRequest extends Action
{
    use HasSubject;

    protected ?UploadedFile $uploadedFile = null;

    public function withUploadedFile(UploadedFile $uploadedFile): self
    {
        $this->uploadedFile = $uploadedFile;

        return $this;
    }

    /**
     * @return Media|string
     */
    public function handle()
    {
        $uploadedFile = $this->uploadedFile;
        if (!$uploadedFile instanceof UploadedFile) {
            throw new RuntimeException('The uploaded file is missing.');
        }

        /** @var LetterTrait $letter */
        $letter = $this->getSubject();
        $fileCollection = $letter->getFiles();

        if (!$uploadedFile->isValid()) {
            return $uploadedFile->getErrorMessage();
        }

        if (!$this->canOpenPdf($uploadedFile)) {
            return 'INVALID_PDF_CONTENT_ERROR';
        }

        try {
            $fileAdder = $letter->addFile($uploadedFile);
            $newMedia = $fileAdder->getMedia();
        } catch (FileUnacceptableForCollection $exception) {
            return $exception->violations->getMessageString();
        }

        foreach ($fileCollection as $name => $media) {
            if ($name != $newMedia->getName()) {
                $media->delete();
            }
        }

        return $newMedia;
    }

    protected function canOpenPdf(UploadedFile $uploadedFile): bool
    {
        $path = $uploadedFile->getRealPath();
        if (!$path || !is_file($path)) {
            return false;
        }

        $pdf = null;
        try {
            $pdf = Letter::newPdfBuilder($this->getSubject()->getPdfOrientation());
            $pdf->setSourceFile($path);

            return true;
        } catch (\Throwable $throwable) {
            return false;
        } finally {
            if ($pdf instanceof TCPDF) {
                $pdf->close();
            }
        }
    }
}
