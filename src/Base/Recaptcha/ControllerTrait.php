<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Base\Recaptcha;

use ByTIC\GoogleRecaptcha\Utility\GoogleRecaptcha;

trait ControllerTrait
{
    protected function getRecaptchaSiteKey(): ?string
    {
        if (!$this->isRecaptchaEnabled()) {
            return null;
        }

        try {
            $recaptchaManager = $this->getRecaptchaManager();

            return $recaptchaManager ? $recaptchaManager->getSiteKey() : null;
        } catch (\Throwable $exception) {
            return null;
        }
    }

    protected function hasRecaptchaFailed(): bool
    {
        return $this->getRequest()->query->get('recaptcha_failed') === '1';
    }

    protected function isRecaptchaValid(): bool
    {
        if (!$this->isRecaptchaEnabled()) {
            return true;
        }

        try {
            $recaptchaManager = $this->getRecaptchaManager();
            $response = $this->getRequest()->request->get('g-recaptcha-response');

            return $recaptchaManager !== null
                && is_string($response)
                && trim($response) !== ''
                && $recaptchaManager->verify($response)->isSuccess();
        } catch (\Throwable $exception) {
            return false;
        }
    }

    protected function getRecaptchaManager()
    {
        if (!class_exists(GoogleRecaptcha::class)) {
            return null;
        }

        return GoogleRecaptcha::getManager();
    }

    protected function isRecaptchaEnabled(): bool
    {
        return function_exists('config') && config('document-generator.recaptcha.enabled', false) === true;
    }
}