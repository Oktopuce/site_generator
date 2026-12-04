<?php

declare(strict_types=1);

namespace Oktopuce\SiteGenerator\Tests\Unit\Wizard;

use Oktopuce\SiteGenerator\Utility\TemplateDirectivesService;
use Oktopuce\SiteGenerator\Utility\TemplateService;
use Oktopuce\SiteGenerator\Wizard\StateUpdateTemplateHP;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\DataHandling\DataHandler;

final class StateUpdateTemplateHPTest extends StateTestCase
{
    public function testMapInListReplacesMappedUidsAndPreservesFunctionSyntax(): void
    {
        $state = $this->createState();

        self::assertSame('treeList(110,2,130)', $state->mapList('treeList(10,2,30)', [10 => 110, 30 => 130]));
    }

    public function testMapInListReturnsAnEmptyStringWhenNoUidCanBeMapped(): void
    {
        $state = $this->createState();

        self::assertSame('', $state->mapList('10,30', [20 => 120]));
        self::assertSame('', $state->mapList('not-a-list', [10 => 110]));
    }

    public function testMapInStringReplacesMappedUids(): void
    {
        $state = $this->createState();

        self::assertSame('addToList(62,61)', $state->mapString('addToList(6,7)', [7 => 61, 6 => 62]));
    }

    public function testMapInStringReturnsAnEmptyStringWhenNothingChanges(): void
    {
        $state = $this->createState();

        self::assertSame('', $state->mapString('no matching uid', [7 => 61]));
    }

    private function createState(): StateUpdateTemplateHP
    {
        return new class(
            new TemplateDirectivesService(),
            $this->createMock(EventDispatcherInterface::class),
            $this->createMock(TemplateService::class),
            $this->createMock(DataHandler::class)
        ) extends StateUpdateTemplateHP {
            public function mapList(string $value, array $mapping): string
            {
                return $this->mapInList($value, $mapping);
            }

            public function mapString(string $value, array $mapping): string
            {
                return $this->mapInString($value, $mapping);
            }
        };
    }
}