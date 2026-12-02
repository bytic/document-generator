<?php
declare(strict_types=1);
/** @var string $title */
/** @var array $payload */
/** @var string $saveUrl */
/** @var string $dataUrl */
/** @var string $downloadDemoUrl */

use ByTIC\DocumentGenerator\LetterFields\Models\Attributes\TextTransform;
use ByTIC\DocumentGenerator\Utility\ViewUtility;

$this->Stylesheets()->addRaw(ViewUtility::loadAssetContent('/scss/letter-editor.css'));
$this->Scripts()->addRaw(ViewUtility::loadAssetContent('/js/letter-editor.js'));
$downloadDemoUrl = $downloadDemoUrl ?? '';
?>
<div
    class="dg-pdf-editor"
    data-save-url="<?= htmlspecialchars((string)$saveUrl, ENT_QUOTES, 'UTF-8') ?>"
    data-data-url="<?= htmlspecialchars((string)$dataUrl, ENT_QUOTES, 'UTF-8') ?>"
>
    <script type="application/json" class="dg-pdf-editor__payload"><?= json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
    <aside class="dg-pdf-editor__sidebar">
        <div class="dg-pdf-editor__sidebar-header">
            <h1><?= htmlspecialchars((string)$title, ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="dg-pdf-editor__header-actions">
                <form action="<?= htmlspecialchars((string)$downloadDemoUrl, ENT_QUOTES, 'UTF-8') ?>" method="post">
                    <button type="submit" class="dg-pdf-editor__download-demo">Download DEMO</button>
                </form>
                <button type="button" class="dg-pdf-editor__save">Save layout</button>
            </div>
        </div>
        <div class="dg-pdf-editor__pages-nav"></div>
        <div class="dg-pdf-editor__fields-palette"></div>
        <div class="dg-pdf-editor__properties">
            <h2>Field editing</h2>
            <p>Use each field's <strong>Edit</strong> button on the page to update its properties.</p>
        </div>
    </aside>
    <main class="dg-pdf-editor__workspace">
        <div class="dg-pdf-editor__pages">
            <?php foreach (($payload['pages'] ?? []) as $page) : ?>
                <?php
                $width = isset($page['width']) && (float)$page['width'] > 0 ? (float)$page['width'] : 1;
                $height = isset($page['height']) ? (float)$page['height'] : 1;
                ?>
                <section
                    class="dg-pdf-editor__page"
                    data-page="<?= (int)$page['number'] ?>"
                    style="width: 900px; height: <?= (($height / $width) * 900) ?>px;"
                >
                    <iframe title="PDF page <?= (int)$page['number'] ?>" data-pdf-fragment="<?= htmlspecialchars('#page=' . (int)$page['number'] . '&toolbar=0&navpanes=0&scrollbar=0', ENT_QUOTES, 'UTF-8') ?>"></iframe>
                    <div class="dg-pdf-editor__overlay"></div>
                </section>
            <?php endforeach; ?>
        </div>
    </main>

    <div class="dg-pdf-editor__modal" hidden>
        <div class="dg-pdf-editor__modal-backdrop"></div>
        <div class="dg-pdf-editor__modal-dialog" role="dialog" aria-modal="true" aria-label="Edit field">
            <div class="dg-pdf-editor__modal-header">
                <h2>Edit field</h2>
                <button type="button" class="dg-pdf-editor__modal-close" aria-label="Close">×</button>
            </div>
            <form class="dg-pdf-editor__form">
                <div class="row">
                    <div class="col-8 mb-2">
                        <label class="form-label mb-1" for="dg-field-name">Field</label>
                        <input type="text" class="form-control form-control-sm" id="dg-field-name" name="field" readonly>
                    </div>
                    <div class="col-4 mb-2">
                        <label class="form-label mb-1" for="dg-field-page">Page</label>
                        <input type="number" class="form-control form-control-sm" id="dg-field-page" min="1" name="page">
                    </div>
                    <div class="col-6 mb-2">
                        <label class="form-label mb-1" for="dg-field-x">X</label>
                        <input type="number" class="form-control form-control-sm" id="dg-field-x" step="0.01" name="x">
                    </div>
                    <div class="col-6 mb-2">
                        <label class="form-label mb-1" for="dg-field-y">Y</label>
                        <input type="number" class="form-control form-control-sm" id="dg-field-y" step="0.01" name="y">
                    </div>
                    <div class="col-4 mb-2">
                        <label class="form-label mb-1" for="dg-field-size">Size</label>
                        <input type="number" class="form-control form-control-sm" id="dg-field-size" min="1" name="size">
                    </div>
                    <div class="col-5 mb-2">
                        <label class="form-label mb-1" for="dg-field-align">Align</label>
                        <select class="form-control form-control-sm form-select form-select-sm" id="dg-field-align" name="align">
                            <option value="left">Left</option>
                            <option value="center">Center</option>
                            <option value="right">Right</option>
                        </select>
                    </div>
                    <div class="col-3 mb-2">
                        <label class="form-label mb-1" for="dg-field-color">Color</label>
                        <input type="color" class="form-control form-control-sm form-control-color w-100" id="dg-field-color" name="color">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label mb-1" for="dg-field-transform">Transform</label>
                        <select class="form-control form-control-sm form-select form-select-sm" id="dg-field-transform" name="textTransform">
                            <?php foreach (TextTransform::OPTIONS as $transformOption) : ?>
                                <option value="<?= htmlspecialchars($transformOption, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(ucfirst($transformOption), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="dg-pdf-editor__form-actions d-flex justify-content-between border-top pt-3">
                    <button type="button" class="btn btn-outline-danger btn-sm dg-pdf-editor__remove">Remove field</button>
                    <button type="button" class="btn btn-primary btn-sm dg-pdf-editor__modal-close">Done</button>
                </div>
            </form>
        </div>
    </div>
</div>
