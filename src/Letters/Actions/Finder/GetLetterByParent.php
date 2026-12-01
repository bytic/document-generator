<?php

declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Letters\Actions\Finder;

use Bytic\Actions\Behaviours\Entities\HasRepository;
use Bytic\Actions\Behaviours\HasSubject\HasSubject;
use ByTIC\DocumentGenerator\Letters\Models\LetterTrait;
use ByTIC\DocumentGenerator\Utility\DocumentGeneratorModels;
use Nip\Records\AbstractModels\RecordManager;
use Nip\Records\Record;

/**
 *
 */
class GetLetterByParent extends \Bytic\Actions\Action
{
    use HasSubject;
    use HasRepository;

    protected $type;
    protected $item_id;
    protected bool $createIfMissing = false;

    public static function byItemType(string $type, int|string $idItem): static
    {
        $action = new static();
        $action->type = $type;
        $action->item_id = $idItem;

        return $action;
    }

    public function andCreate(bool $createIfMissing = true): self
    {
        $this->createIfMissing = $createIfMissing;

        return $this;
    }

    public function handle()
    {
        $subject = $this->getSubject();
        if ($subject instanceof Record) {
            $this->type = $subject->getManager()->getMorphName();
            $this->item_id = (int) $subject->id;
        } elseif ($this->type === null) {
            return false;
        }
        $types = [$this->type];
        $types[] = inflector()->singularize($this->type);
        /** @var LetterTrait[] $letters */
        $letters = $this->getRepository()->findByParams(
            [
                'where' => [
                    ['id_item = ?', $this->item_id],
                    ['type IN ?', $types],
                ],
                'order' => [['id', 'DESC']],
            ]
        );


        $return = false;
        foreach ($letters as $letter) {
            if ($letter->hasFile() && !$return) {
                $return = $letter;
            } else {
//                    $item->delete();
            }
        }

        if ($return || !$this->createIfMissing || !$subject instanceof Record) {
            return $return;
        }

        $letter = $this->getRepository()->getNew();
        $letter->id_item = $subject->id;
        $letter->type = $this->type;
        $letter->insert();

        return $letter;
    }

    protected function generateRepository(): RecordManager
    {
        return DocumentGeneratorModels::letters();
    }
}


