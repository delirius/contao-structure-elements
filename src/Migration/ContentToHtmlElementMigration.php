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
use Delirius\ContaoStructureElements\Pairing\PairingManager;
use Delirius\ContaoStructureElements\StructureElement;
use Doctrine\DBAL\Connection;

/**
 * Das Feld "Inhalt" (strc_content) entfällt. Vorhandener Inhalt wird in ein
 * HTML-Element direkt nach dem Start-Element (also innerhalb der Struktur) verschoben.
 *
 * HTML statt Text-Element: Das HTML-Element hat keinen Wrapper und funktioniert
 * deshalb auch innerhalb von <button>, <a> oder <span>. Insert-Tags bleiben erhalten.
 */
class ContentToHtmlElementMigration extends AbstractMigration
{
    private const COPY_FIELDS = [
        'tl_content' => ['invisible', 'start', 'stop', 'protected', 'groups'],
        'tl_form_field' => ['invisible'],
    ];

    public function __construct(
        private readonly Connection $connection,
        private readonly PairingManager $pairing,
    ) {
    }

    public function getName(): string
    {
        return 'Structure elements: Feld "Inhalt" in HTML-Elemente umwandeln';
    }

    public function shouldRun(): bool
    {
        foreach (array_keys(StructureElement::TYPES) as $table) {
            if ($this->countPending($table) > 0) {
                return true;
            }
        }

        return false;
    }

    public function run(): MigrationResult
    {
        $converted = 0;

        foreach (array_keys(StructureElement::TYPES) as $table) {
            if (!$this->hasColumn($table, 'strc_content')) {
                continue;
            }

            $starts = $this->connection->fetchAllAssociative(
                "SELECT * FROM $table WHERE type = ? AND TRIM(strc_content) != '' ORDER BY pid, sorting",
                [StructureElement::startType($table)],
            );

            $columns = $this->pairing->tableColumns($table);

            foreach ($starts as $start) {
                $html = [
                    'pid' => $start['pid'],
                    'sorting' => $this->pairing->makeRoomAfter($table, $start),
                    'tstamp' => time(),
                    'type' => 'html',
                    'html' => $start['strc_content'],
                ];

                if (StructureElement::hasPtable($table)) {
                    $html['ptable'] = $start['ptable'];
                }

                foreach (self::COPY_FIELDS[$table] as $field) {
                    if (\in_array($field, $columns, true)) {
                        $html[$field] = $start[$field];
                    }
                }

                $this->connection->insert($table, $this->pairing->quoteKeys($html));
                $this->connection->update($table, ['strc_content' => ''], ['id' => $start['id']]);

                ++$converted;
            }
        }

        return $this->createResult(true, \sprintf('%d Struktur-Element(e): Inhalt in HTML-Element verschoben.', $converted));
    }


    private function countPending(string $table): int
    {
        if (!$this->hasColumn($table, 'strc_content')) {
            return 0;
        }

        return (int) $this->connection->fetchOne(
            "SELECT COUNT(*) FROM $table WHERE type = ? AND TRIM(strc_content) != ''",
            [StructureElement::startType($table)],
        );
    }

    private function hasColumn(string $table, string $column): bool
    {
        return \in_array($column, $this->pairing->tableColumns($table), true);
    }

}
