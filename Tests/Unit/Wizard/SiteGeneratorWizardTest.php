<?php

declare(strict_types=1);

namespace Oktopuce\SiteGenerator\Tests\Unit\Wizard;

use Oktopuce\SiteGenerator\Dto\BaseDto;
use Oktopuce\SiteGenerator\Wizard\SiteGeneratorStateInterface;
use Oktopuce\SiteGenerator\Wizard\SiteGeneratorWizard;
use ReflectionProperty;
use TYPO3\CMS\Core\Context\Context;

final class SiteGeneratorWizardTest extends StateTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        WizardStepOrder::$steps = [];
        (new ReflectionProperty(SiteGeneratorWizard::class, 'states'))->setValue(null, []);
    }

    public function testStartWizardProcessesStepsInSortedOrderAndRestoresBackendAdminFlag(): void
    {
        $context = $this->createMock(Context::class);
        $context->expects(self::once())->method('getPropertyFromAspect')->with('backend.user',
            'isAdmin')->willReturn(false);
        $wizard = new SiteGeneratorWizard($context);
        $siteData = new BaseDto();

        $oldBackendUser = $GLOBALS['BE_USER'] ?? null;
        $hadBackendUser = array_key_exists('BE_USER', $GLOBALS);
        $GLOBALS['BE_USER'] = (object)['user' => ['admin' => false]];

        try {
            $settings = [
                'siteGenerator' => [
                    'wizard' => [
                        'steps' => [
                            20 => OrderedWizardStepSecond::class,
                            10 => OrderedWizardStepFirst::class,
                        ],
                    ],
                ],
            ];

            $wizard->startWizard($siteData, $settings);

            self::assertSame(['first', 'second'], WizardStepOrder::$steps);
            self::assertSame($settings, $wizard->getSettings());
            self::assertSame($siteData, $wizard->getSiteData());
            self::assertFalse($GLOBALS['BE_USER']->user['admin']);
        } finally {
            if ($hadBackendUser) {
                $GLOBALS['BE_USER'] = $oldBackendUser;
            } else {
                unset($GLOBALS['BE_USER']);
            }
        }
    }

}

final class WizardStepOrder
{
    public static array $steps = [];
}

final class OrderedWizardStepFirst implements SiteGeneratorStateInterface
{
    public function process(SiteGeneratorWizard $context): void
    {
        WizardStepOrder::$steps[] = 'first';
    }
}

final class OrderedWizardStepSecond implements SiteGeneratorStateInterface
{
    public function process(SiteGeneratorWizard $context): void
    {
        WizardStepOrder::$steps[] = 'second';
    }
}
