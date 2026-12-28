<?php
declare(strict_types=1);
require __DIR__ . '/../src/Db.php';
require __DIR__ . '/../src/Morphology.php';
require __DIR__ . '/../src/Search.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
function fail(int $code, string $msg): never {
    http_response_code($code);
    echo json_encode(['error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}
function num(string $k): int {
    $v = filter_var($_GET[$k] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 200]]);
    if ($v === false) fail(400, "Ungültiger Wert: $k");
    return $v;
}
try {
    $r = $_GET['r'] ?? '';
    if ($r === 'report') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(400, 'Nur als POST');
        $type = $_POST['type'] ?? ''; $id = $_POST['id'] ?? ''; $text = $_POST['text'] ?? '';
        if ($type !== 'wort' || !is_string($id) || !preg_match('/^[GH]\d{4,5}[A-Za-z]?$/', $id) || !is_string($text) || !preg_match('/^.{1,1000}$/su', trim($text))) fail(400, 'Ungültige Meldung');
        $db = new PDO('sqlite:' . __DIR__ . '/../data/reports.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec('CREATE TABLE IF NOT EXISTS reports(at INT, who TEXT, type TEXT, id TEXT, text TEXT)');
        // Besucher nur als Prüfsumme, für höchstens 5 Meldungen pro Stunde
        $who = hash('sha256', date('Y-m-d') . ($_SERVER['REMOTE_ADDR'] ?? ''));
        $q = $db->prepare('SELECT COUNT(*) FROM reports WHERE who=? AND at>?');
        $q->execute([$who, time() - 3600]);
        if ($q->fetchColumn() >= 5) fail(400, 'Zu viele Meldungen, bitte später');
        $db->prepare('INSERT INTO reports VALUES(?,?,?,?,?)')->execute([time(), $who, $type, $id, trim($text)]);
        echo '{"ok":true}';
        exit;
    }
    $book = function (): int {
        $c = $_GET['book'] ?? '';
        $b = array_values(array_filter(allBooks(), fn($x) => $x['code'] === $c));
        if (!$b) fail(400, 'Unbekanntes Buch');
        return (int)$b[0]['id'];
    };
    $tr = $_GET['tr'] ?? 'lut1912';
    if (!in_array($tr, TRANSLATIONS, true)) fail(400, 'Unbekannte Übersetzung');
    if ($r === 'books') {
        $data = allBooks();
    } elseif ($r === 'chapter') {
        $data = german($tr, $book(), num('ch'));
        if (!$data) fail(404, 'Kapitel nicht gefunden');
    } elseif ($r === 'verse') {
        $b = $book(); $ch = num('ch'); $n = num('v');
        $id = rows('SELECT id FROM verses WHERE book_id=? AND chapter=? AND verse=?', [$b, $ch, $n], dbFor($b))[0]['id'] ?? 0;
        $map = rows('SELECT t_chapter, t_verse FROM verse_map WHERE translation_id=1 AND verse_id=?', [$id], dbFor($b))[0] ?? null;
        if ($tr === 'lut1912') $v = german($tr, $b, (int)($map['t_chapter'] ?? $ch), (int)($map['t_verse'] ?? $n));
        // Menge und Textbibel zählen Apg 19,41 wie Luther zu 19,40
        else $v = german($tr, $b, $ch, $n) ?: ($map ? german($tr, $b, (int)$map['t_chapter'], (int)$map['t_verse']) : []);
        $words = rows('SELECT w.position, w.surface, w.translit, w.lemma, w.strong, w.morph_code AS morph, w.gloss_en AS here_en, l.gloss_de, l.gloss_en FROM words w LEFT JOIN lexicon l ON l.strong=w.strong WHERE w.verse_id=? ORDER BY w.position', [$id], dbFor($b));
        if (!$v && !$words) fail(404, 'Vers nicht gefunden');
        foreach ($words as &$w) {
            $w['grammar'] = morph_de($w['morph']) ?? $w['morph'];
        }
        $data = ['text' => $v[0]['text'] ?? null, 'words' => $words];
    } elseif ($r === 'refs') {
        $names = array_column(allBooks(), null);
        $id = $book();
        $pos = array_search($id, array_map(fn($x) => (int)$x['id'], $names), true);
        $data = [];
        foreach (rows('SELECT book, chapter, verse, last FROM refs WHERE src=? ORDER BY rank', [$pos * 1000000 + num('ch') * 1000 + num('v')], 'querverweise') as $x) {
            $b = $names[$x['book']];
            $lc = intdiv((int)$x['last'], 1000); $lv = (int)$x['last'] % 1000;
            $to = $lc !== (int)$x['chapter'] ? "–$lc,$lv" : ($lv !== (int)$x['verse'] ? "–$lv" : '');
            $t = german($tr, (int)$b['id'], (int)$x['chapter'], (int)$x['verse']);
            $data[] = ['book' => $b['code'], 'chapter' => $x['chapter'], 'verse' => $x['verse'], 'label' => "{$b['name_de']} {$x['chapter']},{$x['verse']}$to", 'text' => $t[0]['text'] ?? ''];
        }
    } elseif ($r === 'search') {
        $q = $_GET['q'] ?? '';
        $q = is_string($q) ? trim($q) : '';
        if (!preg_match('/^.{2,80}$/u', $q)) fail(400, 'Bitte 2 bis 80 Zeichen eingeben');
        $data = search($q, isset($_GET['page']) ? num('page') : 1);
    } elseif ($r === 'word') {
        $s = $_GET['strong'] ?? '';
        if (!is_string($s) || !preg_match('/^[GH]\d{4,5}[A-Za-z]?$/', $s)) fail(400, 'Ungültige Strong-Nummer');
        $dbs = $s[0] === 'H' ? OT_DBS : ['bible'];
        $all = fn(string $sql) => array_merge(...array_map(fn($d) => rows($sql, [$s], $d), $dbs));
        $from = 'FROM words w JOIN verses v ON v.id=w.verse_id JOIN books b ON b.id=v.book_id WHERE w.strong=?';
        $books = $all("SELECT b.name_de name, COUNT(*) n $from GROUP BY b.id ORDER BY b.sort");
        if (!$books) fail(404, 'Wort nicht gefunden');
        $refs = array_slice($all("SELECT DISTINCT b.code book, b.name_de name, v.chapter, v.verse $from ORDER BY b.sort, v.chapter, v.verse"), 50 * ((isset($_GET['page']) ? num('page') : 1) - 1), 50);
        $lex = $all('SELECT * FROM lexicon WHERE strong=?');
        // Wörter derselben Sprache mit gleicher englischer Grundbedeutung
        $similar = [];
        if ($g = $lex[0]['gloss_en'] ?? '') foreach ($dbs as $d) foreach (rows('SELECT strong, lemma, translit FROM lexicon WHERE gloss_en=? COLLATE NOCASE AND strong<>?', [$g, $s], $d) as $x) $similar[$x['strong']] = $x;
        $data = ['similar' => array_slice(array_values($similar), 0, 12), 'lexicon' => $lex[0] ?? null, 'count' => array_sum(array_column($books, 'n')), 'books' => $books, 'refs' => $refs];
    } else fail(404, 'Unbekannte Anfrage');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log((string)$e);
    fail(500, 'Serverfehler');
}
