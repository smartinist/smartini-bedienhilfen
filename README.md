# SMARTini Bedienhilfen

WordPress-Plugin der Agentur. Ein Symbol öffnet für Besucher ein Popup mit Bedienhilfen. Es ersetzt auf Bricks-Projekten das Besucher-Popup, das bisher mit Elementor kam.

Das Plugin macht eine Website nicht barrierefrei. Es bietet Besuchern Anpassungen an, mehr nicht.

- Läuft auf jeder WordPress-Seite (ab WordPress 6.5, PHP 8.2), unabhängig von Bricks.
- Reines PHP, Vanilla JS und CSS. Kein jQuery, kein Build-Schritt, keine Anfragen an fremde Server, kein Cookie.
- Präfix: `smrt-bh` (CSS, Attribute), `smrt_bh` (PHP, Option).

## Funktionen

| Funktion | Stufen | Umsetzung |
|---|---|---|
| Größerer Text | 1,25 / 1,5 / 1,75 / 2× | Je Element gemessen und nur dort gesetzt, wo die Größe neu festgelegt ist. `html` bleibt unberührt, rem-Abstände und Raster wachsen nicht mit. Große Überschriften wachsen höchstens bis 14 % der Fensterbreite. |
| Zeilenhöhe | 1,3 / 1,6 / 2× | Als einheitenloses Verhältnis, zusammen mit der Textgröße. |
| Textausrichtung | links / rechts | Stylesheet |
| Lesbare Schrift | an/aus | Arial; Icon-Schriften bleiben |
| Kontrast | dunkel / hell / hoch | Erzwungene Farben statt Filter |
| Graustufen | an/aus | Ebene mit `backdrop-filter` im Widget. Kein Filter an Seitenelementen, `fixed` und `sticky` bleiben. Ohne `backdrop-filter`: Filter am `html`-Element. |
| Bilder ausblenden | an/aus | `visibility: hidden`, der Platz bleibt |
| Animationen anhalten | an/aus | CSS-Animationen und Übergänge springen ans Ende, weiches Scrollen aus, selbst laufende Videos pausieren |
| Links hervorheben | an/aus | Farbe, Unterstreichung, Umriss; ohne Layoutverschiebung |
| Lesemaske | an/aus | Folgt Maus, Finger und Tastaturfokus |
| Umrissfokus | an/aus | Zweifarbiger Fokusrahmen |
| Seitenstruktur | Ansicht | Liste der Überschriften, Sprung mit Fokus |

Die WordPress-Admin-Bar und das Popup selbst werden von keiner Funktion verändert.

## Einstellungen

Einstellungen → Bedienhilfen: Farbe, Größe und Position des Symbols (sechs Positionen, Abstände), Ausblenden auf Mobil, Akzentfarbe, Bezeichnung, Funktionen einzeln, Einstellungen merken (aus / Sitzung / dauerhaft). Beide Farben werden gegen Weiß geprüft. Ohne gespeicherte Einstellungen gelten die Standardwerte.

Beim Löschen des Plugins entfernt `uninstall.php` die Option `smrt_bh_settings`. Mehr speichert das Plugin nicht.

## Updates

Updates kommen über den WordPress-eigenen Updater aus den öffentlichen GitHub-Releases dieses Repositorys (wie bei smrt-shield). Automatische Updates sind nicht erzwungen; jede Website kann sie in der Plugin-Liste einschalten.

Neue Version veröffentlichen:

1. Versionsnummer an zwei Stellen in `smartini-bedienhilfen.php` erhöhen (Kopf und `SMRT_BH_VERSION`), committen, pushen.
2. `bin/build-zip.sh` ausführen. Es prüft, dass beide Nummern gleich sind, und erzeugt `dist/smartini-bedienhilfen.zip`.
3. Auf GitHub ein Release mit dem Tag `v<Version>` anlegen und genau dieses ZIP anhängen. Der Text des Release erscheint als Änderungsprotokoll im Backend.

Ohne angehängtes `smartini-bedienhilfen.zip` zählt ein Release nicht. Websites sehen eine neue Version nach spätestens sechs Stunden.

## Aufbau

```
smartini-bedienhilfen.php   Konstanten, Standardwerte, Funktionsliste
includes/frontend.php       wo das Widget lädt, Konfiguration für das Script
includes/settings.php       Einstellungsseite (Settings API)
includes/updater.php        Updates aus den GitHub-Releases
bin/build-zip.sh            baut das Release-ZIP (nicht im ZIP enthalten)
assets/widget.js            Symbol, Popup, Wirkung auf die Seite
assets/widget.css           Styles im Shadow DOM
assets/page.css             Regeln für die Seite, inline ausgegeben
assets/admin.js             Kontrastprüfung im Backend
languages/                  Übersetzungsvorlage (.pot)
uninstall.php
```

- **Kapselung:** Symbol und Popup liegen in einem Shadow Root. Das Popup ist ein natives modales `<dialog>` im Top-Layer.
- **Seitenregeln:** Jede Regel in `page.css` hängt an einem Attribut `data-smrt-bh-*` am `html`-Element. Ohne aktive Funktion greift keine.
- **Nicht geladen** wird das Widget im Bricks-Builder samt Vorschau-Rahmen, im Customizer, in Feeds, Embeds und REST-Antworten. Filter: `smrt_bh_should_load`.
- **Signal an die Seite:** Bei jeder Änderung feuert `smrt-bh:change` am `document`, `event.detail` enthält die Stufen (z. B. `motion: 1`). Eigene Script-Animationen können darauf reagieren.

## Bekannte Grenzen

- Animationen, die ein Script steuert (GSAP und Ähnliches), hält das Plugin nicht an. Dafür ist das Signal `smrt-bh:change` da.
- Kontrast: SVG-Icons mit fest eingetragener Farbe und Hintergrundbilder bleiben, wie sie sind.
- Inhalte in iframes und in fremden Shadow Roots erreicht keine Funktion.
