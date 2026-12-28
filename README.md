# Urtext

**Deutsche Bibel und Urtext Wort für Wort – ohne Griechisch oder Hebräisch zu können.**

Eine schlanke Web-App für Handy und Desktop. Sie zeigt zu jedem Vers die griechischen bzw. hebräischen Wörter mit Umschrift, Grundbedeutung und Grammatik in einfachem Deutsch.

| Lesen | Griechisch studieren | Hebräisch studieren |
|:---:|:---:|:---:|
| <img src="docs/lesen.png" width="240" alt="Leseansicht"> | <img src="docs/studieren.png" width="240" alt="Johannes 1,1 Wort für Wort"> | <img src="docs/hebraeisch.png" width="240" alt="1. Mose 1,1 Wort für Wort"> |

## Funktionen

- Altes und Neues Testament mit Urtext
- Vier Übersetzungen mit Versvergleich: Luther 1912, Elberfelder 1905, Menge 1939, Textbibel 1906
- Wortseiten, Suche (auch mit Umschrift) und Querverweise
- Markierungen, Notizen und gemerkte Wörter (bleiben im Browser)
- Installierbar, teilweise offline nutzbar

> **Hinweis:** Die deutschen Wortbedeutungen sind KI-übersetzt und **ungeprüft**, und nicht jedes Wort hat schon eine. Die Wörterbuchtexte sind englisch.

## Lokal starten

Benötigt PHP 8 mit `pdo_sqlite` und `mbstring`. Kein Build-Schritt.

```bash
git clone https://github.com/HlusiHenry/Urtext_Website.git
cd Urtext_Website
php -S localhost:8000 -t public public/index.php
```

Dann <http://localhost:8000> öffnen. Tests: `php tests/run.php`

## Aufbau

| Ordner | Inhalt |
|---|---|
| `public/` | Oberfläche und API |
| `src/` | PHP-Logik |
| `data/` | fertige SQLite-Datenbanken |
| `import/`, `quellen/` | Skripte und Rohdaten zum Neubauen |

Auf einem Apache-Server leitet die `.htaccess` alles nach `public/`. Prüfe, dass `data/` nicht direkt abrufbar ist. Für Fehlermeldungen muss `data/` beschreibbar sein; gespeichert werden Meldetext, Zeit und eine Prüfsumme der IP-Adresse.

## Quellen und Lizenzen

| Inhalt | Quelle | Lizenz |
|---|---|---|
| Urtext und Wörterbücher | [STEPBible.org](https://github.com/STEPBible/STEPBible-Data) | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) |
| Querverweise | [OpenBible.info](https://www.openbible.info/labs/cross-references/) | CC BY 4.0 |
| Luther 1912 | [open-bibles](https://github.com/seven1m/open-bibles) | gemeinfrei |
| Elberfelder, Menge, Textbibel | [bible_databases](https://github.com/scrollmapper/bible_databases) | dort als gemeinfrei angegeben |
| Schriften | Literata, Gentium Plus, Noto Serif Hebrew | SIL OFL |

Änderungen an den STEPBible-Daten: Im NT nur Wörter nach Nestle-Aland (NA27/28), im AT ohne LXX-Zusätze und ohne Wörter, die im Codex Leningradensis fehlen; in ein eigenes Format übertragen und um deutsche Grundbedeutungen ergänzt.

**Der Programmcode steht unter der [MIT-Lizenz](LICENSE). Sie gilt nicht für Bibeltexte, Daten und Schriften.**

## Mitmachen

Fehler und Verbesserungen (besonders bei den Wortbedeutungen) gern als [Issue](https://github.com/HlusiHenry/Urtext_Website/issues).
