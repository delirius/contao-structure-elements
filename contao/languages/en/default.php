<?php

declare (strict_types = 1);

/*
 * This file is part of Structure elements.
 *
 * (c) Daniel Herren 2023 <contao@delirius.ch>
 * @license GPL-3.0-or-later
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/delirius/contao-structure-elements
 */

use Delirius\ContaoStructureElements\Controller\ContentElement\StructureStartController;
use Delirius\ContaoStructureElements\Controller\ContentElement\StructureStopController;
use Delirius\ContaoStructureElements\Widget\Frontend\FormStructureStart;
use Delirius\ContaoStructureElements\Widget\Frontend\FormStructureStop;
$GLOBALS['TL_LANG']['CTE']['structure_elements'] = 'Structure elements';
$GLOBALS['TL_LANG']['CTE'][StructureStartController::TYPE] = ['Structure start element', ''];
$GLOBALS['TL_LANG']['CTE'][StructureStopController::TYPE] = ['Structure stop element', ''];

$GLOBALS['TL_LANG']['FFL'][FormStructureStart::TYPE] = array('Structure start element', '');
$GLOBALS['TL_LANG']['FFL'][FormStructureStop::TYPE] = array('Structure stop element', '');

$GLOBALS['TL_LANG']['MSC']['strc_goto_start'] = 'Go to the start element';
$GLOBALS['TL_LANG']['MSC']['strc_goto_stop'] = 'Go to the stop element';

$GLOBALS['TL_LANG']['ERR']['strc_invalid_tag'] = '"%s" is not an allowed HTML tag. Allowed tags: System → Settings → Security settings.';
$GLOBALS['TL_LANG']['ERR']['strc_invalid_attributes'] = 'Not allowed for &lt;%s&gt;: %s. Allowed attributes: System → Settings → Security settings.';
