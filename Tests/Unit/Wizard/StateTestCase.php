<?php

declare(strict_types=1);

namespace Oktopuce\SiteGenerator\Tests\Unit\Wizard;

use Oktopuce\SiteGenerator\Dto\BaseDto;
use Oktopuce\SiteGenerator\Wizard\SiteGeneratorWizard;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Log\LogManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;

abstract class StateTestCase extends TestCase
{
    private array $singletonInstances;

    protected function setUp(): void
    {
        parent::setUp();
        $this->singletonInstances = GeneralUtility::getSingletonInstances();
        GeneralUtility::resetSingletonInstances([]);

        $logManager = $this->createMock(LogManager::class);
        $logManager->method('getLogger')->willReturn($this->createMock(LoggerInterface::class));
        GeneralUtility::setSingletonInstance(LogManager::class, $logManager);
    }

    protected function tearDown(): void
    {
        GeneralUtility::resetSingletonInstances($this->singletonInstances);
        parent::tearDown();
    }

    protected function createWizardContext(BaseDto $siteData, array $settings = []): SiteGeneratorWizard
    {
        $context = $this->createMock(SiteGeneratorWizard::class);
        $context->method('getSiteData')->willReturn($siteData);
        $context->method('getSettings')->willReturn($settings);

        return $context;
    }
}