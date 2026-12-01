<?php

namespace ByTIC\DocumentGenerator\Tests\Letters\Actions\Finder;

use ByTIC\DocumentGenerator\Letters\Actions\Finder\GetLetterByParent;
use Nip\Records\AbstractModels\RecordManager as AbstractRecordManager;
use Nip\Records\Record;
use Nip\Records\RecordManager;
use PHPUnit\Framework\TestCase;

class GetLetterByParentTest extends TestCase
{
    public function testFindsNewestLetterWithAFileByType(): void
    {
        $withoutFile = new FinderTestLetter(false);
        $withFile = new FinderTestLetter(true);
        $repository = $this->createMock(RecordManager::class);
        $repository->expects(self::once())->method('findByParams')->with([
            'where' => [['id_item = ?', '42'], ['type IN ?', ['documents', 'document']]],
            'order' => [['id', 'DESC']],
        ])->willReturn([$withoutFile, $withFile, new FinderTestLetter(true)]);
        $repository->expects(self::never())->method('getNew');

        $action = FinderTestAction::byItemType('documents', '42');
        $action->useRepository($repository);
        self::assertSame($withFile, $action->handle());
    }

    public function testCreatesOnlyWhenRequestedAndPreservesParentType(): void
    {
        $parentManager = $this->createStub(RecordManager::class);
        $parentManager->method('getMorphName')->willReturn('documents');
        $parent = new FinderTestParent($parentManager);
        $letter = new FinderTestNewLetter();
        $repository = $this->createMock(RecordManager::class);
        $repository->method('findByParams')->willReturn([]);
        $repository->expects(self::once())->method('getNew')->willReturn($letter);

        $action = FinderTestAction::for($parent);
        $action->useRepository($repository);
        self::assertFalse($action->handle());
        self::assertSame($letter, $action->andCreate()->handle());
        self::assertSame(42, $letter->id_item);
        self::assertSame('documents', $letter->type);
        self::assertTrue($letter->inserted);
    }

    public function testInvalidParentReturnsFalse(): void
    {
        self::assertFalse(GetLetterByParent::for(null)->andCreate()->handle());
    }
}

class FinderTestAction extends GetLetterByParent
{
    public function useRepository(AbstractRecordManager $repository): void
    {
        $this->initRepository($repository);
    }
}

class FinderTestLetter
{
    public function __construct(private bool $hasFile)
    {
    }

    public function hasFile(): bool
    {
        return $this->hasFile;
    }
}

class FinderTestParent extends Record
{
    public $id = 42;

    public function __construct(private RecordManager $parentManager)
    {
    }

    public function getManager()
    {
        return $this->parentManager;
    }
}

class FinderTestNewLetter
{
    public $id_item;
    public $type;
    public bool $inserted = false;

    public function insert(): void
    {
        $this->inserted = true;
    }
}