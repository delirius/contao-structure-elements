<?php

declare(strict_types=1);

/*
 * This file is part of Structure elements.
 *
 * (c) Daniel Herren 2023 <contao@delirius.ch>
 * @license GPL-3.0-or-later
 * @link https://github.com/delirius/contao-structure-elements
 */

namespace Delirius\ContaoStructureElements\Pairing;

use Contao\StringUtil;
use Delirius\ContaoStructureElements\StructureElement;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Attribute\AttributeBagInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Hält Start- und Stop-Element zusammen.
 *
 * Kopieren: Contao ruft den oncopy_callback pro kopiertem Datensatz auf (auch für
 * Kind-Elemente beim Kopieren von Seiten, Artikeln, Formularen oder Elementgruppen).
 * Start und Stop werden dabei in getrennten Aufrufen kopiert. Deshalb werden die
 * Kopien hier gesammelt (alte ID => neue ID) und erst am Ende des Requests mit
 * finalizeCopies() neu verknüpft.
 */
class PairingManager implements ResetInterface
{
    /**
     * @var array<string, array<int, int>> Tabelle => [alte ID => neue ID]
     */
    private array $copies = [];

    public function __construct(
        private readonly Connection $connection,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function registerCopy(string $table, int $oldId, int $newId): void
    {
        if ($oldId > 0 && $newId > 0) {
            $this->copies[$table][$oldId] = $newId;
        }
    }

    public function hasPendingCopies(): bool
    {
        return [] !== $this->copies;
    }

    /**
     * Verknüpft alle in diesem Request kopierten Struktur-Elemente neu.
     *
     * - Start und Stop kopiert: die Kopien werden miteinander verknüpft.
     * - Nur Start kopiert: direkt nach dem Start wird ein neues Stop-Element erstellt.
     * - Nur Stop kopiert: die Stop-Kopie wird gelöscht.
     */
    public function finalizeCopies(): void
    {
        $copies = $this->copies;
        $this->copies = [];

        foreach ($copies as $table => $map) {
            $startType = StructureElement::startType($table);
            $stopType = StructureElement::stopType($table);

            foreach ($map as $oldId => $newId) {
                $newStart = $this->fetchRow($table, $newId);

                if (null === $newStart || $startType !== $newStart['type']) {
                    continue;
                }

                $this->connection->update($table, ['strc_pairing' => $newId], ['id' => $newId]);
                $newStart['strc_pairing'] = $newId;

                $oldStopIds = $this->connection->fetchFirstColumn(
                    "SELECT id FROM $table WHERE type = ? AND strc_pairing = ? ORDER BY sorting, id",
                    [$stopType, $oldId],
                );

                $newStopId = null;

                foreach ($oldStopIds as $oldStopId) {
                    if (isset($map[(int) $oldStopId])) {
                        $newStopId = $map[(int) $oldStopId];
                        break;
                    }
                }

                if (null !== $newStopId) {
                    $this->connection->update($table, ['strc_pairing' => $newId], ['id' => $newStopId]);
                    $this->syncStops($table, $newId);
                } else {
                    $this->createStop($table, $newStart);
                }
            }

            // Kopierte Stop-Elemente ohne kopierten Start entfernen (strc_pairing ist doNotCopy)
            foreach ($map as $newId) {
                $this->connection->delete($table, ['id' => $newId, 'type' => $stopType, 'strc_pairing' => 0]);
            }
        }
    }

    /**
     * Wird beim Speichern aufgerufen: Defaults setzen, Stop erzeugen und synchronisieren.
     */
    public function saveStart(string $table, int $id): void
    {
        $row = $this->fetchRow($table, $id);

        if (null === $row) {
            return;
        }

        // Wurde als Typ das Stop-Element gewählt, wird es in ein Start-Element umgewandelt
        $row['type'] = StructureElement::startType($table);
        $row['strc_pairing'] = $id;
        $row['strc_color'] = $row['strc_color'] ?: StructureElement::randomColor();
        $row['strc_element'] = $row['strc_element'] ?: 'div';

        $this->connection->update(
            $table,
            [
                'type' => $row['type'],
                'strc_pairing' => $id,
                'strc_color' => $row['strc_color'],
                'strc_element' => $row['strc_element'],
            ],
            ['id' => $id],
        );

        if (!$this->hasStop($table, $id)) {
            $this->createStop($table, $row, time());
        }

        $this->syncStops($table, $id, true);
    }

    /**
     * Das Auge wurde beim Stop-Element geklickt: Der Start übernimmt die
     * Sichtbarkeit, danach werden alle Stops wieder vom Start abgeglichen.
     *
     * @param array<string, mixed> $stop
     */
    public function applyStopVisibility(string $table, array $stop): void
    {
        $startId = (int) $stop['strc_pairing'];
        $data = ['tstamp' => time()];

        foreach (StructureElement::VISIBILITY_FIELDS[$table] ?? [] as $field) {
            if (\array_key_exists($field, $stop)) {
                $data[$field] = $stop[$field];
            }
        }

        $this->connection->update($table, $this->quoteKeys($data), ['id' => $startId]);
        $this->syncStops($table, $startId, true);
    }

    /**
     * Ein ehemaliges Start-Element hat einen anderen Typ bekommen: Stop entfernen.
     */
    public function releaseFormerStart(string $table, int $id): void
    {
        $this->connection->delete($table, ['type' => StructureElement::stopType($table), 'strc_pairing' => $id]);
        $this->connection->update($table, ['strc_pairing' => 0], ['id' => $id]);
    }

    /**
     * Überträgt Backend-Felder und Parent vom Start auf das Stop-Element.
     * Liegt das Stop danach in einem anderen Parent als der Start (Start verschoben),
     * wird es direkt nach dem Start einsortiert.
     */
    public function syncStops(string $table, int $startId, bool $touch = false): void
    {
        $start = $this->fetchRow($table, $startId);

        if (null === $start) {
            return;
        }

        $stops = $this->connection->fetchAllAssociative(
            "SELECT * FROM $table WHERE type = ? AND strc_pairing = ?",
            [StructureElement::stopType($table), $startId],
        );

        foreach ($stops as $stop) {
            $data = array_intersect_key($start, array_flip(StructureElement::syncFields($table)));

            if ($touch) {
                $data['tstamp'] = time();
            }

            if (!$this->isSameScope($table, $start, $stop)) {
                $data['pid'] = $start['pid'];

                if (StructureElement::hasPtable($table)) {
                    $data['ptable'] = $start['ptable'];
                }

                $data['sorting'] = $this->makeRoomAfter($table, $start);
            }

            $this->connection->update($table, $this->quoteKeys($data), ['id' => $stop['id']]);
        }
    }

    /**
     * Löscht die Partner eines Elements und legt sie in denselben Undo-Eintrag,
     * damit "Wiederherstellen" beide Elemente zurückholt.
     */
    public function deletePartners(string $table, array $row, int $undoId = 0): void
    {
        $startId = StructureElement::isStart($table, $row['type'] ?? null) ? (int) $row['id'] : (int) ($row['strc_pairing'] ?? 0);

        if ($startId <= 0) {
            return;
        }

        $partners = $this->connection->fetchAllAssociative(
            "SELECT * FROM $table WHERE id != ? AND (id = ? OR strc_pairing = ?) AND type IN (?, ?)",
            [(int) $row['id'], $startId, $startId, StructureElement::startType($table), StructureElement::stopType($table)],
        );

        if ([] === $partners) {
            return;
        }

        $this->appendToUndo($undoId, $table, $partners);

        foreach ($partners as $partner) {
            $this->connection->delete($table, ['id' => $partner['id']]);
        }
    }

    /**
     * Ein Stop-Element, dessen Start existiert, ist bereits verknüpft.
     */
    public function isPairedStop(string $table, array $row): bool
    {
        $startId = (int) ($row['strc_pairing'] ?? 0);

        return $startId > 0 && false !== $this->connection->fetchOne(
            "SELECT id FROM $table WHERE id = ? AND type = ?",
            [$startId, StructureElement::startType($table)],
        );
    }

    /**
     * ID des Partner-Elements (für den Anker in der Backend-Vorschau).
     */
    public function findPartnerId(string $table, int $id, string|null $type, int $pairing): int|null
    {
        if (StructureElement::isStop($table, $type)) {
            return $pairing > 0 ? $pairing : null;
        }

        $stopId = $this->connection->fetchOne(
            "SELECT id FROM $table WHERE type = ? AND strc_pairing = ? ORDER BY sorting, id",
            [StructureElement::stopType($table), $id],
        );

        return false === $stopId ? null : (int) $stopId;
    }

    public function reset(): void
    {
        $this->copies = [];
    }

    private function hasStop(string $table, int $startId): bool
    {
        return false !== $this->connection->fetchOne(
            "SELECT id FROM $table WHERE type = ? AND strc_pairing = ?",
            [StructureElement::stopType($table), $startId],
        );
    }

    /**
     * @param array<string, mixed> $start
     */
    private function createStop(string $table, array $start, int|null $tstamp = null): void
    {
        $stop = [
            'pid' => $start['pid'],
            'sorting' => $this->makeRoomAfter($table, $start),
            'tstamp' => $tstamp ?? (int) $start['tstamp'],
            'type' => StructureElement::stopType($table),
            'strc_pairing' => (int) $start['id'],
        ];

        if (StructureElement::hasPtable($table)) {
            $stop['ptable'] = $start['ptable'];
        }

        foreach (StructureElement::syncFields($table) as $field) {
            if (\array_key_exists($field, $start)) {
                $stop[$field] = $start[$field];
            }
        }

        $this->connection->insert($table, $this->quoteKeys($stop));

        // Ein frisch kopierter, noch nie gespeicherter Start (tstamp=0) wird von Contao
        // verworfen, wenn der Benutzer abbricht. Das Stop-Element soll dann mitgehen.
        if (0 === (int) $stop['tstamp']) {
            $this->markAsNewRecord($table, (int) $this->connection->lastInsertId());
        }
    }

    /**
     * Gibt einen Sorting-Wert direkt nach $row zurück und schafft bei Bedarf Platz.
     *
     * @param array<string, mixed> $row
     */
    public function makeRoomAfter(string $table, array $row): int
    {
        [$scopeSql, $scopeParams] = $this->scopeCondition($table, $row);
        $sorting = (int) $row['sorting'];

        $next = $this->connection->fetchOne(
            "SELECT MIN(sorting) FROM $table WHERE $scopeSql AND id != ? AND sorting >= ?",
            [...$scopeParams, $row['id'], $sorting],
        );

        if (null === $next || false === $next) {
            return $sorting + 128;
        }

        if ((int) $next - $sorting > 1) {
            return intdiv($sorting + (int) $next, 2);
        }

        $this->connection->executeStatement(
            "UPDATE $table SET sorting = sorting + 2 WHERE $scopeSql AND id != ? AND sorting >= ?",
            [...$scopeParams, $row['id'], $sorting],
        );

        return $sorting + 1;
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{0: string, 1: list<mixed>}
     */
    private function scopeCondition(string $table, array $row): array
    {
        if (StructureElement::hasPtable($table)) {
            return ['pid = ? AND ptable = ?', [$row['pid'], $row['ptable']]];
        }

        return ['pid = ?', [$row['pid']]];
    }

    /**
     * @param array<string, mixed> $a
     * @param array<string, mixed> $b
     */
    private function isSameScope(string $table, array $a, array $b): bool
    {
        if ((int) $a['pid'] !== (int) $b['pid']) {
            return false;
        }

        return !StructureElement::hasPtable($table) || $a['ptable'] === $b['ptable'];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function fetchRow(string|null $table, int $id): array|null
    {
        if (!StructureElement::supports($table) || $id <= 0) {
            return null;
        }

        $row = $this->connection->fetchAssociative("SELECT * FROM $table WHERE id = ?", [$id]);

        return false === $row ? null : $row;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function appendToUndo(int $undoId, string $table, array $rows): void
    {
        if ($undoId <= 0) {
            return;
        }

        $data = $this->connection->fetchOne('SELECT data FROM tl_undo WHERE id = ?', [$undoId]);

        if (false === $data) {
            return;
        }

        $data = StringUtil::deserialize($data, true);

        foreach ($rows as $row) {
            $data[$table][] = $row;
        }

        $this->connection->update('tl_undo', ['data' => serialize($data)], ['id' => $undoId]);
    }

    /**
     * Spaltennamen quoten ("groups" ist in MySQL 8 reserviert).
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function quoteKeys(array $data): array
    {
        $platform = $this->connection->getDatabasePlatform();
        $quoted = [];

        foreach ($data as $column => $value) {
            $quoted[$platform->quoteSingleIdentifier($column)] = $value;
        }

        return $quoted;
    }

    /**
     * Spaltennamen einer Tabelle (leer, wenn die Tabelle fehlt). Für Migrationen.
     *
     * @return list<string>
     */
    public function tableColumns(string $table): array
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist([$table])) {
            return [];
        }

        return array_map(
            static fn ($column): string => strtolower($column->getName()),
            array_values($schemaManager->listTableColumns($table)),
        );
    }

    private function markAsNewRecord(string $table, int $id): void
    {
        $request = $this->requestStack->getCurrentRequest();

        if (null === $request || !$request->hasSession()) {
            return;
        }

        try {
            $bag = $request->getSession()->getBag('contao_backend');
        } catch (\InvalidArgumentException) {
            return;
        }

        if (!$bag instanceof AttributeBagInterface) {
            return;
        }

        $records = $bag->get('new_records', []);
        $records[$table][] = $id;
        $bag->set('new_records', $records);
    }
}
