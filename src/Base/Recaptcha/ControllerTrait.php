<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Base\Recaptcha;

use ByTIC\DocumentGenerator\Utility\PackageConfig;
use ByTIC\OmniCaptcha\CaptchaManager;
use ByTIC\OmniCaptcha\Utility\Captcha;
use Throwable;

/**
 *
 */
trait ControllerTrait
{
    protected function getCaptchaWidget(): ?string
    {
        if (!$this->isRecaptchaEnabled()) {
            return null;
        }

        try {
            return $this->getRecaptchaManager()?->render();
        } catch (Throwable) {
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
            return $this->getRecaptchaManager()?->verifyRequest($this->getRequest())->isSuccess() ?? false;
        } catch (Throwable) {
            return false;
        }
    }

    protected function getRecaptchaManager(): ?CaptchaManager
    {
        if (!class_exists(Captcha::class)) {
            return null;
        }

        return Captcha::getManager();
    }

    protected function isRecaptchaEnabled(): bool
    {
        return PackageConfig::isRecaptchaEnabled();
    }
}
