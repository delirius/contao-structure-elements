# HTML Struktur Element für Contao

HTML Struktur Element erstellt jeweils ein Start- und ein Stop-Element anwendbar als **Inhaltselement** oder als **Formularelement**. Im Start-Element können HTML-Tag, ID, Klasse und eigene Attribute definiert werden.

Beim Speichern des Start-Elements wird automatisch das **Stop-Element erstellt**. Start und Stop bleiben **synchronisiert**:

- Kopieren und Verschieben funktionieren wie gewohnt, auch beim Kopieren ganzer Seiten, Artikel oder Formulare.
- Löschen entfernt immer beide Elemente, *Wiederherstellen* holt beide zurück.
- Die Sichtbarkeit (Auge, anzeigen ab/bis, geschützt) gilt immer für beide. Das Auge kann bei Start oder Stop geklickt werden.

Die Erweiterung eignet sich zum abbilden von Strukturen einer Webseite wie Grid, Button, Card, Dropdown oder ähnliches. 


| Feld | Beschreibung |
| :--- | :--- |
| Titel | Wird für die Darstellung im Backend verwendet |
| Farbe | Wird für die Darstellung im Backend verwendet |
| HTML-Tag | HTML-Element wie `div`, `span`, `button`, `a`. Erlaubt sind HTML-Tags gemäss den Contao-Einstellungen, siehe [Sicherheit](#sicherheit). |
| ID | Standardfeld `id` (nur bei Inhaltselementen) |
| Klasse | Standardfeld `class` |
| HTML-Attribute | Ergänzende Attribute wie `data-*`, `aria-*`, `title`, `href`, `style`. Pro Zeile ein oder mehrere Attribute. |

Texte innerhalb der Struktur (z. B. eine Button-Beschriftung) werden als eigenes **HTML-Element** zwischen Start und Stop erfasst.

**Contao Inserttags** werden bei der Frontend-Ausgabe umgewandelt, wie `© {{date::Y}}`.<br>
**E-Mails** in Attributen werden automatisch kodiert.

## Contao
Contao: ^5.3 oder ^6.0<br>
PHP: ^8.1<br>

Für Contao 4.13 bitte Version 1.x verwenden.

## Upgrade von 1.x
Das Feld **Inhalt** gibt es nicht mehr. `contao:migrate` (oder das Install-Tool) verschiebt vorhandenen Inhalt automatisch in ein **HTML-Element** direkt nach dem Start-Element. Eine zweite Migration prüft bestehende Elemente einmalig: nicht erlaubte Tags werden zu `div`, nicht erlaubte Attribute entfernt, Stop-Elemente übernehmen die Werte ihres Starts.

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


