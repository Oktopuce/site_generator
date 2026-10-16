<?php

declare(strict_types=1);

namespace Oktopuce\SiteGenerator\Tests\Unit\Wizard;

use Oktopuce\SiteGenerator\Wizard\StateBase;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;

final class StateBaseTest extends StateTestCase
{
    public function testExtensionConfigurationUsesGlobalSettingsWhenNoPageIsRequested(): void
    {
        $oldConfiguration = $GLOBALS['TYPO3_CONF_VARS'] ?? null;
        $hadConfiguration = array_key_exists('TYPO3_CONF_VARS', $GLOBALS);
        $oldRequest = $GLOBALS['TYPO3_REQUEST'] ?? null;
        $hadRequest = array_key_exists('TYPO3_REQUEST', $GLOBALS);

        try {
            $request = $this->createMock(ServerRequestInterface::class);
            $request->method('getQueryParams')->willReturn([]);
            $request->method('getParsedBody')->willReturn([]);

            $GLOBALS['TYPO3_REQUEST'] = $request;
            $GLOBALS['TYPO3_CONF_VARS'] = [
                'EXTENSIONS' => [
                    'site_generator' => ['setting' => 'global'],
                ],
            ];

            self::assertSame(['setting' => 'global'], (new StateBase())->getExtensionConfiguration());
        } finally {
            if ($hadConfiguration) {
                $GLOBALS['TYPO3_CONF_VARS'] = $oldConfiguration;
            } else {
                unset($GLOBALS['TYPO3_CONF_VARS']);
            }
            if ($hadRequest) {
                $GLOBALS['TYPO3_REQUEST'] = $oldRequest;
            } else {
                unset($GLOBALS['TYPO3_REQUEST']);
            }
        }
    }

    public function testExtensionConfigurationOverridesGlobalSettingsWithSiteValues(): void
    {
        $oldConfiguration = $GLOBALS['TYPO3_CONF_VARS'] ?? null;
        $hadConfiguration = array_key_exists('TYPO3_CONF_VARS', $GLOBALS);
        $oldRequest = $GLOBALS['TYPO3_REQUEST'] ?? null;
        $hadRequest = array_key_exists('TYPO3_REQUEST', $GLOBALS);

        try {
            $request = $this->createMock(ServerRequestInterface::class);
            $request->method('getQueryParams')->willReturn(['id' => 42]);
            $request->method('getParsedBody')->willReturn([]);

            $site = $this->createMock(Site::class);
            $site->method('getConfiguration')->willReturn([
                'siteGenerator' => ['setting' => 17, 'extra' => true],
            ]);
            $siteFinder = $this->createMock(SiteFinder::class);
            $siteFinder->expects(self::once())->method('getSiteByPageId')->with(42)->willReturn($site);

            $GLOBALS['TYPO3_REQUEST'] = $request;
            $GLOBALS['TYPO3_CONF_VARS'] = [
                'EXTENSIONS' => [
                    'site_generator' => ['setting' => 'global', 'untouched' => 'value'],
                ],
            ];

            $state = new StateBase();
            $state->injectSiteFinder($siteFinder);

            self::assertSame(
                ['setting' => '17', 'untouched' => 'value', 'extra' => '1'],
                $state->getExtensionConfiguration()
            );
        } finally {
            if ($hadConfiguration) {
                $GLOBALS['TYPO3_CONF_VARS'] = $oldConfiguration;
            } else {
                unset($GLOBALS['TYPO3_CONF_VARS']);
            }
            if ($hadRequest) {
                $GLOBALS['TYPO3_REQUEST'] = $oldRequest;
            } else {
                unset($GLOBALS['TYPO3_REQUEST']);
            }
        }
    }
}