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

use Contao\CoreBundle\String\HtmlAttributes;
use Contao\Widget;
use Delirius\ContaoStructureElements\Rendering\StructureMarkup;

/**
 * Formularfeld: öffnender Tag. Template: form_structureStart.html.twig
 */
class FormStructureStart extends Widget
{
    public const TYPE = 'form_structure_start';

    protected $strTemplate = 'form_structureStart';

    protected $strPrefix = 'widget widget-structure';

    /**
     * Im Template verfügbar als "structureTag" und "structureAttributes".
     */
    protected string $structureTag = 'div';

    protected HtmlAttributes|null $structureAttributes = null;

    public function validate(): void
    {
    }

    public function parse($arrAttributes = null): string
    {
        if ($preview = BackendPreview::render($this, false)) {
            return $preview;
        }

        $this->structureTag = StructureMarkup::tag($this->strc_element);
        $this->structureAttributes = StructureMarkup::attributes($this->strc_element_attribute);

        return parent::parse($arrAttributes);
    }

    /**
     * In Contao 5 abstrakt; die Ausgabe erfolgt über parse() und das Template.
     */
    public function generate(): string
    {
        $attributes = (new HtmlAttributes())
            ->addClass([$this->strPrefix, (string) $this->class])
            ->mergeWith(StructureMarkup::attributes($this->strc_element_attribute));

        return '<'.StructureMarkup::tag($this->strc_element).$attributes.'>';
    }
}
