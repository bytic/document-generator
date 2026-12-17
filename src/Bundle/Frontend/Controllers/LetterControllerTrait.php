<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Bundle\Frontend\Controllers;

use ByTIC\DocumentGenerator\Bundle\Frontend\Controllers\AbstractControllerTrait as BundleFrontendAbstractControllerTrait;
use ByTIC\DocumentGenerator\Base\Recaptcha\ControllerTrait as RecaptchaControllerTrait;
use ByTIC\DocumentGenerator\Letters\Models\LettersTrait;
use ByTIC\DocumentGenerator\Letters\Models\LetterTrait;
use ByTIC\DocumentGenerator\Utility\ViewUtility;
use Nip\Http\Response\Response;

/**
 * Trait FrontendLetterControllerTrait
 * @package ByTIC\DocumentGenerator\Letters
 *
 * @method LetterTrait getModelFromRequest()
 * @method LettersTrait getModelManager()
 */
trait LetterControllerTrait
{
    use BundleFrontendAbstractControllerTrait;
    use RecaptchaControllerTrait;

    public function download(): void
    {
        $recipient = $this->getLetterRecipientFromRequest();
        $payload = $this->payload();
        $payload->with(
            [
                'countdown' => 3,
                'generationUrl' => $this->getGenerationUrl($recipient),
                'returnUrl' => $this->getRecipientReturnUrl($recipient),
                'recaptchaEnabled' => $this->isRecaptchaEnabled(),
                'captchaWidget' => $this->getCaptchaWidget(),
                'recaptchaFailed' => $this->hasRecaptchaFailed(),
            ]
        );
        $payload->withFormat('html');
    }

    /**
     * @param $factory
     * @param $payload
     * @return Response
     */
    public function downloadHtmlResponse($factory, $payload): Response
    {
        $view = $this->getView();
        $this->populateView($view);
        $view->setBlock('content', $this->getDownloadViewPath());
        $factory->setView($view);
        $payload->headers->set('Content-Type', 'text/html');

        $response = $factory->view(
            $this->getLayoutPath(),
            $payload->data->all(),
            Response::HTTP_OK,
            $payload->headers->all()
        );
        $response->setCharset('utf-8');

        return $response;
    }

    public function generate()
    {
        $recipient = $this->getLetterRecipientFromRequest();

        if (!$this->isRecaptchaValid()) {
            $this->redirect($this->getDownloadUrl($recipient));
            return;
        }

        /** @var LetterTrait $diploma */
        $diploma = $this->getLetterFromRecipient($recipient);

        $this->generateDownload($diploma, $recipient);
    }

    protected function generateDownload($diploma, $recipient): void
    {
        $diploma->addDownload($recipient);

        $diploma->download($recipient);
        die();
    }

    protected function getGenerationUrl($recipient): string
    {
        $query = $this->getRequest()->query->all();
        $query = array_merge($query, $this->getLetterRecipientQuery($recipient));

        return $this->getModelManager()->compileURL('generate', $query);
    }

    protected function getDownloadUrl($recipient): string
    {
        $query = $this->getRequest()->query->all();
        $query = array_merge($query, $this->getLetterRecipientQuery($recipient));
        $query['recaptcha_failed'] = '1';

        return $this->getModelManager()->compileURL('download', $query);
    }

    protected function getLetterRecipientQuery($recipient): array
    {
        return [
            'type' => $recipient->getManager()->getMorphName(),
            'id_item' => $recipient->id,
        ];
    }

    protected function getRecipientReturnUrl($recipient): string
    {
        return $recipient->getURL();
    }

    protected function getDownloadViewPath(): string
    {
        return ViewUtility::NAME . '/letter_downloads/download';
    }

    /**
     * @return \Nip\Records\AbstractModels\Record
     */
    abstract protected function getLetterRecipientFromRequest();

    abstract protected function getLetterFromRecipient($recipient);
}
