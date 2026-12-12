<?php

declare(strict_types=1);

/*
 * This file is part of Structure elements.
 *
 * (c) Daniel Herren 2023 <contao@delirius.ch>
 * @license GPL-3.0-or-later
 * @link https://github.com/delirius/contao-structure-elements
 */

namespace Delirius\ContaoStructureElements\Widget\Frontend;

use Contao\Widget;
use Delirius\ContaoStructureElements\Rendering\StructureMarkup;

/**
 * Formularfeld: schliessender Tag. Template: form_structureStop.html.twig
 */
class FormStructureStop extends Widget
{
    public const TYPE = 'form_structure_stop';

    protected $strTemplate = 'form_structureStop';

    protected $strPrefix = 'widget widget-structure';

    /**
     * Im Template verfügbar als "structureTag".
     */
    protected string $structureTag = 'div';

    public function validate(): void
    {
    }

    public function parse($arrAttributes = null): string
    {
        if ($preview = BackendPreview::render($this, true)) {
            return $preview;
        }

        $this->structureTag = StructureMarkup::tag($this->strc_element);

        return parent::parse($arrAttributes);
    }

    /**
     * In Contao 5 abstrakt; die Ausgabe erfolgt über parse() und das Template.
     */
    public function generate(): string
    {
        return '</'.StructureMarkup::tag($this->strc_element).'>';
    }
}
