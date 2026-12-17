# bytic/document-generator

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/document-generator.svg?style=flat-square)](https://packagist.org/packages/bytic/document-generator)
[![Latest Stable Version](https://poser.pugx.org/bytic/document-generator/v/stable)](https://packagist.org/packages/bytic/document-generator)
[![Latest Unstable Version](https://poser.pugx.org/bytic/document-generator/v/unstable)](https://packagist.org/packages/bytic/document-generator)

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Build Status](https://img.shields.io/travis/ByTIC/document-generator/master.svg?style=flat-square)](https://travis-ci.org/ByTIC/document-generator)
[![SensioLabsInsight](https://img.shields.io/sensiolabs/i/1d883a78-08d3-465f-ac5a-c916c01b9603.svg?style=flat-square)](https://insight.sensiolabs.com/projects/1d883a78-08d3-465f-ac5a-c916c01b9603)
[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/document-generator.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/document-generator)
[![StyleCI](https://styleci.io/repos/87421067/shield?branch=master)](https://styleci.io/repos/87421067)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/document-generator.svg?style=flat-square)](https://packagist.org/packages/bytic/document-generator)

### Models

Each model manager exposes `TABLE` and `CONTROLLER` constants for its default table and controller names. `DocumentGeneratorModels` provides manager, class, and table accessors such as `letters()`, `lettersClass()`, and `lettersTable()`, honoring the `models` and `tables` configuration mappings.

The fields, downloads, stats, and issuers managers use hyphenated controller names (for example, `letter-fields`); their default table names remain underscore-separated.

### Field type discovery

Field types are discovered recursively from the folders configured under `fields.discovery.paths` in `config/document-generator.php`. Each entry must provide a PSR-4 namespace and its matching folder path; discovered classes must be autoloadable and extend `ByTIC\DocumentGenerator\LetterFieldsTypes\Types\AbstractType`.

```php
'fields' => [
    'discovery' => [
        'paths' => [
            'custom' => [
                'namespace' => 'App\\DocumentFields\\Types',
                'path' => '/path/to/app/DocumentFields/Types',
            ],
        ],
    ],
],
```

Types may return one or more merge tags from `providesTags()`. A field record stores the merge tag and resolves it to its discovered type when `getType()` is called.

### Admin letter parent panel

The reusable admin parent panel is available at `resources/views/admin/letter-parents/modules/panels/item-letter.php`. Add `ByTIC\DocumentGenerator\Bundle\Admin\Controllers\LetterParentControllerTrait` to a parent admin controller to register the admin views and expose `prepareLetterParentView($item)`. Call this method from the controller's existing `view()` action with the parent record to add `letter_parent`, its existing `letter` (or `null`), and `letter_type` to the view payload, without replacing the controller's view logic.

When no letter exists, the panel reuses `resources/views/admin/letter-letters/modules/item/upload.php` to render the multipart upload form. It submits the letter file in the `letter` field and the parent's morph name and ID in the `type` and `id_item` fields expected by the existing upload action; the parent panel does not render this form when there is no parent record. An optional `$this->lettersManager` may be provided to supply labels, messages, and the upload URL.

### Frontend letter downloads

The frontend letter controller trait provides a `download()` action before `generate()` is called. Add a route for both actions and link users to `download`; when CAPTCHA is disabled, the page uses a three-second countdown before starting generation in a hidden frame and returns to the recipient's canonical URL. When CAPTCHA is enabled, users must complete the widget and submit its response before generation.

The generation URL preserves the current query parameters and updates `type` and `id_item` from the resolved recipient. Override `getGenerationUrl()`, `getLetterRecipientQuery()`, or `getRecipientReturnUrl()` in the consuming controller when an application uses custom routes or recipient identifiers. The shared template is `DocumentGenerator/letter_downloads/download`; override `getDownloadViewPath()` or the `downloadHtmlResponse()` response method to customize the page.

English and Romanian package catalogs are registered from `resources/lang` by `DocumentGeneratorProvider`. Translation files are named after each model's controller root (for example, `letter-letters.php` and `letter-fields.php`); each file keeps its full root-prefixed translation keys.

If Packagist cannot resolve Omni CAPTCHA, register the upstream repository in the application first with `composer config repositories.omni-captcha vcs https://github.com/bytic/omni-captcha.git`.

CAPTCHA protection for letter downloads is disabled by default. Enable it in the application configuration with `document-generator.recaptcha.enabled` (or set `'recaptcha' => ['enabled' => true]` in `config/document-generator.php`); when enabled, users must complete the widget before the letter is generated. Applications that enable protection must install `composer require "bytic/omni-captcha:^1.0.2"` and the SDK for the configured provider. For Google reCAPTCHA, install `google/recaptcha` and set `GOOGLE_RECAPTCHA_SITE_KEY` and `GOOGLE_RECAPTCHA_SECRET_KEY`. For Turnstile or Enterprise, follow the [Omni CAPTCHA configuration guide](https://github.com/bytic/omni-captcha#configuration). A missing verifier or unsuccessful response blocks generation.

### PDF engine compatibility

PDF generation and import use TCPDF 7 and `tc-lib-pdf` 8. Generate the required font data after installing dependencies by running `php vendor/tecnickcom/tc-lib-pdf-font/util/build_fonts.php` in the consuming application.
