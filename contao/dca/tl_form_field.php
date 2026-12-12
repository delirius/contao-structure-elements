<?php

declare(strict_types=1);

/*
 * This file is part of Structure elements.
 *
 * (c) Daniel Herren 2023 <contao@delirius.ch>
 * @license GPL-3.0-or-later
 * @link https://github.com/delirius/contao-structure-elements
 */

use Delirius\ContaoStructureElements\Widget\Frontend\FormStructureStart;
use Delirius\ContaoStructureElements\Widget\Frontend\FormStructureStop;

$GLOBALS['TL_DCA']['tl_form_field']['palettes'][FormStructureStart::TYPE] = '{type_legend},type;{structurespec_legend},strc_title,strc_color;{structure_legend},strc_element,class,strc_element_attribute;{template_legend:hide},customTpl;{invisible_legend:hide},invisible';

// Das Stop-Element wird nur über sein Start-Element gepflegt
$GLOBALS['TL_DCA']['tl_form_field']['palettes'][FormStructureStop::TYPE] = '{type_legend},type';

$GLOBALS['TL_DCA']['tl_form_field']['fields']['strc_title'] = [
    'exclude' => true,
    'search' => true,
    'inputType' => 'text',
    'eval' => ['maxlength' => 255, 'tl_class' => 'w50 clr'],
    'sql' => "varchar(255) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_form_field']['fields']['strc_color'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['maxlength' => 6, 'colorpicker' => true, 'isHexColor' => true, 'decodeEntities' => true, 'tl_class' => 'w50 wizard'],
    'sql' => "varchar(6) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_form_field']['fields']['strc_element'] = [
    'exclude' => true,
    'search' => true,
    'inputType' => 'text',
    'eval' => ['mandatory' => true, 'maxlength' => 64, 'rgxp' => 'alnum', 'tl_class' => 'w50 clr'],
    'sql' => "varchar(255) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_form_field']['fields']['strc_element_attribute'] = [
    'exclude' => true,
    'inputType' => 'listWizard',
    'explanation' => 'structureAttributes',
    'eval' => ['maxlength' => 255, 'decodeEntities' => true, 'helpwizard' => true, 'tl_class' => 'clr'],
    'sql' => 'blob NULL',
];

// Intern: ID des Start-Elements (beim Start die eigene ID). Wird beim Kopieren neu gesetzt.
$GLOBALS['TL_DCA']['tl_form_field']['fields']['strc_pairing'] = [
    'eval' => ['doNotCopy' => true, 'doNotShow' => true],
    'sql' => "int unsigned NOT NULL default '0'",
];
