# Hinweise für die Weiterentwicklung

Contao-Bundle `delirius/contao-structure-elements`: ein Struktur-Element besteht aus einem **Start**- und einem **Stop**-Element (öffnender und schliessender HTML-Tag), als Inhaltselement (`tl_content`) und als Formularfeld (`tl_form_field`).

Vor Änderungen an Kopieren, Löschen, Sichtbarkeit oder Buttons zuerst den Skill lesen:
[.agents/skills/contao-paired-structure-elements/SKILL.md](.agents/skills/contao-paired-structure-elements/SKILL.md). Er enthält das geprüfte Contao-Wissen (Callbacks, Abläufe in `DC_Table`, Stolpersteine, Testvorgehen).

## Unterstützte Versionen

- `contao/core-bundle ^5.3 || ^6.0`, PHP `^8.1`.
- Contao 4.13 nur in 1.x. Keine Versionsweichen für 4.13 in 2.x einbauen.
- Entwicklung von 2.x auf Branch `main` (`branch-alias` `dev-main` → `2.x-dev`), Korrekturen an 1.x auf Branch `1.x`. Stabile Releases als Tag `2.x.y`.

## Datenmodell

- `strc_pairing`: beim Start die eigene ID, beim Stop die ID des Starts. `doNotCopy`.
- Der Start ist die Quelle. Das Stop-Element übernimmt Tag, Titel, Farbe und Sichtbarkeit (`StructureElement::syncFields()`).
- Das Stop wird nie direkt bearbeitet (Bearbeiten, Kopieren und Verschieben sind ausgeblendet). Das Auge gibt es bei beiden, es schaltet immer beide um.

## Aufbau

| Datei | Aufgabe |
| :--- | :--- |
| `src/StructureElement.php` | Typen pro Tabelle, Sync-Felder, Zufallsfarbe |
| `src/Pairing/PairingManager.php` | Stop erstellen, synchronisieren, löschen (inkl. Undo), Kopien am Request-Ende neu verknüpfen |
| `src/EventListener/DataContainer/StructureElementListener.php` | DCA-Callbacks: Speichern (inkl. Prüfung von Tag/Attributen), Kopieren, Verschieben, Löschen |
| `src/EventListener/DataContainer/StructureOperationsListener.php` | Buttons: Contaos Callbacks einpacken, Stop-Buttons ausblenden, Auge als Link mit Neuladen |
| `src/EventListener/DataContainer/StructureLabelListener.php` | Ab Contao 5.7: Vorschau einzeilig in der Titelzeile (packt Contaos Label-Callback ein) |
| `src/EventListener/FinalizeCopiesListener.php` | `kernel.response`: Kopien des Requests verknüpfen |
| `src/Rendering/StructureMarkup.php` | Tag/Attribute prüfen (Speichern) und ausgeben (Frontend), Daten für die Backend-Vorschau |
| `src/Controller/ContentElement/*` | Inhaltselemente; Frontend gibt nur aus |
| `src/Widget/Frontend/*` | Formularfelder; `BackendPreview` für die Vorschau im Formular-Backend |
| `src/Migration/*` | Upgrade von 1.x: Feld „Inhalt“ → HTML-Element; Tag/Attribute bereinigen und Stops abgleichen |
| `contao/templates/` | Twig-Templates (`.twig-root` nötig für Unterordner) |

## Entscheidungen

- **Frontend so einfach wie möglich:** Tag und Attribute werden beim Speichern gegen die Contao-Einstellungen geprüft (Fehlermeldung am Feld). Das Frontend gibt nur aus (escaped über `HtmlAttributes`).
- **Sichtbarkeit liegt beim Benutzer:** Sie wird zwischen Start und Stop synchronisiert, nicht beim Rendern geprüft.
- **Feld „Inhalt“ gibt es nicht mehr:** Text zwischen Start und Stop ist ein eigenes HTML-Element (kein Text-Element, weil dieses einen Wrapper erzeugt).
- **Contaos eigene Button-Callbacks werden nie ersetzt**, sondern eingepackt (sonst fehlt die Rechteprüfung).

## README

Die README richtet sich an Redakteure und Benutzer: kurz, ohne interne Abläufe, ohne Template-Liste und ohne Hinweise zu Datenbankspalten. Wichtiges Verhalten kommt kurz an den Anfang. Aussagen vorher am Code prüfen.

## Prüfen vor dem Commit

- PHP-Syntax prüfen (`php -l`) und den Twig-Lint ausführen: `contao-console lint:twig vendor/delirius/contao-structure-elements/contao/templates`.
- Container neu bauen (`cache:clear`) und `contao:migrate --dry-run`.
- Logik in einer Test-Installation mit Skripten prüfen (Kernel booten, Transaktion mit Rollback, siehe Skill). Danach im Backend durchklicken: anlegen, falscher Tag, kopieren (einzeln, mehrere, Artikel), verschieben, löschen und wiederherstellen, Auge bei Start und Stop.
