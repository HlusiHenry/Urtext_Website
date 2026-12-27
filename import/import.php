<?php
// Aufruf: php import/import.php   (nur lokal, baut data/bible.sqlite neu)
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$q = __DIR__ . '/../quellen';
$out = __DIR__ . '/../data/bible.sqlite';
$tmp = $out . '.tmp';
@unlink($tmp);
$db = new PDO('sqlite:' . $tmp, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE books(id INTEGER PRIMARY KEY, code TEXT UNIQUE, name_de TEXT, testament TEXT, sort INT, chapters INT);
CREATE TABLE verses(id INTEGER PRIMARY KEY, book_id INT, chapter INT, verse INT, UNIQUE(book_id, chapter, verse));
CREATE TABLE translations(id INTEGER PRIMARY KEY, code TEXT, name TEXT, license TEXT);
CREATE TABLE verse_texts(translation_id INT, book_id INT, chapter INT, verse INT, text TEXT, PRIMARY KEY(translation_id, book_id, chapter, verse));
CREATE TABLE verse_map(translation_id INT, verse_id INT, t_chapter INT, t_verse INT);
CREATE TABLE words(verse_id INT, position INT, surface TEXT, translit TEXT, lemma TEXT, strong TEXT, morph_code TEXT, gloss_en TEXT, editions TEXT, PRIMARY KEY(verse_id, position));
CREATE TABLE lexicon(strong TEXT PRIMARY KEY, lemma TEXT, translit TEXT, gloss_en TEXT, def_en TEXT, gloss_de TEXT, def_de TEXT, de_status TEXT);
CREATE INDEX words_strong ON words(strong);');
$db->beginTransaction();
$db->exec("INSERT INTO translations VALUES(1,'lut1912','Luther 1912','gemeinfrei')");

// [TAGNT, OSIS, Adresse, Name]
$books = [['Mat','Matt','mt','Matthäus'],['Mrk','Mark','mk','Markus'],['Luk','Luke','lk','Lukas'],['Jhn','John','joh','Johannes'],['Act','Acts','apg','Apostelgeschichte'],['Rom','Rom','roem','Römer'],['1Co','1Cor','1kor','1. Korinther'],['2Co','2Cor','2kor','2. Korinther'],['Gal','Gal','gal','Galater'],['Eph','Eph','eph','Epheser'],['Php','Phil','phil','Philipper'],['Col','Col','kol','Kolosser'],['1Th','1Thess','1thess','1. Thessalonicher'],['2Th','2Thess','2thess','2. Thessalonicher'],['1Ti','1Tim','1tim','1. Timotheus'],['2Ti','2Tim','2tim','2. Timotheus'],['Tit','Titus','tit','Titus'],['Phm','Phlm','phlm','Philemon'],['Heb','Heb','hebr','Hebräer'],['Jas','Jas','jak','Jakobus'],['1Pe','1Pet','1petr','1. Petrus'],['2Pe','2Pet','2petr','2. Petrus'],['1Jn','1John','1joh','1. Johannes'],['2Jn','2John','2joh','2. Johannes'],['3Jn','3John','3joh','3. Johannes'],['Jud','Jude','jud','Judas'],['Rev','Rev','offb','Offenbarung']];
$tag = $osis = [];
$ib = $db->prepare("INSERT INTO books VALUES(?,?,?,'NT',?,0)");
foreach ($books as $i => [$t, $o, $code, $name]) { $ib->execute([$i + 1, $code, $name, $i + 1]); $tag[$t] = $osis[$o] = $i + 1; }

// Wörter nach Nestle-Aland (Spalte Editionen enthält NA27/NA28)
$iv = $db->prepare('INSERT INTO verses(book_id, chapter, verse) VALUES(?,?,?)');
$ins = $db->prepare('INSERT INTO words VALUES(?,?,?,?,?,?,?,?,?)');
$ids = $pos = [];
foreach (['tagnt.txt', 'tagnt2.txt'] as $file) foreach (new SplFileObject("$q/$file") as $line) {
    if (!preg_match('/^([1-3A-Z][A-Za-z]{2})\.(\d+)\.(\d+)[^#\t]*#\d+=/', $line, $m)) continue;
    $c = explode("\t", rtrim($line, "\r\n"));
    if (!preg_match('/NA2[78]/', $c[5] ?? '')) continue;
    $b = $tag[$m[1]] ?? exit("Unbekanntes Buch: $m[1]\n");
    if (!preg_match('/^(.*?)\s*\(([^)]*)\)\s*$/u', $c[1], $g)) exit("Unerwartete Zeile: $line");
    if (!preg_match('/^(G\d+[A-Za-z]?)=([A-Za-z0-9\-]+)/', $c[3], $s)) exit("Unerwarteter Strong-Code: $line");
    [$lemma] = explode('=', $c[4], 2);
    $k = "$b.$m[2].$m[3]";
    if (!isset($ids[$k])) { $iv->execute([$b, (int)$m[2], (int)$m[3]]); $ids[$k] = (int)$db->lastInsertId(); $pos[$k] = 0; }
    $ins->execute([$ids[$k], ++$pos[$k], $g[1], $g[2], $lemma, $s[1], $s[2], trim($c[2]), $c[5] === 'NA28+NA27+Tyn+SBL+WH+Treg+TR+Byz' ? null : $c[5]]); // NULL = in allen Ausgaben
}

$dom = new DOMDocument();
$dom->load("$q/deu-luther1912.osis.xml");
$it = $db->prepare('INSERT INTO verse_texts VALUES(1,?,?,?,?)');
foreach ($dom->getElementsByTagName('verse') as $v) {
    if (!preg_match('/^([^.]+)\.(\d+)\.(\d+)$/', $v->getAttribute('osisID'), $m) || !isset($osis[$m[1]])) continue;
    $text = trim(preg_replace('/\s+/u', ' ', $v->textContent));
    if ($text === '') { echo 'Ohne Text: ' . $v->getAttribute('osisID') . "\n"; continue; }
    $it->execute([$osis[$m[1]], (int)$m[2], (int)$m[3], $text]);
}
// Luther 1912 zählt Apg 19,41 zu 19,40
$db->exec("INSERT INTO verse_map SELECT 1, v.id, 19, 40 FROM verses v JOIN books b ON b.id=v.book_id WHERE b.code='apg' AND v.chapter=19 AND v.verse=41");
$db->exec('UPDATE books SET chapters=(SELECT MAX(chapter) FROM verses WHERE book_id=books.id)');

// Lexikon: zuerst über dStrong (Spalte 2), sonst über eStrong (Spalte 1) zuordnen
$need = $db->query('SELECT DISTINCT strong FROM words')->fetchAll(PDO::FETCH_COLUMN);
$byD = $byE = [];
foreach (new SplFileObject("$q/tbesg.txt") as $line) {
    $c = explode("\t", rtrim($line, "\r\n"));
    if (count($c) < 8 || !preg_match('/^G\d/', $c[0])) continue;
    $byD[strtok($c[1], ' ')] ??= $c;
    $byE[$c[0]] ??= $c;
}
$il = $db->prepare('INSERT INTO lexicon VALUES(?,?,?,?,?,NULL,NULL,NULL)');
foreach ($need as $strong) {
    $c = $byD[$strong] ?? $byE[$strong] ?? $byE[rtrim($strong, "A..Z")] ?? null;
    if (!$c) continue;
    $def = trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $c[7])), ENT_QUOTES | ENT_HTML5));
    $il->execute([$strong, $c[3], $c[4], $c[6], $def]);
}
// Deutsche Grundbedeutungen (KI-übersetzt, noch nicht geprüft)
$ug = $db->prepare("UPDATE lexicon SET gloss_de=?, de_status='ki' WHERE strong=?");
foreach (file(__DIR__ . '/../data/gloss_de.tsv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    [$strong, $de] = explode("\t", $line);
    $ug->execute([$de, $strong]);
    if ($ug->rowCount() !== 1) exit("Glosse ohne Lexikoneintrag: $strong\n");
}
$db->commit();
$db->exec('VACUUM');
$db = null;
rename($tmp, $out);
echo "Fertig: $out\n";
