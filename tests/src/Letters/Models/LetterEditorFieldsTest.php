<?php

namespace ByTIC\DocumentGenerator\Tests\Letters\Models;

use ByTIC\DocumentGenerator\Tests\AbstractTest;
use ByTIC\DocumentGenerator\Tests\Fixtures\Models\Letters\Letter;

class LetterEditorFieldsTest extends AbstractTest
{
    public function testSyncUpdatesCreatesAndDeletesFields()
    {
        $existing = new EditorFieldStub(1);
        $removed = new EditorFieldStub(2);
        $created = new EditorFieldStub(3);
        $manager = new class($created) {
            public function __construct(private $field) {}

            public function getNew()
            {
                return $this->field;
            }
        };
        $letter = new class($manager, [$existing, $removed]) extends Letter {
            public function __construct(private $fieldsManager, private $fields) {}

            protected function getLetterFieldsManager()
            {
                return $this->fieldsManager;
            }

            public function getLetterFields()
            {
                return $this->fields;
            }
        };

        $result = $letter->syncEditorFields([
            ['id' => 1, 'field' => 'updated'],
            ['id' => 999, 'field' => 'created'],
            ['field' => ''],
            'invalid',
        ]);

        self::assertSame([['id' => 1, 'field' => 'updated'], ['id' => 3, 'field' => 'created']], $result);
        self::assertSame(['fill', 'save'], $existing->calls);
        self::assertSame(['delete'], $removed->calls);
        self::assertSame(['populate', 'fill', 'insert'], $created->calls);
        self::assertSame($letter, $created->letter);
    }
}

class EditorFieldStub
{
    public $calls = [];
    public $letter;
    private $data;

    public function __construct(public $id) {}

    public function populateFromLetter($letter)
    {
        $this->calls[] = 'populate';
        $this->letter = $letter;
    }

    public function fillFromEditorData($data)
    {
        $this->calls[] = 'fill';
        $this->data = $data;
    }

    public function save()
    {
        $this->calls[] = 'save';
    }

    public function insert()
    {
        $this->calls[] = 'insert';
    }

    public function delete()
    {
        $this->calls[] = 'delete';
    }

    public function toEditorArray()
    {
        return ['id' => $this->id, 'field' => $this->data['field']];
    }
}