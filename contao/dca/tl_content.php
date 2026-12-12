<?php

declare(strict_types=1);

/*
 * This file is part of Structure elements.
 *
 * (c) Daniel Herren 2023 <contao@delirius.ch>
 * @license GPL-3.0-or-later
 * @link https://github.com/delirius/contao-structure-elements
 */

use Delirius\ContaoStructureElements\Controller\ContentElement\StructureStartController;
use Delirius\ContaoStructureElements\Controller\ContentElement\StructureStopController;

$GLOBALS['TL_DCA']['tl_content']['palettes'][StructureStartController::TYPE] = '{type_legend},type;{structurespec_legend},strc_title,strc_color;{structure_legend},strc_element,cssID,strc_element_attribute;{template_legend:hide},customTpl;{protected_legend:hide},protected;{invisible_legend:hide},invisible,start,stop';

// Das Stop-Element wird nur über sein Start-Element gepflegt
$GLOBALS['TL_DCA']['tl_content']['palettes'][StructureStopController::TYPE] = '{type_legend},type';

$GLOBALS['TL_DCA']['tl_content']['fields']['strc_title'] = [
    'exclude' => true,
    'search' => true,
    'inputType' => 'text',
    'eval' => ['maxlength' => 255, 'tl_class' => 'w50 clr'],
    'sql' => "varchar(255) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['strc_color'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['maxlength' => 6, 'colorpicker' => true, 'isHexColor' => true, 'decodeEntities' => true, 'tl_class' => 'w50 wizard'],
    'sql' => "varchar(6) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['strc_element'] = [
    'exclude' => true,
    'search' => true,
    'inputType' => 'text',
    'eval' => ['mandatory' => true, 'maxlength' => 64, 'rgxp' => 'alnum', 'tl_class' => 'w50 clr'],
    'sql' => "varchar(255) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['strc_element_attribute'] = [
    'exclude' => true,
    'inputType' => 'listWizard',
    'explanation' => 'structureAttributes',
    'eval' => ['maxlength' => 255, 'decodeEntities' => true, 'helpwizard' => true, 'tl_class' => 'clr'],
    'sql' => 'blob NULL',
];

// Intern: ID des Start-Elements (beim Start die eigene ID). Wird beim Kopieren neu gesetzt.
$GLOBALS['TL_DCA']['tl_content']['fields']['strc_pairing'] = [
    'eval' => ['doNotCopy' => true, 'doNotShow' => true],
    'sql' => "int unsigned NOT NULL default '0'",
];
