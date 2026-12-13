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

use Contao\System;
use Contao\Widget;
use Delirius\ContaoStructureElements\Rendering\StructureMarkup;

/**
 * Backend-Vorschau der Formularfelder (gleiches Template wie bei den Inhaltselementen).
 */
final class BackendPreview
{
    /**
     * Gibt im Backend die Vorschau zurück, im Frontend null.
     */
    public static function render(Widget $widget, bool $isStop): string|null
    {
        $container = System::getContainer();
        $request = $container->get('request_stack')->getCurrentRequest();

        if (!$request || !$container->get('contao.routing.scope_matcher')->isBackendRequest($request)) {
            return null;
        }

        $row = [
            'id' => $widget->id,
            'type' => $widget->type,
            'strc_pairing' => $widget->strc_pairing,
            'strc_title' => $widget->strc_title,
            'strc_color' => $widget->strc_color,
            'strc_element' => $widget->strc_element,
            'class' => $widget->class,
            'strc_element_attribute' => $widget->strc_element_attribute,
        ];

        return $container->get('twig')->render(
            '@Contao/backend/structure_element_preview.html.twig',
            $container->get(StructureMarkup::class)->preview('tl_form_field', $row, $isStop),
        );
    }
}
