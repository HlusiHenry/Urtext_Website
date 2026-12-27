# Urtext: Stand 27.12.2026 (ganzes AT)

## Funktionen aus Plan 7.6 (27.12.)
- Gebaut: Versvergleich (Unterschiede unterlegt, abschaltbar), Markierungen/Notizen (Vers lange drücken oder Knopf im Vers-Studium; Export/Import unter „Gemerkt“), Aussprache (Knopf nur, wenn das Gerät eine passende Stimme hat), Teilen (Link; bei Wörtern auch Bild), Offline (installierbar; „Buch offline speichern“ gilt für die Leseansicht, Vers-Studium und Wörter nur, wenn schon einmal geöffnet), „Fehler melden“ (bei deutschen Wortbedeutungen).
- **Querverweise fehlen:** Datendatei (z. B. OpenBible.info, Lizenz prüfen) nach `quellen/` legen.
- Meldungen landen in `data/reports.sqlite` (wird angelegt, `data/` muss beschreibbar sein). In die Datenschutzerklärung aufnehmen: Prüfsumme der IP-Adresse und Meldetext.
- Geprüft in Chromium: Vergleich, Markierung, Notiz. **Ungetestet:** PHP, Meldung, Offline, Teilen, Bild, Aussprache, Import, langes Drücken, iPhone.
- Für den Server neu: `public/` komplett (neu: `sw.js`, `manifest.json`, Icons).

## Weitere Glossen (27.12., zweite Runde)
- Nochmals 800 deutsche Grundbedeutungen (KI, ungeprüft).
- NT: 2718 Grundformen ohne Deutsch, 97.4 % der Wortstellen abgedeckt. AT: 9017 ohne Deutsch, 92.0 % abgedeckt.
- Für den Server neu: `data/bible.sqlite`, `data/at.sqlite`, `at2`, `at3`, `at4`.

## Knopf links oben und mehr Glossen (27.12.)
- Ohne Zurück-Pfeil steht der Stellen-Knopf jetzt links (`public/assets/app.css`).
- 800 weitere deutsche Grundbedeutungen (500 Hebräisch, 300 Griechisch, KI, ungeprüft), die häufigsten noch fehlenden.
- NT: 3018 Grundformen ohne Deutsch, 96.8 % der Wortstellen abgedeckt. AT: 9517 ohne Deutsch, 89.7 % abgedeckt.
- `tests/run.php` nicht gelaufen (kein PHP).
- Für den Server neu: `public/assets/app.css`, `data/bible.sqlite`, `data/at.sqlite`, `at2`, `at3`, `at4`.

## Englische Wortbedeutungen (27.12.)
- Unter „Darstellung“ (Aa) neuer Schalter „Wortbedeutungen“: Deutsch (KI, Standard) oder Englisch (Wörterbuch).
- Englisch gilt für Kacheln, Wortfenster, Wortseite, Suche und neu gemerkte Wörter. Das Wortfenster zeigt dann auch die Bedeutung an dieser Stelle, Wörter mit derselben englischen Grundbedeutung und den Wörterbuchtext.
- Eine eigene Synonymliste gibt es in den Daten nicht. Einige griechische Einträge vergleichen Synonyme im Text.
- In Chromium bei 360 px mit nachgebauter API geprüft. **PHP-Änderungen und `tests/run.php` sind ungetestet** (kein PHP beim Bauen).
- Für den Server neu: `public/api.php`, `src/Search.php`, `public/assets/app.js`.

## Aktueller Stand Glossen (27.12., letzte Runde)
- Zuletzt ein griechisches Paket in `data/gloss_de.tsv`, `bible.sqlite` neu gebaut, Tests bestehen.
- Auf Wunsch von Henry: hebräische Wortkacheln laufen von links nach rechts (Abweichung von Plan 7.3 und Phase 6). Die Buchstaben im Wort bleiben hebräisch von rechts nach links. In Chromium bei 360 px geprüft.
- Davor griechische Wörter in `data/gloss_de.tsv` übersetzt (KI, ungeprüft), `bible.sqlite` mit `import/import.php` neu gebaut, Tests bestehen.
- NT: 3318 Grundformen ohne Deutsch, 96.0 % der Wortstellen abgedeckt.
- AT: 10017 Grundformen ohne Deutsch, 86.3 % der Wortstellen abgedeckt.
- Für den Server neu seit dem letzten Hochladen: `src/Search.php`, `public/assets/app.js`, `public/assets/app.css`, `data/bible.sqlite`, `data/at.sqlite`, `at2`, `at3`, `at4`.
- Nächste Schritte: Glossen fortsetzen (abwechselnd AT und NT), 100 Stichproben prüfen (`pruefliste.csv`), Impressum und Datenschutz, Versvergleich.


## Glossen Hebräisch (27.12.)
- Weitere häufige Wörter in `data/gloss_de_he.tsv` übersetzt (KI, ungeprüft), in `at*.sqlite` eingetragen, Tests bestehen.
- Für den Server neu: `data/at.sqlite`, `at2`, `at3`, `at4`.

## Geprüft mit PHP 8.3 (27.12.)
- `tests/run.php` läuft jetzt vollständig durch (gelieferte Datenbanken).
- Behoben: "4. Mose …" und "5. Mose …" wurden nicht als Stelle erkannt (`src/Search.php`).
- Behoben: `import/translations.php` vergab falsche Buch-Nummern (`array_merge` statt `+`).
- Alle Datenbanken wurden aus den Quellen neu gebaut und sind zeilengleich mit den gelieferten.
- Damit ist der Punkt "PHP-Änderungen und `tests/run.php` sind ungetestet" unten erledigt.
- Phase 7 begonnen: Seite „Quellen“ (`/quellen`, Link unten auf der Startseite), in Chromium bei 360 px geprüft.
- Hochladen: `src/Search.php`, `public/assets/app.js`, `public/assets/app.css`.
- Als Nächstes: Impressum und Datenschutz (Angaben von Henry nötig), dann Funktionen aus Plan 7.6 einzeln, zuerst Versvergleich.


## Neu: Josua–Maleachi
- 225.504 hebräische/aramäische Wörter; mit Pentateuch 305.485. Alle 66 Bücher haben Urtext.
- Import: `python3 import/at_rest.py` -> `at2` (Jos–Est), `at3` (Hiob–Hld), `at4` (Jes–Mal), `uebersetzungen2.sqlite`; alle unter 20 MB.
- **Quelle ist TOTHT (Vorgänger von TAHOT)**, weil diese Dateien geliefert wurden. Der Pentateuch bleibt TAHOT. Für einen einheitlichen Stand später die drei TAHOT-Dateien einspielen; der Import muss dann angepasst werden (andere Verszählungs-Schreibweise).
- Alle Übersetzungen sind auf hebräische Zählung umgestellt (aus den TOTHT-Angaben, ohne TVTMS).
- Kapitel mit abweichender Verszahl, bitte stichprobenartig prüfen: Luther: 2. Kön 15, Ps 13. Textbibel: 2. Chr 21, Ps 54, Jes 31, Jes 38, Jona 1.
- Elberfelder hat bei 66 Versen in Hiob–Hld keinen eigenen Text (vermutlich v. a. Psalm-Überschriften, nicht einzeln geprüft).
- **PHP-Änderungen und `tests/run.php` sind ungetestet** (kein PHP beim Bauen).

## Zu tun
1. `public`, `src`, `.htaccess`, `data` nach `Urtext/` hochladen (neu: at2, at3, at4, uebersetzungen2)
2. `php tests/run.php`
3. Am Handy: `Ps 3`, `Joel 4,1`, `Dan 2,4` (ab hier Aramäisch), Suche, Wortseite eines häufigen Worts
4. OK für Phase 5

## Zweiter Schritt: Glossen und Suche
- 220 häufigste hebräische Grundformen haben eine deutsche Grundbedeutung (KI, ungeprüft): `data/gloss_de_he.tsv`. Nach jedem AT-Import `python3 import/gloss_he.py` ausführen.
- Suche findet hebräische Grundformen ohne Punkte (חסד) und Umschrift (shalom, chesed). PHP ungetestet.
- Zusätzlich am Handy testen: `shalom`, `חסד`.
- Als Nächstes möglich: weitere Glossen, TAHOT vereinheitlichen, Quellenseite/Impressum/Datenschutz.

- Behoben: Wortkarte und Wortseite zeigten bei hebräischen Wörtern „in 1. Mose“ statt „im Alten Testament“.

- Nach Rückmeldung: Wort merken als Lesezeichen (gelb) oben neben dem Wort, Buch-Schildchen auf Wortkarte und Wortseite entfernt, Suchfeld ohne Beispieltext.

---
# Früherer Stand (teils überholt)

Grundlage ist der Bauplan (`BAUPLAN.md`, liegt im Projekt). Nach jeder Arbeit: komplettes Projekt als `urtext.zip` (keine Update-ZIP) und diese `UEBERGABE.md`.

## Stand nach Phasen
- Phase 0: bestanden und vom Nutzer bestätigt (PHP 8.4.29, pdo_sqlite, FTS5, Upload 500M)
- Phase 1: fertig, Tests bestehen
- Phase 2: Leseansicht und Vers-Studium
- Phase 3: Wort-Panel, Grammatik, Vorkommen. Tests: keine unbekannten Grammatik-Codes
- Phase 4: vom Nutzer als gut befunden (Glossen bleiben als KI gekennzeichnet)
- Phase 5: alle 27 Bücher, Suche, Wortseiten gebaut; Tests bestehen. Abnahme durch den Nutzer offen
- Phase 6: 1.–5. Mose gebaut. PHP-Tests für diesen Stand noch nicht gelaufen (siehe unten)
- Phase 7: nicht begonnen

## Das muss der Nutzer noch tun
1. `public`, `src`, `.htaccess` und `data` nach `Urtext/` hochladen (geändert: `at.sqlite`, `uebersetzungen.sqlite`)
2. Auf dem Handy testen: Suche (tippen), `1. Mose 1,1`, `2. Mose 20,13`, `5. Mose 6,4`
4. `php tests/run.php` ausführen (braucht PHP)
5. Für Josua–Maleachi die drei TAHOT-Dateien (Jos-Est, Job-Sng, Isa-Mal, Commit 5de0a47) nach `quellen/` legen
3. OK für Phase 5 geben

## Aufteilung der Datenbank (Lima-City: max. 20 MB pro Datei)
| Datei | Inhalt | Größe | Erzeugt von |
| --- | --- | --- | --- |
| `data/bible.sqlite` | NT: Urtext, Lexikon, Luther 1912 | 16,7 MB | `import/import.php` |
| `data/uebersetzungen.sqlite` | NT und 1.–5. Mose: Elberfelder 1905, Menge 1939, Textbibel 1906 | 7,8 MB | `import/translations.php` |
| `data/at.sqlite` | AT: 1.–5. Mose (Hebräisch, Lexikon, Luther 1912) | 11,0 MB | `import/at.php` |
| weitere `at*.sqlite` | übrige AT-Bücher, je höchstens 20 MB | | noch offen |

`rows()` in `src/Db.php` nimmt als drittes Argument den Dateinamen, `german()` wählt die richtige Datei. Verbindungen über Dateigrenzen (JOIN) gibt es nicht.

## Nächstes auf dem Plan (Rest von Phase 6)
- Übrige 34 AT-Bücher (TAHOT in drei weiteren Dateien, noch nicht im Projekt), auf mehrere Datenbanken verteilen; `dbFor()` in `src/Db.php` anpassen
- Versnummern mit TVTMS zuordnen (Psalmen, Joel, Maleachi)
- Deutsche Grundbedeutungen für Hebräisch (noch keine), Suche nach hebräischen Grundformen und Umschrift (Strong H… geht)
- Qere/Ketiv: gezeigt wird die gelesene Form, die geschriebene wird noch nicht gespeichert
- Grammatik-Zerlegung nach Aufbau der Codes geschrieben, noch nicht gegen TEHMC abgeglichen
- Noto Serif Hebrew noch nicht selbst gehostet

## Was gemacht wurde
1. Windows-Start: `start.ps1` lädt `pdo_sqlite`, falls die php.ini es nicht tut (unter Windows nicht getestet).
2. Wort-Panel: Pfeile zum vorherigen/nächsten Wort (innerhalb eines Verses), Schließen-Knopf.
3. Wischen korrigiert: nach unten schließt (laut Plan 7.4), nicht Wortwechsel.
4. `servercheck.php` prüft zusätzlich FTS5 und Upload-Größe.
5. Deutsche Grundbedeutungen in `data/gloss_de.tsv`, der Import lädt sie (`de_status = ki`). Erst 120, dann 130, dann 200, 250 und 336 weitere.
6. App läuft im Unterordner: `.htaccess` im Hauptordner leitet nach `public/`, Pfade sind relativ (`<base>`). Mit Apache getestet.
7. Auf Lima-City hochgeladen (WinSCP), Adresse https://henryyy.de.cool/Urtext/
8. Nach Rückmeldung von Henry:
   - Größere Pfeil- und Schließen-Symbole (SVG)
   - Kapitelwahl und Darstellung markieren die aktuelle Auswahl (statt Fokusring auf dem ersten Knopf)
   - Tippen außerhalb schließt Fenster
   - Panel/Menüs lassen sich nach unten ziehen; Kapitelwechsel durch Wischen und Pfeiltasten (Plan 7.2)
   - Wortkarte: nur Wort, Bedeutung, Grammatik-Chips; Rest unter „Mehr anzeigen“
   - Grammatik-Erklärungen entfernt (`morph_explain`)
   - Kein Englisch mehr in Kacheln und Karte („–“ bzw. „Noch nicht übersetzt“)
   - CSS/JS mit Versionsnummer gegen alten Browser-Cache
9. Phase 5, erster Teil: Schema nach Plan Abschnitt 4 (ohne Tabelle `morph`), Import aus `quellen/tagnt.txt` und `tagnt2.txt` (Act–Rev, Commit 5de0a47), API mit `book` und `r=books`, Datenbank 16,7 MB (kostenloser Lima-City-Tarif: max. 20 MB pro Datei). 16 Verse nur bei Luther (nicht im Nestle-Aland-Text), Apg 19,41 zeigt Luther 19,40. Versvergleich nur auf vorhandene Nummern geprüft, nicht auf verschobene Inhalte.

10. Suche (`src/Search.php`) und Wortseiten (`wort/G0026`), ohne FTS5 und ohne Neuimport.

11. Startseite, Tableiste (ersetzt die Lupe oben), Seite „Gemerkt“ (Verse und Wörter in localStorage), Übersetzungswahl mit vier Texten, zweite Datenbankdatei.

12. Vers-Studium: Wortart in den Kacheln, Schalter Umschrift/Bedeutung/Wortart, Entdeckermodus (erstes Tippen deckt auf, zweites öffnet das Wort). Der Schalter „Grammatik“ aus Plan 7.3 heißt „Wortart“.

13. Nach Rückmeldung: Ansicht-Schalter eingeklappt hinter einem Regler-Knopf; „Fertig“ oben rechts; Tableiste bei offenem Fenster ausgeblendet (Grafikfehler an den unteren Ecken); runder Aa-Knopf; Lesezeichen-Symbol (gemerkt = gelb) statt „Vers merken“; „Zum Einstieg“ von der Startseite entfernt (Abweichung von Plan 7.1); „Bücher“ dort links.

14. Suche repariert: der Tasten-Handler im Suchfeld blockierte jede Eingabe.
15. 1. Mose mit Hebräisch (STEPBible TAHOT und TBESH, Commit 5de0a47), rechts nach links.

16. Hebräische Kacheln stehen linksbündig; die Reihenfolge bleibt von rechts nach links.

## Offen
Aus dem Plan noch nicht umgesetzt:
- Markierungen und Notizen mit Export (7.6); „Gemerkt“ kennt bisher nur Verse und Wörter
- Beide Übersetzungen untereinander / Versvergleich; Suche durchsucht nur Luther 1912
- Abweichende Lesarten speichern und markieren (5.3)

Weiteres:
- 4518 deutsche Grundbedeutungen für die übrigen NT-Wörter (85,5 % der Wortstellen sind abgedeckt)
- 100 Stichproben der Grundbedeutungen prüfen (`pruefliste.csv`)
- Lexikon-Definitionen sind noch englisch (eingeklappt und so beschriftet)
- Selbst gehostete Schriften, Funktionen aus 7.6
- Quellenseite, Impressum, Datenschutz (vor dem Weitergeben des Links)
- Nicht getestet: echtes iPhone/Safari, Firefox. Gesten nur in Chromium mit simulierten Touch-Ereignissen.

## Stand 27.12., zweite Runde
- 2.–5. Mose importiert (79 981 hebräische Wörter im ganzen Pentateuch).
- Fehler behoben: Elberfelder zählt wie englische Bibeln, dadurch war 1. Mose 32 um einen Vers verschoben. Zuordnung jetzt über TAHOT.
- Textbibel: 2. Mose 5 und 5. Mose 5 fassen Verse zusammen, Folgeverse neu nummeriert. 2. Mose 5,21 und 5. Mose 5,18–20 haben dort keinen eigenen Text.
- 4. Mose 25,19 zeigt bei Luther 26,1 (`verse_map`).
- Ohne PHP gebaut: die beiden Datenbanken stammen aus einem Python-Nachbau von `at.php` und `translations.php`. 1. Mose und das NT sind zeilengleich mit dem alten Stand (außer der Korrektur in Gen 31/32). Die geänderten PHP-Dateien und `tests/run.php` sind ungetestet.

## Abweichungen vom Plan
- Grammatikbegriffe werden nicht mehr erklärt (Wunsch von Henry, Plan Abschnitt 1 und 6 sah es vor).
- Phase 4 begonnen, bevor Phase 0 und 3 abgenommen waren.
- Ein Importskript (`import/import.php`) statt sechs; keine Tabelle `morph` (Grammatik kommt aus `Morphology.php`). Nur Nestle-Aland-Wörter, abweichende Lesarten werden noch nicht gespeichert.
- Luther 1912 aus github.com/seven1m/open-bibles (Commit 3c3298f) statt eBible.org.
- STEPBible-Data: Commit 5de0a47.

## Starten (lokal)
```
php import/import.php
php import/at.php
php import/translations.php
php tests/run.php
php -S 127.0.0.1:8000 -t public public/index.php
```
Windows: `powershell -ExecutionPolicy Bypass -File .\start.ps1`

## Lima-City (Unterordner)
`.htaccess`, `public`, `src`, `data` nach `Urtext/` hochladen (`quellen`, `import`, `tests` nicht nötig). Bei Updates alles überschreiben. `public/servercheck.php` nach dem Test wieder löschen (im ZIP nicht enthalten).

## Quellen
Urtext und Lexikon: STEPBible.org, CC BY 4.0. Änderungen: NT nur NA27/28-Wörter; AT bisher 1.–5. Mose ohne Zusätze, die nicht im Codex Leningradensis stehen, HTML aus Lexikontexten entfernt, deutsche Grundbedeutungen ergänzt (KI).

Elberfelder 1905, Menge (1939), Textbibel (1906): github.com/scrollmapper/bible_databases (Commit 59b18c5), dort als „Public Domain“ angegeben. Vor dem Weitergeben des Links selbst gegenprüfen. Verse, die gegenüber dem Urtext fehlen: Elberfelder 2, Menge 1, Textbibel 8 (`tests/run.php` listet sie).

## Oberfläche und Fehler (27.12., neueste Runde)
- Vers-Werkzeuge hinter einem Schraubenschlüssel; Wort-Aktionen als SVG-Symbole in einer Reihe.
- Behoben: „null“ im Wort-Fenster und ggf. unter einem Kapitel.
- Behoben: „Fehler melden“ nutzt ein eigenes Eingabefeld statt prompt()/alert(). In Chromium mit lokalem PHP geprüft, nicht auf iPhone/Lima-City.
- Für den Server neu: `public/assets/app.js`, `public/assets/app.css`.

## Querverweise, Schriften, Vergleich (27.12.)
- Querverweise unter dem Vers (OpenBible.info, CC BY; Stand 2026-12-21), `data/querverweise.sqlite`, Import: `import/querverweise.py`.
- Literata, Gentium Plus, Noto Serif Hebrew liegen in `public/assets/fonts/` mit Lizenzen.
- „Vergleichen“ ist ein Ein/Aus-Schalter.
- Von Henry geprüft und in Ordnung: 100 Stichproben, iPhone (Safari), Firefox (vor diesen Änderungen).
- Für den Server neu: `public/` komplett, `data/querverweise.sqlite`.
- Offen: Impressum/Datenschutz, weitere Glossen, deutsche Lexikontexte, Lesarten, TAHOT vereinheitlichen.
- Bücher sind auf der Startseite und in der Buchwahl nach AT und NT gegliedert; Querverweise als Karten (Stelle oben, Text darunter). Für den Server neu: `public/assets/app.js`, `app.css`.
