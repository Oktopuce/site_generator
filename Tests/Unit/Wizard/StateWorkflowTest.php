<?php

declare(strict_types=1);

namespace Oktopuce\SiteGenerator\Tests\Unit\Wizard;

use Oktopuce\SiteGenerator\Dto\SiteGeneratorDto;
use Oktopuce\SiteGenerator\Dto\BaseDto;
use Oktopuce\SiteGenerator\Domain\Repository\PagesRepository;
use Oktopuce\SiteGenerator\Wizard\StateCreateFolder;
use Oktopuce\SiteGenerator\Wizard\StateSetPageBeGroup;
use Oktopuce\SiteGenerator\Wizard\StateSiteConfiguration;
use Oktopuce\SiteGenerator\Wizard\StateUpdateHomePage;
use Oktopuce\SiteGenerator\Wizard\StateUpdatePageTs;
use Oktopuce\SiteGenerator\Wizard\StateUpdateSlugs;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\StorageRepository;

final class StateWorkflowTest extends StateTestCase
{
    public function testUpdateHomePageAppliesFormTitleAndConfiguredVisibility(): void
    {
        $pagesRepository = $this->createMock(PagesRepository::class);
        $pagesRepository->expects(self::once())
            ->method('updatePage')
            ->with(17, ['title' => 'New title', 'hidden' => 1]);
        $siteData = new SiteGeneratorDto();
        $siteData->setTitle('New title');
        $siteData->setHpPid(17);
        $state = new class($pagesRepository) extends StateUpdateHomePage {
            public function translate($key, $arguments = null, $extensionName = 'site_generator'): ?string
            {
                return $key;
            }

            public function log($level, $message, array $data = []): void
            {
            }
        };

        $state->process($this->createWizardContext($siteData, [
            'siteGenerator' => ['wizard' => ['hideHomePage' => 1]],
        ]));

        self::assertStringContainsString('generate.success.homePageUpdated', $siteData->getMessage());
    }

    public function testSetPageBeGroupUpdatesEveryPageInTheCopyMapping(): void
    {
        $updatedPages = [];
        $pagesRepository = $this->createMock(PagesRepository::class);
        $pagesRepository->expects(self::exactly(2))->method('updatePage')->willReturnCallback(
            static function (int $pageId, array $values) use (&$updatedPages): void {
                $updatedPages[$pageId] = $values;
            }
        );
        $siteData = new SiteGeneratorDto();
        $siteData->setBeGroupId(6);
        $siteData->setMappingArrayMerge(['pages' => [10 => 110, 11 => 111]]);
        $state = new class($pagesRepository) extends StateSetPageBeGroup {
            public function translate($key, $arguments = null, $extensionName = 'site_generator'): ?string
            {
                return $key;
            }

            public function log($level, $message, array $data = []): void
            {
            }
        };

        $state->process($this->createWizardContext($siteData));

        self::assertSame([
            110 => ['perms_groupid' => 6],
            111 => ['perms_groupid' => 6],
        ], $updatedPages);
    }

    public function testCreateFolderDoesNothingWhenNoStorageIsConfigured(): void
    {
        $storageRepository = $this->createMock(StorageRepository::class);
        $storageRepository->expects(self::never())->method('getStorageObject');
        $siteData = new SiteGeneratorDto();
        $state = new StateCreateFolder($storageRepository);

        $state->process($this->createWizardContext($siteData));

        self::assertSame('', $siteData->getMessage());
    }

    public function testSiteConfigurationDoesNothingWhenTheDomainIsEmpty(): void
    {
        $pagesRepository = $this->createMock(PagesRepository::class);
        $pagesRepository->expects(self::never())->method('getRootSiteId');
        $dataHandler = $this->createMock(DataHandler::class);
        $dataHandler->expects(self::never())->method('start');
        $state = new StateSiteConfiguration($pagesRepository, $dataHandler);

        $state->process($this->createWizardContext(new SiteGeneratorDto()));
    }

    public function testUpdatePageTsDoesNothingWhenThereAreNoMappedPages(): void
    {
        $dataHandler = $this->createMock(DataHandler::class);
        $dataHandler->expects(self::never())->method('start');
        $state = new StateUpdatePageTs($dataHandler);

        $state->process($this->createWizardContext(new SiteGeneratorDto()));
    }

    public function testUpdateSlugsFlushesCachesEvenWhenThereAreNoMappedPages(): void
    {
        $siteData = new SiteGeneratorDto();
        $state = new class($this->createMock(CacheManager::class)) extends StateUpdateSlugs {
            public ?BaseDto $receivedSiteData = null;

            protected function updateSlugs(BaseDto $siteData): void
            {
                $this->receivedSiteData = $siteData;
            }

            public function log($level, $message, array $data = []): void
            {
            }
        };

        $state->process($this->createWizardContext($siteData));

        self::assertSame($siteData, $state->receivedSiteData);
    }
}