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
    ['colspan', '<h3>HTML-Attribute</h3>Ein Attribut pro Zeile im Format <code>name="wert"</code>. Mehrere Attribute in einer Zeile sind ebenfalls möglich. CSS-ID und Klasse werden in den eigenen Feldern erfasst.'],
    ['Beispiele', 'data-bs-toggle="collapse"<br>aria-expanded="false"<br>title="Anzeigen"<br>href="#"<br>type="button"'],
    ['colspan', '<h3>Sicherheit</h3>Beim <strong>Speichern</strong> werden HTML-Tag und HTML-Attribute gemäss den Contao-Einstellungen für erlaubte HTML-Tags und erlaubte HTML-Attribute <strong>geprüft</strong>. Nicht erlaubte Tags und Attribute werden beim Speichern abgelehnt. Wenn nötig, unter System → Einstellungen → Sicherheitseinstellungen ergänzen.<br><br>Beispiel-Konfiguration:'],
    ['Erlaubte HTML-Tags:', '&lt;iframe&gt;'],
    ['Erlaubte HTML-Attribute:', 'iframe | src,style,allowfullscreen<br>button | type,disabled<br>a | type,role'],
];
