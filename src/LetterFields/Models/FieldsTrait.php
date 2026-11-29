<?php

namespace ByTIC\DocumentGenerator\LetterFields\Models;

use ByTIC\DocumentGenerator\LetterFieldsTypes\Types\AbstractType;
use ByTIC\DocumentGenerator\LetterFieldsTypes\FieldFolderBuilders;
use ByTIC\DocumentGenerator\Letters\Models\LettersTrait;
use ByTIC\Models\SmartProperties\RecordsTraits\HasTypes\RecordsTrait as HasTypeRecordsTrait;
use Nip\MailModule\Models\EmailsTable\EmailTrait;
use Nip\Records\EventManager\Events\Event;
use Nip\Records\Traits\AbstractTrait\RecordsTrait as AbstractRecordsTrait;

/**
 * Class FieldsTrait
 * @package ByTIC\DocumentGenerator\LetterFields\Models
 */
trait FieldsTrait
{
    use AbstractRecordsTrait;
    use HasTypeRecordsTrait;

    /**
     * @var null|array
     */
    protected $mergeFields = null;
    /**
     * @var null
     */
    protected $mergeFieldsType = null;


    public function bootFieldsTrait()
    {
        static::creating(function (Event $event) {

            /** @var FieldTrait|\Nip\Records\Record $record */
            $record = $event->getRecord();

            $record->setIf('metadata', '{}', function () use ($record) {
                return count($record->metadata) < 1;
            });
        });
    }

    /**
     * @return array
     */
    public function getMergeFields()
    {
        if ($this->mergeFields === null) {
            $this->initMergeFields();
        }

        return $this->mergeFields;
    }

    /**
     * @param AbstractType $type
     */
    public function populateTagsFromType($type)
    {
        $typeTags = (array)$type->providesTags();
        foreach ($typeTags as $tag) {
            $this->mergeFields[$type->getCategory()][] = $tag;
            $this->mergeFieldsType[$tag] = $type->getName();
        }
    }

    /**
     * @param $tag
     * @return null|string
     */
    public function getFieldTypeFromMergeTag($tag)
    {
        if ($this->mergeFieldsType === null) {
            $this->initMergeFields();
        }
        if (isset($this->mergeFieldsType[$tag])) {
            return $this->mergeFieldsType[$tag];
        }

        return null;
    }

    /**
     * @param array $params
     */
    public function injectParams(&$params = [])
    {
        /** @noinspection PhpUndefinedClassInspection */
        parent::injectParams($params);
        $params['order'][] = ['Y', 'ASC'];
        $params['order'][] = ['X', 'ASC', false];
    }

    /**
     * @return LettersTrait
     */
    abstract public function getLetterManager();

    protected function initMergeFields()
    {
        /** @var AbstractType[] $types */
        $types = $this->getTypes();
        $this->mergeFields = [];
        foreach ($types as $type) {
            $this->populateTagsFromType($type);
        }
    }

    protected function registerSmartPropertyType()
    {
        $definition = FieldFolderBuilders::create($this, 'field', 'Type');
        $this->addSmartPropertyDefinition($definition);
    }
}
