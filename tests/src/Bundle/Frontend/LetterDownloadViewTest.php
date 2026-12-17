<?php

namespace ByTIC\DocumentGenerator\Tests\Bundle\Frontend;

use ByTIC\DocumentGenerator\Utility\PathsHelpers;
use Nip\Container\Utility\Container;
use Nip\I18n\Loader\PhpFileLoader;
use Nip\I18n\Translator;
use PHPUnit\Framework\TestCase;

class LetterDownloadViewTest extends TestCase
{
    public function testDownloadViewEscapesUrlsAndUsesTheConfiguredTranslations(): void
    {
        $container = Container::container();
        $previousTranslator = $container->has('translator') ? $container->get('translator') : null;
        $translator = new Translator('en');
        $translator->addLoader('php', new PhpFileLoader());
        $translator->addResource('php', PathsHelpers::resources('/lang/en'), 'en');
        $container->set('translator', $translator);

        try {
            $generationUrl = '/letters/generate?name="x"&value=<script>alert(1)</script>';
            $returnUrl = '/events/42?next=a&b=c';
            $expectedGenerationUrl = $generationUrl;
            $expectedReturnUrl = $returnUrl;
            $countdown = 3;
            ob_start();
            include PathsHelpers::views('/frontend/letter_downloads/download.php');
            $html = ob_get_clean();

            $escapedGenerationUrl = htmlspecialchars($expectedGenerationUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $escapedReturnUrl = htmlspecialchars($expectedReturnUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            self::assertStringContainsString('data-generation-url="' . $escapedGenerationUrl . '"', $html);
            self::assertStringContainsString('href="' . $escapedGenerationUrl . '"', $html);
            self::assertStringContainsString('data-return-url="' . $escapedReturnUrl . '"', $html);
            self::assertStringContainsString('Preparing your letter', $html);
            self::assertStringNotContainsString('<script>alert(1)</script>', $html);
        } finally {
            if ($previousTranslator) {
                $container->set('translator', $previousTranslator);
            } else {
                $container->set('translator', null);
            }
        }
    }

    public function testDownloadViewShowsRecaptchaFormWhenEnabled(): void
    {
        $container = Container::container();
        $previousTranslator = $container->has('translator') ? $container->get('translator') : null;
        $translator = new Translator('en');
        $translator->addLoader('php', new PhpFileLoader());
        $translator->addResource('php', PathsHelpers::resources('/lang/en'), 'en');
        $container->set('translator', $translator);

        try {
            $generationUrl = '/letters/generate?type=event&id_item=42';
            $returnUrl = '/events/42';
            $countdown = 3;
            $recaptchaEnabled = true;
            $captchaWidget = (new \ByTIC\OmniCaptcha\CaptchaManager([
                'provider' => 'turnstile',
                'providers' => ['turnstile' => ['site_key' => 'site&key']],
            ]))->render();
            $recaptchaFailed = false;
            ob_start();
            include PathsHelpers::views('/frontend/letter_downloads/download.php');
            $html = ob_get_clean();

            self::assertStringContainsString('<form method="post" action="' . $generationUrl . '"', $html);
            self::assertStringContainsString('class="cf-turnstile"', $html);
            self::assertStringContainsString('data-sitekey="site&amp;key"', $html);
            self::assertStringContainsString('challenges.cloudflare.com', $html);
            self::assertStringNotContainsString('https://www.google.com/recaptcha/api.js', $html);
            self::assertStringNotContainsString('letter-download-loading', $html);
        } finally {
            if ($previousTranslator) {
                $container->set('translator', $previousTranslator);
            } else {
                $container->set('translator', null);
            }
        }
    }
}