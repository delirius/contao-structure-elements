# HTML Struktur Element für Contao

HTML Struktur Element erstellt jeweils ein Start- und ein Stop-Element anwendbar als **Inhaltselement** oder als **Formularelement**. Im Start-Element können HTML-Tag, ID, Klasse und eigene Attribute definiert werden.

Beim erstellen und speichern vom Start-Element wird automatisch das **Stop-Element generiert** und verknüpft. Die Elemente können wie gewohnt im Contao Backend verschoben, kopiert und als Inhaltselement platziert werden. Wird eine Element (Artikel, Seite, Formular) kopiert, werden die Elemente neu verknüpft. Wird ein Element gelöscht wird das dazugehörige Element ebenfalls gelöscht.

Die Erweiterung eignet sich zum abbilden von Strukturen einer Webseite wie Grid, Button, Card, Dropdown oder ähnliches. 


| Feld | Beschreibung |
| :--- | :--- |
| Titel | Wird für die Darstellung im Backend verwendet |
| Farbe | Wird für die Darstellung im Backend verwendet |
| HTML-Tag | HTML-Element wie `div`, `span`, `button`, `a`. Erlaubt sind HTML-Tags gemäss den Contao-Einstellungen, siehe [Sicherheit](#sicherheit). |
| ID | Standardfeld `id` (nur bei Inhaltselementen) |
| Klasse | Standardfeld `class` |
| HTML-Attribute | Ergänzende Attribute wie `data-*`, `aria-*`, `title`, `href`, `style` (ein Attribut pro Zeile). Der Hilfe-Assistent am Feld zeigt Beispiele. |

Texte innerhalb der Struktur (z. B. eine Button-Beschriftung) werden als eigenes **HTML-Element** zwischen Start und Stop erfasst.

## Contao
Contao: ^5.3 oder ^6.0<br>
PHP: ^8.1<br>

Für Contao 4.13 bitte Version 1.x verwenden.

## Upgrade von 1.x
Das Feld **Inhalt** gibt es nicht mehr. `contao:migrate` (oder das Install-Tool) verschiebt vorhandenen Inhalt automatisch in ein **HTML-Element** direkt nach dem Start-Element. Eine zweite Migration prüft bestehende Elemente einmalig: nicht erlaubte Tags werden zu `div`, nicht erlaubte Attribute entfernt, Stop-Elemente übernehmen die Werte ihres Starts. Danach können die Spalten `strc_content` und `strc_pairing_update` gelöscht werden.

## Kopieren, Verschieben, Löschen
- **Kopieren** (einzeln, mehrere, ganze Seite, Artikel oder Formular): Die Kopien werden über den `oncopy_callback` am Ende des Requests neu verknüpft. Wird nur ein Start-Element kopiert, wird direkt danach ein neues Stop-Element erstellt.
- **Verschieben** eines Start-Elements in einen anderen Artikel: Das Stop-Element folgt direkt nach dem Start.
- **Löschen**: Das Partner-Element wird mitgelöscht und landet im selben Eintrag unter *Wiederherstellen*.
- **Sichtbarkeit**: Das Stop-Element übernimmt beim Speichern und beim Klick auf das Auge die Einstellungen des Start-Elements (versteckt, anzeigen ab/bis, geschützt/Gruppen). Das Auge ist bei Start und Stop verfügbar und schaltet immer beide um; danach lädt die Liste neu. Beim Stop-Element sind Bearbeiten, Kopieren und Verschieben ausgeblendet.

## Templates
Die Ausgabe kann über eigene Templates angepasst werden:

| Template | Inhalt |
| :--- | :--- |
| `content_element/structure_start.html.twig` | Öffnender Tag (Variablen `tag_name`, `custom_attributes`, `element_html_id`, `element_css_classes`) |
| `content_element/structure_stop.html.twig` | Schliessender Tag (`tag_name`) |
| `form_structureStart.html.twig` / `form_structureStop.html.twig` | Formularfelder (`structureTag`, `structureAttributes`) |
| `backend/structure_element_preview.html.twig` | Darstellung im Backend (der Pfeil springt zum zugehörigen Start- bzw. Stop-Element) |

Eine Variante wie `templates/content_element/structure_start/card.html.twig` kann im Element unter *Template* ausgewählt werden.

**Contao Inserttags** werden bei der Frontend-Ausgabe umgewandelt, wie `© {{date::Y}}`.<br>
**E-Mails** in Attributen werden automatisch kodiert.<br>


## Sicherheit
HTML-Tag und HTML-Attribute werden beim **Speichern geprüft**, gemäss den Contao-Einstellungen für erlaubte HTML-Tags und erlaubte HTML-Attribute. Nicht erlaubte Tags oder Attribute (z. B. `onclick`) werden mit einer Fehlermeldung am Feld abgelehnt. Das Frontend gibt die gespeicherten Werte nur noch aus (Werte werden escaped). Werden die Einstellungen später eingeschränkt, gilt das für bestehende Elemente erst beim nächsten Speichern. Wenn nötig, müssen spezielle HTML-Tags und HTML-Attribute in den Einstellungen -> Sicherheitseinstellungen hinzugefügt werden.

Beispiel Konfiguration

Erlaubte HTML-Tags: 
```
<iframe>
```
Erlaubte HTML-Attribute:
```
iframe | src,style,allowfullscreen
button | type,disabled
a | type,role
```



## Screenshots

### Eingabemaske
![Alt text](docs/structure_start.png?raw=true "Structure element start")

### Darstellung Contao Backend
![Alt text](docs/structure_start_buttonbackend.png?raw=true "Structure element backend")

### Beispiel Grid
![Alt text](docs/structure_start_grid.png?raw=true "Structure element grid")

### Beispiel Formular
![Alt text](docs/structure_start_formularbackend.png?raw=true "Structure element formular")

### Beispiel Inserttag
![Alt text](docs/inserttags.png?raw=true "Structure element inserttag")

### Beispiel Offcanvas
![Alt text](docs/offcanvas.png?raw=true "Structure element offcanvas")


