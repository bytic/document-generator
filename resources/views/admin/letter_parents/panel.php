<?php
$escape = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$letters = $this->lettersManager ?? \ByTIC\DocumentGenerator\Utility\DocumentGeneratorModels::letters();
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
                        <a href="<?= $escape($this->item->getURL()); ?>">
                            <?= $escape($this->item->getName()); ?>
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
            <form action="<?= $escape($letters->getUploadURL()); ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="type" value="<?= $escape($this->item->getManager()->getMorphName()); ?>"/>
                <input type="hidden" name="id_item" value="<?= $escape($this->item->id); ?>"/>
                <div class="form-group">
                    <input type="file" name="letter"/>
                </div>
                <button type="submit" class="btn btn-info">
                    <?= $escape($letters->getLabel('upload')); ?>
                </button>
            </form>
        <?php } ?>
    </div>
</div>