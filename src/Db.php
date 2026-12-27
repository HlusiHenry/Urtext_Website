<?php
declare(strict_types=1);
function rows(string $sql, array $args = [], string $name = 'bible'): array {
    static $dbs = [];
    $pdo = &$dbs[$name];
    if (!$pdo) {
        $file = __DIR__ . "/../data/$name.sqlite";
        if (!is_file($file)) throw new RuntimeException('Datenbank fehlt');
        $pdo = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec('PRAGMA query_only = ON');
    }
    $s = $pdo->prepare($sql);
    $s->execute($args);
    return $s->fetchAll();
}
// Deutscher Text: Luther liegt beim Urtext, die anderen in eigener Datei
// AT liegt in eigener Datei; Buch-Nummern ab 101
const OT_DBS = ['at', 'at2', 'at3', 'at4'];
function dbFor(int $book): string { return $book <= 100 ? 'bible' : ($book <= 105 ? 'at' : ($book <= 117 ? 'at2' : ($book <= 122 ? 'at3' : 'at4'))); }
// Abfrage über alle AT-Dateien, Ergebnisse in Buchreihenfolge aneinandergehängt
function otRows(string $sql, array $args = []): array { return array_merge(...array_map(fn($d) => rows($sql, $args, $d), OT_DBS)); }
function allBooks(): array {
    $q = 'SELECT id, code, name_de, chapters FROM books ORDER BY sort';
    return array_merge(otRows($q), rows($q));
}
const TRANSLATIONS = ['lut1912', 'elb1905', 'menge', 'textbibel'];
function german(string $tr, int $book, int $ch, ?int $verse = null): array {
    $sql = 'SELECT verse, text FROM verse_texts WHERE ' . ($tr === 'lut1912' ? 'translation_id=1' : 'tr=?') . ' AND book_id=? AND chapter=?' . ($verse === null ? '' : ' AND verse=?') . ' ORDER BY verse';
    $args = array_merge($tr === 'lut1912' ? [] : [$tr], [$book, $ch], $verse === null ? [] : [$verse]);
    return rows($sql, $args, $tr === 'lut1912' ? dbFor($book) : ($book > 105 ? 'uebersetzungen2' : 'uebersetzungen'));
}
