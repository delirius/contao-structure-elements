<?php

declare(strict_types=1);

/*
 * This file is part of Structure elements.
 *
 * (c) Daniel Herren 2023 <contao@delirius.ch>
 * @license GPL-3.0-or-later
 * @link https://github.com/delirius/contao-structure-elements
 */

namespace Delirius\ContaoStructureElements\EventListener;

use Delirius\ContaoStructureElements\Pairing\PairingManager;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Verknüpft kopierte Struktur-Elemente, nachdem alle Datensätze des Requests kopiert
 * wurden (auch bei "Mehrere kopieren" und beim Kopieren von Seiten/Artikeln).
 * Läuft vor dem Senden der Antwort, damit die nächste Seite bereits korrekte Daten sieht.
 */
#[AsEventListener]
class FinalizeCopiesListener
{
    public function __construct(private readonly PairingManager $pairing)
    {
    }

    public function __invoke(ResponseEvent $event): void
    {
        if ($this->pairing->hasPendingCopies()) {
            $this->pairing->finalizeCopies();
        }
    }
}
