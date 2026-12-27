<?php
// Aufruf: php import/translations.php  -> data/uebersetzungen.sqlite (nur lokal)
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$root = __DIR__ . '/..';
$out = "$root/data/uebersetzungen.sqlite";
@unlink("$out.tmp");
$db = new PDO("sqlite:$out.tmp", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE verse_texts(tr TEXT, book_id INT, chapter INT, verse INT, text TEXT, PRIMARY KEY(tr, book_id, chapter, verse))');
// Reihenfolge wie books.id in bible.sqlite
$names = ['Matthew','Mark','Luke','John','Acts','Romans','I Corinthians','II Corinthians','Galatians','Ephesians','Philippians','Colossians','I Thessalonians','II Thessalonians','I Timothy','II Timothy','Titus','Philemon','Hebrews','James','I Peter','II Peter','I John','II John','III John','Jude','Revelation of John'];
$db->beginTransaction();
$ins = $db->prepare('INSERT INTO verse_texts VALUES(?,?,?,?,?)');
// Elberfelder zählt wie englische Bibeln: Zuordnung zur hebräischen Zählung aus TAHOT
$count = [];
foreach (new SplFileObject("$root/quellen/tahot1.txt") as $line)
    if (preg_match('/^(Gen|Exo|Lev|Num|Deu)\.(\d+)\.(\d+)(?:\((\d+)\.(\d+)\))?#\d+=(?!X)/', $line, $m)) {
        $heb = (($m[4] ?? '') ?: $m[2]) . '.' . (($m[5] ?? '') ?: $m[3]);
        $count["$m[1].$m[2].$m[3]"][$heb] = ($count["$m[1].$m[2].$m[3]"][$heb] ?? 0) + 1;
    }
$pent = ['Genesis' => 'Gen', 'Exodus' => 'Exo', 'Leviticus' => 'Lev', 'Numbers' => 'Num', 'Deuteronomy' => 'Deu'];
foreach (['elb1905' => 'GerElb1905', 'menge' => 'GerMenge', 'textbibel' => 'GerTextbibel'] as $code => $file) {
    $byName = array_column(json_decode(file_get_contents("$root/quellen/$file.json"), true, 512, JSON_THROW_ON_ERROR)['books'], null, 'name');
    // books.id: NT 1–27, 1.–5. Mose 101–105
    foreach (array_combine(range(1, 27), $names) + array_combine(range(101, 105), array_keys($pent)) as $id => $n) {
        $book = $byName[$n] ?? exit("$file: Buch fehlt: $n\n");
        $texts = [];
        foreach ($book['chapters'] as $c) foreach ($c['verses'] as $v) {
            $t = trim(preg_replace(['/\s+/u', '/^\(H\d+:\d+\)/'], [' ', ''], $v['text']));
            if ($t === '') continue;
            $ch = $c['chapter']; $nr = $v['verse'];
            if ($code === 'elb1905' && isset($pent[$n], $count["{$pent[$n]}.$ch.$nr"])) {
                $all = $count["{$pent[$n]}.$ch.$nr"];
                arsort($all);
                [$ch, $nr] = explode('.', (string)array_key_first($all));
            }
            // Textbibel fasst hier Verse zusammen, danach verschiebt sich die Zählung
            if ($code === 'textbibel' && $n === 'Exodus' && $ch == 5 && $nr >= 21) $nr += 1;
            if ($code === 'textbibel' && $n === 'Deuteronomy' && $ch == 5 && $nr >= 18) $nr += 3;
            $k = "$ch.$nr";
            $texts[$k] = isset($texts[$k]) ? "$texts[$k] $t" : $t;
        }
        foreach ($texts as $k => $t) {
            [$ch, $nr] = explode('.', (string)$k);
            $ins->execute([$code, $id, $ch, $nr, $t]);
        }
    }
}
$db->commit();
$db = null;
rename("$out.tmp", $out);
echo "Fertig: $out\n";
