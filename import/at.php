<?php
// Aufruf: php import/at.php  -> data/at.sqlite (bisher 1.–5. Mose)
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$q = __DIR__ . '/../quellen';
$out = __DIR__ . '/../data/at.sqlite';
@unlink("$out.tmp");
$db = new PDO("sqlite:$out.tmp", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE books(id INTEGER PRIMARY KEY, code TEXT, name_de TEXT, testament TEXT, sort INT, chapters INT);
CREATE TABLE verses(id INTEGER PRIMARY KEY, book_id INT, chapter INT, verse INT, UNIQUE(book_id, chapter, verse));
CREATE TABLE verse_texts(translation_id INT, book_id INT, chapter INT, verse INT, text TEXT, PRIMARY KEY(translation_id, book_id, chapter, verse));
CREATE TABLE verse_map(translation_id INT, verse_id INT, t_chapter INT, t_verse INT);
CREATE TABLE words(verse_id INT, position INT, surface TEXT, translit TEXT, lemma TEXT, strong TEXT, morph_code TEXT, gloss_en TEXT, editions TEXT, PRIMARY KEY(verse_id, position));
CREATE TABLE lexicon(strong TEXT PRIMARY KEY, lemma TEXT, translit TEXT, gloss_en TEXT, def_en TEXT, gloss_de TEXT, def_de TEXT, de_status TEXT);
CREATE INDEX words_strong ON words(strong);
");
// Kürzel in TAHOT => [id, Kürzel, Name, Kapitel, Kürzel bei Luther]
$books = ['Gen' => [101, '1mo', '1. Mose', 50, 'Gen'], 'Exo' => [102, '2mo', '2. Mose', 40, 'Exod'], 'Lev' => [103, '3mo', '3. Mose', 27, 'Lev'],
    'Num' => [104, '4mo', '4. Mose', 36, 'Num'], 'Deu' => [105, '5mo', '5. Mose', 34, 'Deut']];
$ib = $db->prepare("INSERT INTO books VALUES(?,?,?,'AT',?,?)");
foreach ($books as [$id, $code, $name, $chapters]) $ib->execute([$id, $code, $name, $id - 140, $chapters]);
$db->beginTransaction();
$lex = [];
foreach (new SplFileObject("$q/tbesh.txt") as $line) {
    $c = explode("\t", rtrim($line, "\r\n"));
    if (count($c) >= 8 && preg_match('/^H\d/', $c[0])) { $lex['d'][strtok($c[1], ' ')] ??= $c; $lex['e'][$c[0]] ??= $c; }
}
$iv = $db->prepare('INSERT INTO verses(book_id, chapter, verse) VALUES(?,?,?)');
$iw = $db->prepare('INSERT INTO words VALUES(?,?,?,?,?,?,?,?,?)');
$il = $db->prepare('INSERT OR IGNORE INTO lexicon VALUES(?,?,?,?,?,NULL,NULL,NULL)');
$ids = $pos = [];
foreach (new SplFileObject("$q/tahot1.txt") as $line) {
    // Gen.31.55(32.1)#01=L : in Klammern steht die hebräische Zählung
    if (!preg_match('/^(Gen|Exo|Lev|Num|Deu)\.(\d+)\.(\d+)(?:\((\d+)\.(\d+)\))?#\d+=(\S+)/', $line, $m)) continue;
    if ($m[6][0] === 'X') continue; // nicht im Codex Leningradensis
    $c = explode("\t", rtrim($line, "\r\n"));
    $book = $books[$m[1]][0];
    $ch = (int)(($m[4] ?? '') ?: $m[2]); $v = (int)(($m[5] ?? '') ?: $m[3]);
    $parts = explode('/', $c[4]);
    $main = null;
    foreach ($parts as $i => $p) if (preg_match('/\{(H\d{4}[A-Za-z]?)/', $p, $s)) { $main = $i; break; }
    if ($main === null) exit("Kein Hauptwort: $line");
    // Grammatik: Hauptwort zuerst, danach Vor- und Nachsilben
    $morph = explode('/', substr($c[5], 1));
    $code = 'H' . ($morph[$main] ?? exit("Grammatik passt nicht: $line"));
    unset($morph[$main]);
    if ($morph) $code .= '+' . implode('+', $morph);
    $strong = $s[1];
    $l = $lex['d'][$strong] ?? $lex['e'][$strong] ?? $lex['e'][rtrim($strong, 'A..Z')] ?? exit("Nicht im Lexikon: $strong\n");
    $def = trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $l[7])), ENT_QUOTES | ENT_HTML5));
    $il->execute([$strong, $l[3], $l[4], $l[6], $def]);
    $k = "$book.$ch.$v";
    if (!isset($ids[$k])) { $iv->execute([$book, $ch, $v]); $ids[$k] = (int)$db->lastInsertId(); $pos[$k] = 0; }
    $iw->execute([$ids[$k], ++$pos[$k], str_replace(['/', '\\'], '', $c[1]), str_replace('/', '', $c[2]), $l[3], $strong, $code, $c[3], $m[6]]);
}
$dom = new DOMDocument();
$dom->load("$q/deu-luther1912.osis.xml");
$it = $db->prepare('INSERT INTO verse_texts VALUES(1,?,?,?,?)');
$lutBooks = array_column($books, 0, 4);
foreach ($dom->getElementsByTagName('verse') as $e)
    if (preg_match('/^(Gen|Exod|Lev|Num|Deut)\.(\d+)\.(\d+)$/', $e->getAttribute('osisID'), $m) && ($t = trim(preg_replace('/\s+/u', ' ', $e->textContent))) !== '')
        $it->execute([$lutBooks[$m[1]], $m[2], $m[3], $t]);
// 4. Mose 25,19 (hebräisch) steht bei Luther am Anfang von 26,1
$db->prepare('INSERT INTO verse_map VALUES(1,?,26,1)')->execute([$ids['104.25.19'] ?? exit("4. Mose 25,19 fehlt\n")]);
$db->commit();
$db = null;
rename("$out.tmp", $out);
echo "Fertig: $out\n";
