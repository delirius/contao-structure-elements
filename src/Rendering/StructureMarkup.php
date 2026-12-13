<?php

declare(strict_types=1);

/*
 * This file is part of Structure elements.
 *
 * (c) Daniel Herren 2023 <contao@delirius.ch>
 * @license GPL-3.0-or-later
 * @link https://github.com/delirius/contao-structure-elements
 */

namespace Delirius\ContaoStructureElements\Rendering;

use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\String\HtmlAttributes;
use Contao\StringUtil;
use Delirius\ContaoStructureElements\Pairing\PairingManager;

/**
 * HTML-Tag und HTML-Attribute.
 *
 * Geprüft wird beim Speichern (gegen die Contao-Einstellungen "Erlaubte HTML-Tags"
 * und "Erlaubte HTML-Attribute"). Das Frontend gibt die gespeicherten Werte nur
 * noch aus; die Werte werden dabei durch HtmlAttributes escaped.
 */
class StructureMarkup
{
    private const TAG_PATTERN = '/^[a-z][a-z0-9-]*$/';

    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly PairingManager $pairing,
    ) {
    }

    /**
     * Frontend: gespeicherter Tag. Die Regex ist nur eine Absicherung für Daten,
     * die nicht über das Backend gespeichert wurden.
     */
    public static function tag(string|null $tag): string
    {
        $tag = (string) $tag;

        return preg_match(self::TAG_PATTERN, $tag) ? $tag : 'div';
    }

    /**
     * Frontend: gespeicherte Attribute als HtmlAttributes.
     */
    public static function attributes(string|null $serialized): HtmlAttributes
    {
        $lines = array_filter(StringUtil::deserialize($serialized, true), static fn ($line): bool => \is_string($line) && '' !== trim($line));

        try {
            $attributes = new HtmlAttributes(StringUtil::decodeEntities(implode(' ', $lines)));
        } catch (\InvalidArgumentException) {
            return new HtmlAttributes();
        }

        foreach ($attributes as $name => $value) {
            if (str_contains($value, '@')) {
                $attributes->set($name, StringUtil::encodeEmail($value));
            }
        }

        return $attributes;
    }

    /**
     * Speichern: normalisierter Tag oder null, wenn er nicht erlaubt ist.
     */
    public function validTag(string $tag): string|null
    {
        $tag = strtolower(trim(StringUtil::decodeEntities($tag)));

        if (!preg_match(self::TAG_PATTERN, $tag) || false === stripos($this->allowedTags(), '<'.$tag.'>')) {
            return null;
        }

        return $tag;
    }

    /**
     * Speichern: Namen der nicht erlaubten (oder ungültigen) Attribute.
     *
     * @param list<string> $lines
     *
     * @return list<string>
     */
    public function invalidAttributes(array $lines, string $tag): array
    {
        $allowed = $this->allowedAttributes();
        $invalid = [];

        foreach ($lines as $line) {
            if (!\is_string($line) || '' === trim($line)) {
                continue;
            }

            try {
                $parsed = new HtmlAttributes(StringUtil::decodeEntities(trim($line)));
            } catch (\InvalidArgumentException) {
                $invalid[] = trim($line);
                continue;
            }

            foreach ($parsed as $name => $value) {
                if (!$this->isAllowedAttribute($name, $tag, $allowed)) {
                    $invalid[] = $name;
                }
            }
        }

        return array_values(array_unique($invalid));
    }

    /**
     * Migration: entfernt nicht erlaubte Attribute aus den Zeilen.
     *
     * @param list<string> $lines
     *
     * @return list<string>
     */
    public function cleanAttributes(array $lines, string $tag): array
    {
        $allowed = $this->allowedAttributes();
        $clean = [];

        foreach ($lines as $line) {
            if (!\is_string($line) || '' === trim($line)) {
                continue;
            }

            try {
                $parsed = new HtmlAttributes(StringUtil::decodeEntities(trim($line)));
            } catch (\InvalidArgumentException) {
                continue;
            }

            $kept = new HtmlAttributes();
            $removed = false;

            foreach ($parsed as $name => $value) {
                if ($this->isAllowedAttribute($name, $tag, $allowed)) {
                    $kept->set($name, $value);
                } else {
                    $removed = true;
                }
            }

            if (!$removed) {
                $clean[] = $line;
                continue;
            }

            // Gespeicherte Zeilen werden vor dem Parsen dekodiert: "&" kodieren, damit
            // Entities in den Werten (z. B. &quot; bei JSON) dabei erhalten bleiben
            if ('' !== ($string = trim((string) $kept))) {
                $clean[] = str_replace('&', '&amp;', $string);
            }
        }

        return $clean;
    }

    /**
     * Daten für das Template der Backend-Vorschau.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public function preview(string $table, array $row, bool $isStop): array
    {
        $attributes = [];

        if (!$isStop) {
            // Inhaltselemente: cssID = [ID, Klasse]; Formularfelder: class
            [$id, $class] = StringUtil::deserialize($row['cssID'] ?? null, true) + ['', $row['class'] ?? ''];

            foreach (['id' => $id, 'class' => $class] as $name => $value) {
                if ('' !== ($value = trim((string) $value))) {
                    $attributes[] = \sprintf('%s="%s"', $name, StringUtil::decodeEntities($value));
                }
            }

            foreach (StringUtil::deserialize($row['strc_element_attribute'] ?? null, true) as $line) {
                if (\is_string($line) && '' !== trim($line)) {
                    $attributes[] = StringUtil::decodeEntities(trim($line));
                }
            }
        }

        return [
            'id' => (int) $row['id'],
            'partner_id' => $this->pairing->findPartnerId($table, (int) $row['id'], $row['type'] ?? null, (int) ($row['strc_pairing'] ?? 0)),
            'title' => (string) ($row['strc_title'] ?? ''),
            'color' => (string) ($row['strc_color'] ?? ''),
            'tag_name' => (string) ($row['strc_element'] ?? ''),
            'attributes' => $attributes,
            'is_stop' => $isStop,
        ];
    }

    /**
     * @param array<string, list<string>> $allowed
     */
    private function isAllowedAttribute(string $name, string $tag, array $allowed): bool
    {
        if (\in_array('*', $allowed['*'] ?? [], true) || \in_array('*', $allowed[$tag] ?? [], true)) {
            return true;
        }

        $candidates = [$name];

        // Wildcards wie data-* oder aria-*
        if (false !== ($dash = strpos($name, '-'))) {
            $candidates[] = substr($name, 0, $dash + 1).'*';
        }

        foreach ($candidates as $candidate) {
            if (\in_array($candidate, $allowed['*'] ?? [], true) || \in_array($candidate, $allowed[$tag] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    private function allowedTags(): string
    {
        $this->framework->initialize();

        return (string) $this->framework->getAdapter(Config::class)->get('allowedTags');
    }

    /**
     * @return array<string, list<string>>
     */
    private function allowedAttributes(): array
    {
        $this->framework->initialize();

        $allowed = [];

        foreach (StringUtil::deserialize($this->framework->getAdapter(Config::class)->get('allowedAttributes'), true) as $row) {
            if (!empty($row['key']) && !empty($row['value'])) {
                $allowed[strtolower(trim($row['key']))] = array_map('strtolower', StringUtil::trimsplit(',', $row['value']));
            }
        }

        return $allowed;
    }
}
