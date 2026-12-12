<?php
declare(strict_types=1);

use ByTIC\DocumentGenerator\Utility\DocumentGeneratorModels;

$escape = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$letters = $this->lettersManager ?? DocumentGeneratorModels::letters();
?>
<div class="card card-inverse">
    <div class="card-header">
        <h4 class="card-title">
            <?= $escape($letters->getLabel('title.singular')); ?>
        </h4>
    </div>
    <div class="card-body">
        <?php if ($this->letter) { ?>
            <table class="details table table-striped">
                <colgroup width="35%"></colgroup>
                <tbody>
                <tr>
                    <td class="name"><?= $escape($letters->getLabel('title.singular')); ?>:</td>
                    <td class="value">
                        <a href="<?= $escape($this->letter->getURL()); ?>">
                            <?= $escape($this->letter->getName()); ?>
                        </a>
                    </td>
                </tr>
                <tr>
                    <td class="name">PARENT:</td>
                    <td class="value">
                        <a href="<?= $escape($this->letter_parent->getURL()); ?>">
                            <?= $escape($this->letter_parent->getName()); ?>
                        </a>
                    </td>
                </tr>
                <tr>
                    <td class="name"><?= $escape(translator()->trans('type')); ?>:</td>
                    <td class="value"><?= $escape($this->letter->type); ?></td>
                </tr>
                </tbody>
            </table>
        <?php } else { ?>
            <?= $this->Messages()->info($letters->getMessage('dnx')); ?>
            <?php if ($this->letter_parent) { ?>
                <?= $this->load('/letter-letters/modules/item/upload'); ?>
            <?php } ?>
        <?php } ?>
    </div>
</div>