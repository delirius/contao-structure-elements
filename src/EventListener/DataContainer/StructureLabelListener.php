<?php

declare(strict_types=1);

/*
 * This file is part of Structure elements.
 *
 * (c) Daniel Herren 2023 <contao@delirius.ch>
 * @license GPL-3.0-or-later
 * @link https://github.com/delirius/contao-structure-elements
 */

namespace Delirius\ContaoStructureElements\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\System;
use Delirius\ContaoStructureElements\StructureElement;

/**
 * Struktur-Elemente einzeilig: hängt die Vorschau an die Titelzeile an.
 *
 * Contaos Label-Callback (ab 5.7) wird eingepackt, nicht ersetzt. Er liefert
 * [Titel, Vorschau, Status]; eine leere Vorschau gibt Contao nicht aus.
 * In älteren Versionen gibt es ihn nicht, dort bleibt die Vorschau in der zweiten Zeile.
 */
#[AsHook('loadDataContainer', priority: -32)]
class StructureLabelListener
{
    public function __invoke(string $table): void
    {
        $original = $GLOBALS['TL_DCA'][$table]['list']['label']['label_callback'] ?? null;

        if (!StructureElement::supports($table) || null === $original) {
            return;
        }

        $GLOBALS['TL_DCA'][$table]['list']['label']['label_callback'] = static function (array $row, mixed ...$args) use ($table, $original): mixed {
            $label = \is_array($original)
                ? System::importStatic($original[0])->{$original[1]}($row, ...$args)
                : $original($row, ...$args);

            // Nur die eigene Vorschau verschieben, Fehlermeldungen bleiben in der zweiten Zeile
            if (
                \is_array($label)
                && StructureElement::isStructure($table, $row['type'] ?? null)
                && str_contains($label[1] ?? '', 'structure-element-preview')
            ) {
                $label[0] .= ' '.trim($label[1]);
                $label[1] = '';
            }

            return $label;
        };
    }
}
