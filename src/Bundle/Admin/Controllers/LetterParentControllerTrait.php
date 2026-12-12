<?php
declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Bundle\Admin\Controllers;

use ByTIC\DocumentGenerator\Utility\DocumentGeneratorModels;
use Nip\Records\RecordManager;

/**
 * Trait LetterParentControllerTrait
 *
 */
trait LetterParentControllerTrait
{
    use AbstractControllerTrait;

    protected function prepareLetterParentView($item): void
    {
        $type = $item?->getManager()->getMorphName();
        $letter = $item ? ($this->getLettersManager()->getByItem($type, $item->id) ?: null) : null;

        $this->payload()->with(
            [
                'letter_parent' => $item,
                'letter' => $letter,
                'letter_type' => $type,
            ]
        );
    }

    /**
     * @return RecordManager
     */
    protected function getLettersManager()
    {
        return DocumentGeneratorModels::letters();
    }
}