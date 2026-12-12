<?php

declare(strict_types=1);

/*
 * This file is part of Structure elements.
 *
 * (c) Daniel Herren 2023 <contao@delirius.ch>
 * @license GPL-3.0-or-later
 * @link https://github.com/delirius/contao-structure-elements
 */

$GLOBALS['TL_LANG']['XPL']['structureAttributes'] = [
    ['colspan', '<h3>HTML attributes</h3>One attribute per line in the format <code>name="value"</code>. Several attributes in one line are possible too. CSS ID and class have their own fields.'],
    ['Examples', 'data-bs-toggle="collapse"<br>aria-expanded="false"<br>title="Show"<br>href="#"<br>type="button"'],
    ['colspan', '<h3>Security</h3>When <strong>saving</strong>, the HTML tag and HTML attributes are <strong>checked</strong> against the Contao settings for allowed HTML tags and allowed HTML attributes. Tags and attributes that are not allowed are rejected when saving. If necessary, add them under System → Settings → Security settings.<br><br>Example configuration:'],
    ['Allowed HTML tags:', '&lt;iframe&gt;'],
    ['Allowed HTML attributes:', 'iframe | src,style,allowfullscreen<br>button | type,disabled<br>a | type,role'],
];
