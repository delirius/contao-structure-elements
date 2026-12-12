<?php

declare(strict_types=1);

/*
 * This file is part of Structure elements.
 *
 * (c) Daniel Herren 2023 <contao@delirius.ch>
 * @license GPL-3.0-or-later
 * @link https://github.com/delirius/contao-structure-elements
 */

namespace Delirius\ContaoStructureElements\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Contao\StringUtil;
use Delirius\ContaoStructureElements\Pairing\PairingManager;
use Delirius\ContaoStructureElements\Rendering\StructureMarkup;
use Delirius\ContaoStructureElements\StructureElement;
use Doctrine\DBAL\Connection;

/**
 * Bringt bestehende Paare (aus Version 1.x) auf den Stand von 2.x:
 *
 * - HTML-Tag und HTML-Attribute werden seit 2.0 beim Speichern geprüft und im
 *   Frontend nur noch ausgegeben. Nicht erlaubte Tags werden zu "div", nicht
 *   erlaubte Attribute entfernt (wie bisher bei der Frontend-Ausgabe).
 * - Das Stop-Element übernimmt Tag, Backend-Felder und Sichtbarkeit des Starts.
 */
class NormalizeStructureElementsMigration extends AbstractMigration
{
    public function __construct(
        private readonly Connection $connection,
        private readonly PairingManager $pairing,
        private readonly StructureMarkup $markup,
    ) {
    }

    public function getName(): string
    {
        return 'Structure elements: HTML prüfen und Stop-Elemente abgleichen';
    }

    public function shouldRun(): bool
    {
        foreach (array_keys(StructureElement::TYPES) as $table) {
            if ([] !== $this->findStartsToFix($table)) {
                return true;
            }
        }

        return false;
    }

    public function run(): MigrationResult
    {
        $count = 0;

        foreach (array_keys(StructureElement::TYPES) as $table) {
            foreach ($this->findStartsToFix($table) as $start) {
                $fixed = $this->normalize($start);

                if ($this->hasChanges($start, $fixed)) {
                    $this->connection->update($table, $fixed, ['id' => $start['id']]);
                }

                $this->pairing->syncStops($table, (int) $start['id']);
                ++$count;
            }
        }

        return $this->createResult(true, \sprintf('%d Struktur-Element(e) bereinigt.', $count));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function findStartsToFix(string $table): array
    {
        $columns = $this->pairing->tableColumns($table);

        foreach ([...StructureElement::syncFields($table), 'strc_element_attribute', 'strc_pairing'] as $field) {
            if (!\in_array($field, $columns, true)) {
                return [];
            }
        }

        $platform = $this->connection->getDatabasePlatform();
        $differs = [];

        foreach (StructureElement::syncFields($table) as $field) {
            $column = $platform->quoteSingleIdentifier($field);
            $differs[] = "NOT (stop.$column <=> start.$column)";
        }

        $starts = $this->connection->fetchAllAssociative(
            "SELECT start.*, EXISTS(
                SELECT 1 FROM $table stop WHERE stop.type = ? AND stop.strc_pairing = start.id AND (".implode(' OR ', $differs).")
            ) AS stop_differs
            FROM $table start WHERE start.type = ?",
            [StructureElement::stopType($table), StructureElement::startType($table)],
        );

        $result = [];

        foreach ($starts as $start) {
            $differ = (bool) $start['stop_differs'];
            unset($start['stop_differs']);

            if ($differ || $this->hasChanges($start, $this->normalize($start))) {
                $result[] = $start;
            }
        }

        return $result;
    }

    /**
     * Vergleicht feldweise: Ein Array-Vergleich mit !== würde auch die Reihenfolge
     * der Spalten in der Datenbank berücksichtigen (Endlosschleife der Migration).
     *
     * @param array<string, mixed> $start
     * @param array<string, mixed> $fixed
     */
    private function hasChanges(array $start, array $fixed): bool
    {
        foreach ($fixed as $field => $value) {
            if ($start[$field] !== $value) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $start
     *
     * @return array{strc_element: string, strc_element_attribute: string|null}
     */
    private function normalize(array $start): array
    {
        $tag = $this->markup->validTag((string) $start['strc_element']) ?? 'div';
        $lines = StringUtil::deserialize($start['strc_element_attribute'], true);
        $clean = $this->markup->cleanAttributes($lines, $tag);

        // Unverändert lassen, wenn nichts entfernt wurde (keine reine Umformatierung)
        $attributes = [] === $this->markup->invalidAttributes($lines, $tag) ? $start['strc_element_attribute'] : ([] === $clean ? null : serialize($clean));

        return ['strc_element' => $tag, 'strc_element_attribute' => $attributes];
    }
}
