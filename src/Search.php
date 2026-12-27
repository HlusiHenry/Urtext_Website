<?php
declare(strict_types=1);
// Vergleichsform: klein, ohne Akzente und Hauchzeichen (braucht weder intl noch mbstring)
function fold(string $s): string {
    static $map;
    if (!$map) {
        // Akute aus dem Block "Greek Extended" als Codepunkte, damit kein Editor sie umwandelt
        $map = ['ς' => 'σ', "\u{1F71}" => 'α', "\u{1F73}" => 'ε', "\u{1F75}" => 'η', "\u{1F77}" => 'ι', "\u{1F79}" => 'ο', "\u{1F7B}" => 'υ', "\u{1F7D}" => 'ω', "\u{1FD3}" => 'ι', "\u{1FE3}" => 'υ'];
        foreach ([
            'α' => 'ᾈᾉᾌᾍᾎᾏᾼἀἁἂἃἄἅἆἇὰάάᾀᾁᾂᾃᾄᾅᾆᾇᾰᾱᾲᾳᾴᾶᾷἈἉἌἍἎἏΆΑ', 'ε' => 'ἐἑἒἓἔἕὲέέἘἙἜἝΈΕ',
            'η' => 'ἠἡἢἣἤἥἦἧὴήήᾐᾑᾒᾓᾔᾕᾖᾗῂῃῄῆῇἨἩἬἭἮἯΉΗ', 'ι' => 'ἰἱἲἳἴἵἶἷὶίίῐῑῒΐῖῗϊΐἸἹἼἽἾΊΙ',
            'ο' => 'ὀὁὂὃὄὅὸόόὈὉὌὍΌΟ', 'υ' => 'ὐὑὒὓὔὕὖὗὺύύῠῡῢΰῦῧϋΰὙὝὟΎΥ',
            'ω' => 'ὠὡὢὣὤὥὦὧὼώώᾠᾡᾢᾣᾤᾥᾦᾧῲῳῴῶῷὨὩὬὭὮὯΏΩ', 'ρ' => 'ῤῥῬΡ',
            'a' => 'āáàâ', 'e' => 'ēḗḕéèê', 'i' => 'īíìî', 'o' => 'ōṓṑóòô', 'u' => 'ūúùû', 'y' => 'ȳýŷ',
            'β' => 'Β', 'γ' => 'Γ', 'δ' => 'Δ', 'ζ' => 'Ζ', 'θ' => 'Θ', 'κ' => 'Κ', 'λ' => 'Λ', 'μ' => 'Μ',
            'ν' => 'Ν', 'ξ' => 'Ξ', 'π' => 'Π', 'σ' => 'Σ', 'τ' => 'Τ', 'φ' => 'Φ', 'χ' => 'Χ', 'ψ' => 'Ψ',
        ] as $to => $from) foreach (preg_split('//u', $from, -1, PREG_SPLIT_NO_EMPTY) as $c) $map[$c] = $to;
    }
    return strtolower(strtr($s, $map));
}
// Für die Wortsuche: zusätzlich ohne hebräische Punkte und ohne Trennzeichen der Umschrift
function wordKey(string $s): string { return preg_replace('/[\x{0591}-\x{05C7}.\'’ʼʻʾʿ\-]/u', '', fold($s)); }
// "Joh 3,16", "1. Kor 13" -> [Buch, Kapitel, Vers|null]
function reference(string $q): ?array {
    if (!preg_match('/^\s*([1-5]?)\.?\s*(\p{L}{2,})\.?\s*(\d{1,3})(?:\s*[,:]\s*(\d{1,3}))?\s*$/u', $q, $m)) return null;
    $k = $m[1] . fold($m[2]);
    $books = allBooks();
    $norm = fn($b) => fold(str_replace(['.', ' ', 'Ä', 'Ö'], ['', '', 'ä', 'ö'], $b['name_de']));
    $hit = array_values(array_filter($books, fn($b) => $b['code'] === $k))[0]
        ?? array_values(array_filter($books, fn($b) => str_starts_with($norm($b), $k)))[0] ?? null;
    $ch = (int)$m[3];
    $v = isset($m[4]) ? (int)$m[4] : null;
    if (!$hit || $ch < 1 || $ch > $hit['chapters']) return null;
    if ($v !== null && !rows('SELECT 1 FROM verse_texts WHERE book_id=? AND chapter=? AND verse=? UNION SELECT 1 FROM verses WHERE book_id=? AND chapter=? AND verse=?', [$hit['id'], $ch, $v, $hit['id'], $ch, $v], dbFor($hit['id']))) return null;
    return [$hit['code'], $ch, $v];
}
function search(string $q, int $page): array {
    if ($ref = reference($q)) return ['go' => $ref[0] . '/' . $ref[1] . ($ref[2] === null ? '' : '/' . $ref[2])];
    if (preg_match('/^([GgHh])(\d{1,4})([A-Za-z]?)$/', $q, $m)) {
        $s = sprintf('%s%04d', strtoupper($m[1]), $m[2]) . strtoupper($m[3]);
        $sql = 'SELECT strong, lemma, translit, gloss_de, gloss_en FROM lexicon WHERE strong=? OR strong LIKE ?';
        $hits = $s[0] === 'H' ? array_values(array_column(otRows($sql, [$s, $s . '_']), null, 'strong')) : rows($sql, [$s, $s . '_']);
        return count($hits) === 1 ? ['go' => 'wort/' . $hits[0]['strong']] : ['words' => $hits, 'verses' => [], 'total' => 0];
    }
    $k = wordKey($q);
    $words = [];
    $sql = 'SELECT strong, lemma, translit, gloss_de, gloss_en FROM lexicon';
    $lexicon = array_column(array_merge(rows($sql), otRows($sql)), null, 'strong');
    foreach ($k === '' ? [] : $lexicon as $w) {
        $l = wordKey($w['lemma']); $t = wordKey($w['translit']);
        if (str_starts_with($l, $k) || str_starts_with($t, $k)) $words[] = $w + ['rank' => $l === $k || $t === $k ? 0 : 1];
    }
    usort($words, fn($a, $b) => [$a['rank'], $a['strong']] <=> [$b['rank'], $b['strong']]);
    $verses = [];
    if (!preg_match('/[\p{Greek}\p{Hebrew}]/u', $q)) {
        $re = '/' . preg_quote($q, '/') . '/iu';
        foreach ([...OT_DBS, 'bible'] as $db) foreach (rows('SELECT b.code book, b.name_de name, t.chapter, t.verse, t.text FROM verse_texts t JOIN books b ON b.id=t.book_id WHERE t.translation_id=1 ORDER BY b.sort, t.chapter, t.verse', [], $db) as $v)
            if (preg_match($re, $v['text'])) $verses[] = $v;
    }
    return ['words' => array_slice($words, 0, 12), 'verses' => array_slice($verses, ($page - 1) * 30, 30), 'total' => count($verses)];
}
