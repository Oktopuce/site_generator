<?php

declare(strict_types=1);

namespace Oktopuce\SiteGenerator\Tests\Unit\Wizard;

use Oktopuce\SiteGenerator\Dto\SiteGeneratorDto;
use Oktopuce\SiteGenerator\Wizard\StateCopyModelSite;
use Oktopuce\SiteGenerator\Wizard\StateCreateBeGroup;
use Oktopuce\SiteGenerator\Wizard\StateCreateFeGroup;
use Oktopuce\SiteGenerator\Wizard\StateCreateFileMount;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\DataHandling\DataHandler;

final class StateDataHandlerTest extends StateTestCase
{
    public function testCreateBeGroupSavesConfiguredFieldsAndMountPoints(): void
    {
        $dataHandler = $this->createMock(DataHandler::class);
        $dataHandler->expects(self::once())->method('start')->with(
            self::callback(function (array $data) use ($dataHandler): bool {
                $newId = array_key_first($data['be_groups']);
                self::assertSame([
                    'pid' => 0,
                    'title' => 'Editors - New Site',
                    'db_mountpoints' => 3,
                    'groupMods' => 'web',
                    'tables_select' => 'pages',
                    'tables_modify' => 'pages,tt_content',
                    'explicit_allowdeny' => 'allow',
                    'TSconfig' => 'options.defaultUploadFolder = 1:Sites/new-site/',
                    'file_mountpoints' => '5,12',
                ], $data['be_groups'][$newId]);
                $dataHandler->substNEWwithIDs[$newId] = 81;

                return true;
            }),
            []
        );
        $dataHandler->expects(self::once())->method('process_datamap');

        $siteData = new SiteGeneratorDto();
        $siteData->setTitle('New Site');
        $siteData->setGroupPrefix('Editors');
        $siteData->setHpPid(3);
        $siteData->setBaseFolderName('Sites');
        $siteData->setCommonMountPointUid(5);
        $siteData->setMountId(12);
        $state = new class($dataHandler) extends StateCreateBeGroup {
            public function getExtensionConfiguration(): array
            {
                return [
                    'groupMods' => 'web',
                    'tablesSelect' => 'pages',
                    'tablesModify' => 'pages,tt_content',
                    'explicitAllowdeny' => 'allow',
                ];
            }

            public function translate($key, $arguments = null, $extensionName = 'site_generator'): ?string
            {
                return $key;
            }

            public function log($level, $message, array $data = []): void
            {
            }
        };

        $state->process($this->createWizardContext($siteData));

        self::assertSame(81, $siteData->getBeGroupId());
        self::assertStringContainsString('generate.success.beGroupCreated', $siteData->getMessage());
    }

    public function testCreateBeGroupThrowsWhenDataHandlerDoesNotReturnAnIdentifier(): void
    {
        $dataHandler = $this->createMock(DataHandler::class);
        $dataHandler->expects(self::once())->method('start');
        $dataHandler->expects(self::once())->method('process_datamap');
        $siteData = new SiteGeneratorDto();
        $siteData->setTitle('New Site');

        $state = new class($dataHandler) extends StateCreateBeGroup {
            public function getExtensionConfiguration(): array
            {
                return [];
            }

            public function translate($key, $arguments = null, $extensionName = 'site_generator'): ?string
            {
                return $key;
            }

            public function log($level, $message, array $data = []): void
            {
            }
        };

        $this->expectException(\Exception::class);
        $this->expectExceptionCode(5268815969);
        $state->process($this->createWizardContext($siteData));
    }

    public function testCreateFeGroupUsesConfiguredPageAndSetsTheCreatedUid(): void
    {
        $dataHandler = $this->createMock(DataHandler::class);
        $dataHandler->expects(self::once())->method('start')->with(
            self::callback(function (array $data) use ($dataHandler): bool {
                $newId = array_key_first($data['fe_groups']);
                self::assertSame(['pid' => 27, 'title' => 'Members - New Site'], $data['fe_groups'][$newId]);
                $dataHandler->substNEWwithIDs[$newId] = 45;

                return true;
            }),
            []
        );
        $dataHandler->expects(self::once())->method('process_datamap');
        $siteData = new SiteGeneratorDto();
        $siteData->setTitle('New Site');
        $siteData->setGroupPrefix('Members');
        $state = new class($dataHandler) extends StateCreateFeGroup {
            public function translate($key, $arguments = null, $extensionName = 'site_generator'): ?string
            {
                return $key;
            }

            public function log($level, $message, array $data = []): void
            {
            }
        };

        $state->process($this->createWizardContext($siteData, [
            'siteGenerator' => ['wizard' => ['pidFeGroup' => 27]],
        ]));

        self::assertSame(45, $siteData->getFeGroupId());
    }

    public function testCreateFeGroupSkipsDataHandlerWhenNoTargetPageIsConfigured(): void
    {
        $dataHandler = $this->createMock(DataHandler::class);
        $dataHandler->expects(self::never())->method('start');
        $siteData = new SiteGeneratorDto();
        $state = new class($dataHandler) extends StateCreateFeGroup {
            public function translate($key, $arguments = null, $extensionName = 'site_generator'): ?string
            {
                return $key;
            }

            public function log($level, $message, array $data = []): void
            {
            }
        };

        $state->process($this->createWizardContext($siteData));

        self::assertSame(0, $siteData->getFeGroupId());
        self::assertStringContainsString('generate.success.noFeGroupCreated', $siteData->getMessage());
    }

    public function testCreateFileMountUsesSanitizedPathAndStoresItsUid(): void
    {
        $dataHandler = $this->createMock(DataHandler::class);
        $dataHandler->expects(self::once())->method('start')->with(
            self::callback(function (array $data) use ($dataHandler): bool {
                $newId = array_key_first($data['sys_filemounts']);
                self::assertSame([
                    'title' => 'New Site',
                    'identifier' => '1:/Sites/new-site/',
                    'pid' => 0,
                ], $data['sys_filemounts'][$newId]);
                $dataHandler->substNEWwithIDs[$newId] = 91;

                return true;
            }),
            []
        );
        $dataHandler->expects(self::once())->method('process_datamap');
        $siteData = new SiteGeneratorDto();
        $siteData->setTitle('New Site');
        $siteData->setBaseFolderName('Sites');
        $state = new class($dataHandler) extends StateCreateFileMount {
            public function translate($key, $arguments = null, $extensionName = 'site_generator'): ?string
            {
                return $key;
            }

            public function log($level, $message, array $data = []): void
            {
            }
        };

        $state->process($this->createWizardContext($siteData));

        self::assertSame(91, $siteData->getMountId());
    }

    public function testCopyModelStoresTheMappingAndCopiedHomePageUid(): void
    {
        $dataHandler = $this->createMock(DataHandler::class);
        $backendUser = new class extends BackendUserAuthentication {
            public function __construct()
            {
            }
        };
        $dataHandler->BE_USER = $backendUser;
        $dataHandler->copyMappingArray_merged = ['pages' => [9 => 19]];
        $dataHandler->expects(self::once())->method('start')->with([], ['pages' => [9 => ['copy' => 4]]]);
        $dataHandler->expects(self::once())->method('process_cmdmap');
        $siteData = new SiteGeneratorDto();
        $siteData->setPid(4);
        $siteData->setModelPid(9);
        $state = new class($dataHandler) extends StateCopyModelSite {
            public function translate($key, $arguments = null, $extensionName = 'site_generator'): ?string
            {
                return $key;
            }

            public function log($level, $message, array $data = []): void
            {
            }
        };

        $state->process($this->createWizardContext($siteData));

        self::assertSame(['pages' => [9 => 19]], $siteData->getMappingArrayMerge());
        self::assertSame(19, $siteData->getHpPid());
        self::assertSame(999, $backendUser->uc['copyLevels']);
    }
}