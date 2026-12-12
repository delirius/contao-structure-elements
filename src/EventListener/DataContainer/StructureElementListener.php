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

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Input;
use Contao\StringUtil;
use Delirius\ContaoStructureElements\Pairing\PairingManager;
use Delirius\ContaoStructureElements\Rendering\StructureMarkup;
use Delirius\ContaoStructureElements\StructureElement;

/**
 * DCA-Callbacks für tl_content und tl_form_field.
 */
class StructureElementListener
{
    public function __construct(
        private readonly PairingManager $pairing,
        private readonly StructureMarkup $markup,
    ) {
    }

    /**
     * HTML-Tag prüfen und normalisieren (z. B. "DIV" => "div").
     */
    #[AsCallback(table: 'tl_content', target: 'fields.strc_element.save')]
    #[AsCallback(table: 'tl_form_field', target: 'fields.strc_element.save')]
    public function saveTag(mixed $value, DataContainer $dc): string
    {
        $tag = $this->markup->validTag((string) $value);

        if (null === $tag) {
            throw new \RuntimeException(\sprintf($GLOBALS['TL_LANG']['ERR']['strc_invalid_tag'] ?? 'HTML tag "%s" is not allowed.', StringUtil::specialchars((string) $value)));
        }

        return $tag;
    }

    /**
     * HTML-Attribute gegen die erlaubten Attribute des gewählten Tags prüfen.
     */
    #[AsCallback(table: 'tl_content', target: 'fields.strc_element_attribute.save')]
    #[AsCallback(table: 'tl_form_field', target: 'fields.strc_element_attribute.save')]
    public function saveAttributes(mixed $value, DataContainer $dc): mixed
    {
        // Contao speichert alle Felder gemeinsam: den neuen Tag aus dem Formular lesen
        $tag = Input::post('strc_element') ?? Input::post('strc_element_'.$dc->id) ?? ($this->pairing->fetchRow($dc->table, (int) $dc->id)['strc_element'] ?? 'div');
        $tag = $this->markup->validTag((string) $tag) ?? 'div';

        $invalid = $this->markup->invalidAttributes(StringUtil::deserialize($value, true), $tag);

        if ([] !== $invalid) {
            throw new \RuntimeException(\sprintf($GLOBALS['TL_LANG']['ERR']['strc_invalid_attributes'] ?? 'Not allowed for <%s>: %s', $tag, StringUtil::specialchars(implode(', ', $invalid))));
        }

        return $value;
    }

    #[AsCallback(table: 'tl_content', target: 'config.onsubmit')]
    #[AsCallback(table: 'tl_form_field', target: 'config.onsubmit')]
    public function onSubmit(DataContainer $dc): void
    {
        $table = $dc->table;
        $row = $this->pairing->fetchRow($table, (int) $dc->id);

        if (null === $row) {
            return;
        }

        if (StructureElement::isStart($table, $row['type'])) {
            $this->pairing->saveStart($table, (int) $row['id']);

            return;
        }

        if (StructureElement::isStop($table, $row['type'])) {
            // Verknüpftes Stop (z. B. Auge geklickt): Sichtbarkeit an den Start übergeben.
            // Ein neues Element vom Typ Stop wird zum Start-Element mit eigenem Stop.
            if ($this->pairing->isPairedStop($table, $row)) {
                $this->pairing->applyStopVisibility($table, $row);
            } else {
                $this->pairing->saveStart($table, (int) $row['id']);
            }

            return;
        }

        // Typ eines Start-Elements wurde geändert: zugehöriges Stop entfernen
        if ((int) $row['strc_pairing'] === (int) $row['id']) {
            $this->pairing->releaseFormerStart($table, (int) $row['id']);
        }
    }

    #[AsCallback(table: 'tl_content', target: 'config.oncopy')]
    #[AsCallback(table: 'tl_form_field', target: 'config.oncopy')]
    public function onCopy(int|string $insertId, DataContainer $dc): void
    {
        $row = $this->pairing->fetchRow($dc->table, (int) $insertId);

        if (null !== $row && StructureElement::isStructure($dc->table, $row['type'])) {
            $this->pairing->registerCopy($dc->table, (int) $dc->id, (int) $insertId);
        }
    }

    #[AsCallback(table: 'tl_content', target: 'config.oncut')]
    #[AsCallback(table: 'tl_form_field', target: 'config.oncut')]
    public function onCut(DataContainer $dc): void
    {
        $row = $this->pairing->fetchRow($dc->table, (int) $dc->id);

        if (null !== $row && StructureElement::isStart($dc->table, $row['type'])) {
            $this->pairing->syncStops($dc->table, (int) $row['id']);
        }
    }

    #[AsCallback(table: 'tl_content', target: 'config.ondelete')]
    #[AsCallback(table: 'tl_form_field', target: 'config.ondelete')]
    public function onDelete(DataContainer $dc, int|string $undoId = 0): void
    {
        $row = $this->pairing->fetchRow($dc->table, (int) $dc->id);

        if (null !== $row && StructureElement::isStructure($dc->table, $row['type'])) {
            $this->pairing->deletePartners($dc->table, $row, (int) $undoId);
        }
    }
}
