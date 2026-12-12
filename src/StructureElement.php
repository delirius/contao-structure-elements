<?php

declare(strict_types=1);

/*
 * This file is part of Structure elements.
 *
 * (c) Daniel Herren 2023 <contao@delirius.ch>
 * @license GPL-3.0-or-later
 * @link https://github.com/delirius/contao-structure-elements
 */

namespace Delirius\ContaoStructureElements;

/**
 * Zentrale Definition der Struktur-Typen pro Tabelle.
 *
 * Ein Paar besteht aus genau einem Start- und einem Stop-Datensatz. Beide tragen
 * in strc_pairing die ID des Start-Elements (beim Start also die eigene ID).
 */
final class StructureElement
{
    public const TYPES = [
        'tl_content' => ['start' => 'structure_start', 'stop' => 'structure_stop'],
        'tl_form_field' => ['start' => 'form_structure_start', 'stop' => 'form_structure_stop'],
    ];

    /**
     * Felder, die vom Start auf das Stop-Element übertragen werden (Backend-Darstellung).
     */
    public const SYNC_FIELDS = ['strc_title', 'strc_color', 'strc_element'];

    /**
     * Sichtbarkeit: wird vom Start auf das Stop übertragen, damit Contao beide
     * gleich behandelt (Auge, Anzeigen ab/bis, geschützt).
     */
    public const VISIBILITY_FIELDS = [
        'tl_content' => ['invisible', 'start', 'stop', 'protected', 'groups'],
        'tl_form_field' => ['invisible'],
    ];

    private const COLORS = ['990000', 'cc3300', '666600', '336600', '0066cc', '0033cc', '6600cc', '990099', '777777'];

    public static function supports(string|null $table): bool
    {
        return null !== $table && isset(self::TYPES[$table]);
    }

    public static function startType(string $table): string
    {
        return self::TYPES[$table]['start'];
    }

    public static function stopType(string $table): string
    {
        return self::TYPES[$table]['stop'];
    }

    public static function isStart(string $table, string|null $type): bool
    {
        return self::supports($table) && $type === self::startType($table);
    }

    public static function isStop(string $table, string|null $type): bool
    {
        return self::supports($table) && $type === self::stopType($table);
    }

    public static function isStructure(string $table, string|null $type): bool
    {
        return self::isStart($table, $type) || self::isStop($table, $type);
    }

    /**
     * tl_content hat einen dynamischen Parent (pid + ptable), tl_form_field nur pid.
     */
    public static function hasPtable(string $table): bool
    {
        return 'tl_content' === $table;
    }

    /**
     * @return list<string>
     */
    public static function syncFields(string $table): array
    {
        return [...self::SYNC_FIELDS, ...(self::VISIBILITY_FIELDS[$table] ?? [])];
    }

    public static function randomColor(): string
    {
        return self::COLORS[array_rand(self::COLORS)];
    }
}
