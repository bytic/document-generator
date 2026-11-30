<?php
declare(strict_types=1);

use ByTIC\DocumentGenerator\Utility\DocumentGeneratorModels;

$letters = $this->lettersManager ?? DocumentGeneratorModels::letters();
$parent = $this->letter_parent;
$type = $this->letter_type;

$escape = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<form action="<?= $escape($letters->getUploadURL()); ?>" method="post" enctype="multipart/form-data" style="margin-bottom: 15px">
    <input type="hidden" name="type" value="<?= $escape($type); ?>"/>
    <input type="hidden" name="id_item" value="<?= $escape($parent->id); ?>"/>
        
    <div class="form-group">
        <input type="file" name="letter" />
    </div>
    <button type="submit" class="btn btn-sm btn-primary" >Upload files</button>    
</form>