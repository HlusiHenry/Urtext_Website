# Urtext-Bibel-App: Bauplan für die KI

Stand: 27. Dezember 2026 · Arbeitstitel „Urtext“

## 0. So benutzt du diesen Plan

Gib der KI das ganze Dokument und dazu diesen Auftrag:

> Lies den ganzen Plan. Setze nur Phase 0 um. Zeig mir danach, wie ich die Abnahmekriterien prüfe, und warte auf mein OK. Erfinde keine Dateiformate, Daten oder Bibeltexte. Wenn etwas unklar ist oder nicht zum Plan passt, frag nach.

Danach Phase für Phase. Nach jeder bestandenen Phase ein Git-Commit. Fehlerfrei wird keine KI beim ersten Versuch, aber durch die Prüfungen fallen Fehler früh auf.

## 1. Ziel

Eine deutsche Web-App, mit der man Bibeltext und Urtext vergleicht und sich jedes Wort selbst erschließt, ohne Griechisch oder Hebräisch zu können.

**Grundsätze**

- Erst der Text, dann die Details. Nichts überlädt den ersten Blick.
- Jedes Fachwort (Aorist, Genitiv …) wird in einfachem Deutsch erklärt.
- Keine theologische Deutung durch die App. Sie zeigt Daten und Quellen.
- KI-übersetzte Inhalte sind immer sichtbar gekennzeichnet.
- Mobil zuerst.

**Nicht in Version 1:** Konten, Kommentare, Community, KI-Chat, aufgenommene Audiodateien, moderne lizenzpflichtige Übersetzungen.

## 2. Technik

| Bereich | Entscheidung |
| --- | --- |
| Server | PHP 8 ohne Framework, Lima-City Shared Hosting |
| Datenbank | SQLite, nur lesend, lokal erzeugt und hochgeladen |
| Frontend | HTML, CSS, JavaScript (ES-Module), kein Build-Schritt |
| Import | PHP-Skripte für die Kommandozeile, laufen nur lokal |
| Persönliches | Lesezeichen und Einstellungen in localStorage |

Vor Phase 1 auf Lima-City prüfen: PHP-Version, `pdo_sqlite`, SQLite-Volltextsuche (FTS5), erlaubte Dateigröße. Fehlt SQLite, stattdessen MySQL mit demselben Schema.

**Ordner**

```
/public      index.php, api.php, /assets (css, js, fonts)
/src         Db.php, Repository.php, Morphology.php, Reference.php
/data        bible.sqlite  (nicht per URL erreichbar)
/import      01_download.php … 06_validate.php
/tests       run.php
```

## 3. Datenquellen

| Inhalt | Quelle | Lizenz |
| --- | --- | --- |
| Griechisches NT mit Grammatik | STEPBible-Data, TAGNT | CC BY 4.0 |
| Hebräisches AT mit Grammatik | STEPBible-Data, TAHOT | CC BY 4.0 |
| Kurzlexika | STEPBible-Data, TBESG und TBESH | CC BY 4.0 |
| Grammatik-Codes | STEPBible-Data, TEGMC und TEHMC | CC BY 4.0 |
| Versnummern-Zuordnung | STEPBible-Data, TVTMS | CC BY 4.0 |
| Lutherbibel 1912 | eBible.org, `deu1912` | gemeinfrei |
| Elberfelder 1905 | eBible.org, `deuelo` | gemeinfrei |

Repository: https://github.com/STEPBible/STEPBible-Data

**Regeln**

- STEP Bible mit Link nennen und eigene Änderungen an den Daten dokumentieren (Seite „Quellen“).
- Die Datei TTESV nicht verwenden (nur nicht-kommerziell).
- Den verwendeten Commit des Repositorys festschreiben.
- **Vor jedem Parser den Kopf der echten Datei lesen.** Spalten und Sonderzeichen nie aus dem Gedächtnis annehmen.

## 4. Datenbank

```sql
books(id, code, name_de, testament, sort, chapters)
verses(id, book_id, chapter, verse)          -- Zählung des Urtexts
translations(id, code, name, license)
verse_texts(translation_id, book_id, chapter, verse, text)
verse_map(translation_id, verse_id, t_chapter, t_verse)
words(id, verse_id, position, surface, translit, lemma,
      strong, morph_code, gloss_en, editions)
lexicon(strong, lemma, translit, gloss_en, def_en,
        gloss_de, def_de, de_status)         -- ki | geprueft
morph(code, language, label_de, explain_de)
```

Indizes auf `words(verse_id, position)`, `words(strong)` und `verses(book_id, chapter, verse)`.

## 5. Import

1. Dateien herunterladen und Prüfsummen speichern.
2. Bücher und Verse anlegen.
3. Wörter importieren. Im NT gibt TAGNT mehrere Textausgaben an: Version 1 zeigt standardmäßig den Text nach Nestle-Aland, Abweichungen werden markiert gespeichert. Im AT die Markierungen für gelesene und geschriebene Form (Qere/Ketiv) erhalten.
4. Lexikon und Grammatik-Codes importieren.
5. Deutsche Übersetzungen importieren und Versnummern zuordnen. Psalmen, Joel und Maleachi zählen teils anders.
6. Validieren. Bei jedem Fehler abbrechen, nichts stillschweigend überspringen.

## 6. Deutsche Erklärungen

**Grammatik:** nicht von der KI raten lassen. `Morphology.php` zerlegt den Code und setzt feste deutsche Bausteine zusammen.

Beispiel: „Verb · Aorist · Aktiv · Indikativ · 3. Person Einzahl“ mit der Erklärung: „Aorist: beschreibt die Handlung als Ganzes, hier in der Vergangenheit.“

**Wortbedeutungen:** einmal vorab pro Lexikoneintrag übersetzen, nie live.

- In Paketen zu 50 Einträgen, Ausgabe als JSON mit `strong`, `gloss_de`, `def_de`.
- Vorgabe an die KI: nur übersetzen, nichts ergänzen, Bedeutungen nicht zusammenlegen.
- Jedes Ergebnis startet mit `de_status = ki`. Fehlende Einträge zeigen das englische Original.
- Zuerst nur die Wörter des Johannesevangeliums, 100 davon von Hand prüfen.

Wichtig: Die Grundbedeutung eines Wortes passt nicht in jedem Vers. Die App nennt sie deshalb „Grundbedeutung“, nicht „Übersetzung dieser Stelle“.

## 7. Oberfläche

### 7.1 Seiten

| Adresse | Inhalt |
| --- | --- |
| `/` | Weiterlesen, Buchauswahl, Vorschläge zum Einstieg |
| `/joh/3` | Leseansicht eines Kapitels |
| `/joh/3/16` | Vers-Studium |
| `/wort/G0025` | Alles zu einem Wort |
| `/suche` | Suche |
| `/quellen` | Quellen, Lizenzen, KI-Hinweis |

Dazu kommt `/gemerkt` für Wörter, Markierungen und Notizen. Der Tab „Studieren“ öffnet den zuletzt studierten Vers, beim ersten Mal den ersten Vers des aktuellen Kapitels.

### 7.2 Leseansicht

- Kopfzeile: Stelle (öffnet Buch- und Kapitelwahl), Übersetzung, Suche, Darstellung.
- Ruhiger Fließtext in Deutsch mit Versnummern.
- Tipp auf einen Vers öffnet das Vers-Studium.
- Wischen oder Pfeiltasten wechseln das Kapitel.

### 7.3 Vers-Studium (das Herzstück)

- Oben der deutsche Vers, umschaltbar zwischen Luther und Elberfelder oder beide untereinander.
- Darunter der Urtext als Wortkacheln: Urwort groß, Umschrift, deutsche Grundbedeutung, Wortart.
- Griechisch läuft von links nach rechts, Hebräisch von rechts nach links (`dir="rtl" lang="he"`), Umschrift und Deutsch bleiben linksläufig.
- Schalter blenden Umschrift, Bedeutung und Grammatik ein oder aus.
- **Entdeckermodus:** Bedeutungen sind verdeckt, man tippt sie einzeln auf.

In Version 1 werden **keine** deutschen Wörter automatisch mit Urtextwörtern verbunden. Ohne geprüfte Zuordnungsdaten wäre das geraten.

### 7.4 Wort-Panel

Mobil als Blatt von unten, ab 900 px als Spalte rechts. Reihenfolge:

1. Urwort, Umschrift, Grundbedeutung
2. „Diese Form“: Grammatik in einfachem Deutsch
3. Grundform und ausführliche Definition
4. Vorkommen: Anzahl, Verteilung nach Büchern, erste 20 Stellen
5. Strong-Nummer und Quelle, klein

Schließen mit Wischen, Escape oder X. Pfeile springen zum nächsten Wort.

### 7.5 Suche

Ein Feld für alles: „Joh 3,16“ springt direkt, deutsche Wörter suchen im Bibeltext, griechische, hebräische und Umschrift suchen Grundformen (ohne Akzente und Vokalzeichen vergleichen), „G26“ öffnet das Wort.

### 7.6 Weitere Funktionen

Alle im gleichen ruhigen Stil: Sie erscheinen erst, wenn man sie braucht, als Glas-Menü oder Blatt von unten.

- **Versvergleich:** Knopf „Vergleichen“ im Vers-Studium. Luther und Elberfelder untereinander, abweichende Wörter dezent unterlegt, abschaltbar.
- **Markieren und Notizen:** Vers lange drücken, vier gedeckte Farben oder Notiz. Lokal gespeichert, Export und Import als JSON.
- **Wortsammlung:** Lesezeichen im Wort-Panel. Die Seite „Gemerkt“ zeigt Wörter, Markierungen und Notizen mit ihren Stellen.
- **Aussprache:** Lautsprecher am Urwort über die Sprachausgabe des Browsers, mit Hinweis „ungefähre Aussprache“. Ohne passende Stimme wird der Knopf ausgeblendet.
- **Querverweise:** einklappbar unter dem Vers. Quelle etwa OpenBible.info, Lizenz vor dem Import prüfen.
- **Teilen:** Link zum Vers oder Wort, außerdem ein Bild (Canvas) mit Urwort, Umschrift, Grundbedeutung und Quelle.
- **Offline:** installierbare Web-App mit Service Worker, Bücher einzeln herunterladbar.
- **Fehler melden:** an jeder deutschen Erklärung. Gesendet werden nur Eintrag und Freitext, gespeichert in einer eigenen `reports.sqlite` außerhalb von `public`, mit Längen- und Ratenbegrenzung.

## 8. Design

Stil: schlicht und klar, angelehnt an Apples Liquid Glass. Glas gibt es nur für Bedienelemente, der Bibeltext liegt immer auf einer ruhigen, deckenden Fläche. Vorlage ist der [UI-Entwurf](https://claude.ai/artifact/DZoHiZXx5oDB7m3qMuBsLm) (bisher nur hell).

Als Regelwerk dient [liquid-glass-skill](https://github.com/xenitV1/liquid-glass-skill) (nicht von Apple, Code vor der Installation ansehen). Die Lichtbrechung am Glasrand wird nicht verwendet.

| Farbe | Hell | Dunkel | OLED |
| --- | --- | --- | --- |
| Hintergrund | #F2F2F7 | #121214 | #000000 |
| Fläche (Kacheln) | #FFFFFF | #1C1C1E | #000000 mit Rand #2C2C2E |
| Text | #1D1D1F | #F5F5F7 | #E5E5EA |
| Nebentext | #5F6066 | #A1A1A8 | #98989F |
| Akzent | #0A63C9 | #6CB2FF | #6CB2FF |
| Text auf Akzent | #FFFFFF | #000000 | #000000 |
| Glas | Weiß, 55 % | #2C2C2E, 60 % | #161618, 70 % |
| Glasrand | Weiß, 80 % | Weiß, 14 % | Weiß, 18 % |

### 8.1 Glas

- Glas nur für: Kopfzeile (runde Einzelknöpfe), schwebende Tableiste (Lesen, Studieren, Gemerkt, Suchen), Wort-Panel und Menüs.
- Nie für Verstext, Wortkacheln oder Erklärungen. Kein Glas auf Glas.
- Rezept: `backdrop-filter: blur(20px) saturate(180%)`, zusätzlich mit `-webkit-` Präfix, 1 px heller Rand, weicher Schatten.
- Das Wort-Panel ist deckender (mindestens 78 %), damit Text darin lesbar bleibt.
- Eingefärbt ist pro Leiste höchstens ein Element.
- Bei reduzierter Transparenz, erhöhtem Kontrast oder fehlendem `backdrop-filter` werden die Flächen deckend.

### 8.2 Darstellungsmodi

- Auswahl im Aa-Menü: System (Standard), Hell, Dunkel, OLED.
- System folgt `prefers-color-scheme` und wählt Hell oder Dunkel. OLED wird nur von Hand gewählt.
- Umsetzung mit CSS-Variablen und `data-theme` am `html`-Element, Wahl in localStorage.
- Das Theme wird vor dem ersten Zeichnen gesetzt, damit nichts hell aufblitzt.
- `theme-color` passt sich mit an, damit die Browserleiste dieselbe Farbe hat.
- Im OLED-Modus gibt es keine Schatten, Trennung nur durch Ränder.

### 8.3 Schrift, Maße, Bedienung

- Bedienelemente in der Systemschrift. Selbst gehostet: Literata für Deutsch, Gentium Plus für Griechisch, Noto Serif Hebrew für Hebräisch. Lizenzdateien beilegen.
- Lesetext 19 bis 22 px, Zeilenhöhe 1.55 bis 1.65, maximal 68 Zeichen breit. Urtext in Kacheln 26 px, Hebräisch 30 px.
- Abstände in 4-px-Schritten, Kacheln mit 18 px Ecken, Knöpfe als Kapseln, Tippflächen mindestens 44 px.
- Animationen 150 bis 200 ms, abschaltbar über `prefers-reduced-motion`.
- Alles per Tastatur bedienbar, sichtbarer Fokus, Kontrast mindestens WCAG AA in allen drei Farbschemata.

## 9. Schnittstelle

```
GET api.php?r=books
GET api.php?r=chapter&book=joh&ch=3&tr=lut1912
GET api.php?r=verse&book=joh&ch=3&v=16
GET api.php?r=word&strong=G0025
GET api.php?r=search&q=liebe&page=1
```

Einziger schreibender Aufruf: `POST api.php?r=report` mit `type`, `id` und `text` (höchstens 1000 Zeichen), höchstens 5 Meldungen pro Stunde und Besucher.

Antworten als JSON. Fehler als `{"error": "…"}` mit 400 oder 404. Nur vorbereitete SQL-Abfragen, Eingaben gegen erlaubte Werte prüfen, Ausgaben escapen. Strong-Nummern genau in der Schreibweise der Daten speichern, auch mit Zusatzbuchstaben.

## 10. Phasen und Abnahme

| Phase | Inhalt | Fertig, wenn |
| --- | --- | --- |
| 0 | Gerüst, Server-Check | Testseite läuft auf Lima-City |
| 1 | Import Johannes + Luther 1912 | Joh 1,1 hat 17 Wörter, Joh 3,16 nach Nestle-Aland 25 |
| 2 | Leseansicht und Vers-Studium | Auf dem Handy bei 360 px ohne Querscrollen |
| 3 | Wort-Panel, Grammatik | 30 zufällige Wörter ohne unerklärten Code |
| 4 | Deutsche Glossen, Design, Dark Mode | 100 Stichproben geprüft, Hell, Dunkel und OLED lesbar |
| 5 | Ganzes NT, Suche, Wortseiten | Alle 27 Bücher bestehen die Validierung |
| 6 | AT mit Hebräisch | 1. Mose 1,1 hat 7 Wörter (ohne Wortteile einzeln zu zählen), richtig herum |
| 7 | Feinschliff, Quellenseite, Funktionen aus 7.6 einzeln nacheinander | Checkliste unten erfüllt |

Nach Phase 3 ist die App schon benutzbar. Dort lohnt sich ein Test mit zwei oder drei Leuten.

## 11. Tests und Schluss-Checkliste

- `tests/run.php` prüft Wortzahlen, Stellen-Parser, Morphologie-Codes, Versnummern und API-Fehler.
- Sonderfälle testen: Psalm 51 (andere Zählung), Joel 3, Verse, die in einer Ausgabe fehlen (z. B. Mt 17,21).
- Keine Fehler in der Browser-Konsole.
- Safari auf dem iPhone, Chrome und Firefox geprüft.
- Datenbank nicht direkt herunterladbar.
- Seite „Quellen“ vollständig, Impressum und Datenschutz vorhanden.

## 12. Regeln für die KI

1. Immer nur eine Phase.
2. Keine Bibeltexte, Wortdaten oder Lexikoneinträge aus dem Gedächtnis erzeugen.
3. Keine neuen Bibliotheken ohne Rückfrage.
4. Vollständige Dateien liefern, keine Platzhalter wie „Rest wie oben“.
5. Nach jeder Änderung Tests ausführen und das Ergebnis zeigen.
6. Wenn etwas nicht geprüft werden konnte, das offen sagen.
