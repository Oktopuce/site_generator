<?php

declare(strict_types=1);

namespace Oktopuce\SiteGenerator\Tests\Unit\Wizard;

use Oktopuce\SiteGenerator\Utility\TemplateDirectivesService;
use Oktopuce\SiteGenerator\Wizard\Event\BeforeRenderingFirstStepViewEvent;
use Oktopuce\SiteGenerator\Wizard\Event\BeforeRenderingSecondStepViewEvent;
use Oktopuce\SiteGenerator\Wizard\Event\UpdateTemplateHPEvent;
use PHPUnit\Framework\TestCase;

final class WizardEventTest extends TestCase
{
    public function testFirstStepEventAddsOnlyNewViewVariables(): void
    {
        $event = new BeforeRenderingFirstStepViewEvent(['existing' => 'original']);
        $event->addViewVariables(['existing' => 'replacement', 'new' => 'value']);

        self::assertSame(['existing' => 'original', 'new' => 'value'], $event->getViewVariables());
    }

    public function testSecondStepEventExposesInitialViewVariables(): void
    {
        $variables = ['title' => 'Site title'];
        $event = new BeforeRenderingSecondStepViewEvent($variables);

        self::assertSame($variables, $event->getViewVariables());
    }

    public function testUpdateTemplateEventCarriesItsPayloadAndUpdatedValue(): void
    {
        $directives = new TemplateDirectivesService();
        $event = new UpdateTemplateHPEvent('custom', 'parameters', 'original', [1 => 2], $directives);

        self::assertSame('custom', $event->getAction());
        self::assertSame('parameters', $event->getParameters());
        self::assertSame('original', $event->getValue());
        self::assertSame([1 => 2], $event->getFilteredMapping());
        self::assertSame($directives, $event->getTemplateDirectivesService());
        self::assertSame('', $event->getUpdatedValue());

        $event->setUpdatedValue('updated');

        self::assertSame('updated', $event->getUpdatedValue());
    }
}