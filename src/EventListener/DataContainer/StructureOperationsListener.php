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

use Contao\Backend;
use Contao\CoreBundle\DataContainer\DataContainerOperation;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\Image;
use Contao\StringUtil;
use Delirius\ContaoStructureElements\StructureElement;

/**
 * Buttons der Struktur-Elemente in der Backend-Liste.
 *
 * - Stop: Bearbeiten, Kopieren und Verschieben ausgeblendet (läuft über den Start).
 * - Start und Stop: Das Auge schaltet beide Elemente um. Statt des AJAX-Toggles
 *   ist es ein normaler Link, damit die Seite neu lädt und beide Elemente den
 *   neuen Zustand zeigen.
 *
 * Contaos eigene Callbacks (Rechteprüfung) werden nicht ersetzt, sondern eingepackt.
 * Die Priorität liegt unter der von Contao (DefaultOperationsListener 200, #[AsCallback] -16).
 */
#[AsHook('loadDataContainer', priority: -32)]
class StructureOperationsListener
{
    private const HIDE_ON_STOP = ['edit', 'copy', 'cut'];

    public function __invoke(string $table): void
    {
        if (!StructureElement::supports($table)) {
            return;
        }

        foreach ([...self::HIDE_ON_STOP, 'toggle'] as $name) {
            $original = $GLOBALS['TL_DCA'][$table]['list']['operations'][$name]['button_callback'] ?? null;

            // Contao legt seine Standard-Buttons mit Closures an. Andere Callbacks bleiben unverändert.
            if (!\is_array($GLOBALS['TL_DCA'][$table]['list']['operations'][$name] ?? null) || (null !== $original && !$original instanceof \Closure)) {
                continue;
            }

            $GLOBALS['TL_DCA'][$table]['list']['operations'][$name]['button_callback'] = static function (DataContainerOperation $operation) use ($table, $name, $original): void {
                $type = $operation->getRecord()['type'] ?? null;

                if (!StructureElement::isStructure($table, $type)) {
                    $original?->__invoke($operation);

                    return;
                }

                if (\in_array($name, self::HIDE_ON_STOP, true) && StructureElement::isStop($table, $type)) {
                    $operation->hide();

                    return;
                }

                $original?->__invoke($operation);

                if ('toggle' === $name) {
                    self::renderToggleAsLink($operation);
                }
            };
        }
    }

    private static function renderToggleAsLink(DataContainerOperation $operation): void
    {
        // Keine Berechtigung (Contao hat den Link entfernt): Standarddarstellung behalten
        if (null !== $operation->getHtml() || empty($operation['href'])) {
            return;
        }

        parse_str(StringUtil::decodeEntities($operation['href']), $params);
        $field = $params['field'] ?? null;
        $record = $operation->getRecord();

        if (null === $field || !\array_key_exists($field, $record)) {
            return;
        }

        $table = $operation->getDataContainer()->table;
        $reverse = $GLOBALS['TL_DCA'][$table]['fields'][$field]['reverseToggle'] ?? false;
        $visible = $reverse ? !$record[$field] : (bool) $record[$field];

        // Titel wie bei Contao: label[1] = ausblenden, label[2] = einblenden
        $title = (string) ($operation['title'] ?? '');
        $label = StringUtil::resolveReferences($GLOBALS['TL_DCA'][$table]['list']['operations']['toggle']['label'] ?? null);

        if (!$visible && \is_array($label) && isset($label[2])) {
            $title = \sprintf($label[2], $record['id']);
        }

        $operation->setHtml(\sprintf(
            '<a href="%s" title="%s" class="toggle" data-turbo-prefetch="false" data-action="contao--scroll-offset#store">%s</a>',
            Backend::addToUrl($operation['href'].'&amp;id='.$record['id']),
            StringUtil::specialchars($title),
            Image::getHtml($visible ? 'visible.svg' : 'invisible.svg', $title),
        ));
    }
}
