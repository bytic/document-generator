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

### PDF engine compatibility

PDF import uses FPDI 2.x and its legacy TCPDF internals, so this package requires TCPDF 6.11 or later within the 6.x series. TCPDF 7 is not compatible with the current FPDI integration.
