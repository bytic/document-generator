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
        $letter = null;
        if ($item) {
            $letter = $this->getLettersManager()->getByItem(
                $item->getManager()->getMorphName(),
                $item->id
            ) ?: null;
        }

        $this->payload()->with(
            [
                'letter_parent' => $item,
                'letter' => $letter,
                'letter_type' => $item->getManager()->getMorphName(),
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