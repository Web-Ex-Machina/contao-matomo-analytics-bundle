<?php

declare(strict_types=1);

use Contao\CoreBundle\DataContainer\PaletteManipulator;

$GLOBALS['TL_DCA']['tl_user']['fields']['matomo_sites'] = [
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'multiple' => true,
        'tl_class' => 'clr'
    ],
    'sql' => 'blob NULL',
];

PaletteManipulator::create()
    ->addLegend('matomo_legend', 'account_legend', PaletteManipulator::POSITION_BEFORE)
    ->addField('matomo_sites', 'matomo_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('extend', 'tl_user')
    ->applyToPalette('custom', 'tl_user');
