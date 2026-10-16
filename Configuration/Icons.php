<?php

use TYPO3\CMS\Core\Imaging\IconProvider\BitmapIconProvider;

return [
    'tx_site_generator-sitegenerator' => [
        'provider' => BitmapIconProvider::class,
        'source' => 'EXT:site_generator/Resources/Public/Icons/SiteGenerator.svg',
    ],
];
