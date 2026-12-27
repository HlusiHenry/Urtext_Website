<?php
declare(strict_types=1);

/** Deutsche Beschreibung eines griechischen Grammatik-Codes (TAGNT). null = unbekannt. */
function morph_greek(string $code): ?string {
    $case = ['N'=>'Nominativ','G'=>'Genitiv','D'=>'Dativ','A'=>'Akkusativ','V'=>'Vokativ'];
    $num = ['S'=>'Einzahl','P'=>'Mehrzahl'];
    $gen = ['M'=>'männlich','F'=>'weiblich','N'=>'sächlich'];
    $p = explode('-', $code);
    $plain = ['PREP'=>'Präposition','CONJ'=>'Bindewort','ADV'=>'Adverb','PRT'=>'Partikel','INJ'=>'Ausruf','COND'=>'Bedingungswort','HEB'=>'Hebräisches Wort','ARAM'=>'Aramäisches Wort'];
    if (isset($plain[$p[0]])) return $plain[$p[0]] . (($p[1] ?? '') === 'N' ? ' (Verneinung)' : '');
    if ($p[0] === 'V') {
        if (!preg_match('/^(2?)([PIFARL])([AMPEDONQX])([ISOMNPR])$/', $p[1] ?? '', $m)) return null;
        $t = ['P'=>'Präsens','I'=>'Imperfekt','F'=>'Futur','A'=>'Aorist','R'=>'Perfekt','L'=>'Plusquamperfekt'];
        $v = ['A'=>'Aktiv','M'=>'Medium','P'=>'Passiv','E'=>'Medium oder Passiv','D'=>'Medium mit aktiver Bedeutung','O'=>'Passiv mit aktiver Bedeutung','N'=>'Medium/Passiv mit aktiver Bedeutung','Q'=>'Aktiv mit passiver Form','X'=>'ohne Genus Verbi'];
        $md = ['I'=>'Indikativ','S'=>'Konjunktiv','O'=>'Optativ','M'=>'Imperativ','N'=>'Infinitiv','P'=>'Partizip','R'=>'Partizip mit Befehlssinn'];
        $out = ['Verb', ($m[1] ? '2. ' : '') . $t[$m[2]], $v[$m[3]], $md[$m[4]]];
        $r = $p[2] ?? '';
        if (preg_match('/^([123])([SP])$/', $r, $x)) $out[] = "$x[1]. Person {$num[$x[2]]}";
        elseif (preg_match('/^([NGDAV])([SP])([MFN])$/', $r, $x)) array_push($out, $case[$x[1]], $num[$x[2]], $gen[$x[3]]);
        elseif ($r !== '') return null;
        return implode(' · ', $out);
    }
    $type = ['N'=>'Nomen','A'=>'Adjektiv','T'=>'Artikel','P'=>'Personalpronomen','R'=>'Relativpronomen','C'=>'wechselseitiges Pronomen','D'=>'Demonstrativpronomen','K'=>'Bezugspronomen','I'=>'Fragepronomen','X'=>'unbestimmtes Pronomen','Q'=>'Frage- oder Bezugspronomen','F'=>'Reflexivpronomen','S'=>'Possessivpronomen'];
    if (!isset($type[$p[0]])) return null;
    $out = [$type[$p[0]]];
    $f = $p[1] ?? '';
    $fixed = ['PRI'=>'Eigenname (unveränderlich)','LI'=>'Buchstabe','OI'=>'unveränderlich','NUI'=>'Zahlwort'];
    if (isset($fixed[$f])) $out[] = $fixed[$f];
    elseif ($p[0] === 'S' && preg_match('/^([123])([SP])([NGDAV])([SP])([MFN])$/', $f, $x)) {
        array_push($out, "$x[1]. Person, Besitzer in der {$num[$x[2]]}", $case[$x[3]], $num[$x[4]], $gen[$x[5]]);
    } elseif (preg_match('/^([123])?([NGDAV])([SP])([MFN])?$/', $f, $x)) {
        if ($x[1] !== '') $out[] = "$x[1]. Person";
        array_push($out, $case[$x[2]], $num[$x[3]]);
        if (!empty($x[4])) $out[] = $gen[$x[4]];
    } else return null;
    $extra = ['T'=>'Titel','P'=>'Person','L'=>'Ortsname','LG'=>'Herkunftsbezeichnung','PG'=>'Volksbezeichnung','C'=>'Steigerungsform','S'=>'Höchstform','N'=>'Verneinung','K'=>'zusammengezogene Form','I'=>'fragend','ATT'=>'attische Form','ABB'=>'Abkürzung','HEB'=>'aus dem Hebräischen','ARAM'=>'aus dem Aramäischen','LI'=>'Buchstabe'];
    if (isset($p[2])) { if (!isset($extra[$p[2]])) return null; $out[] = $extra[$p[2]]; }
    return implode(' · ', $out);
}

function morph_de(string $code): ?string {
    if (str_starts_with($code, 'ARC:')) {
        // Aramäisch (Daniel, Esra): andere Stammnamen als im Hebräischen
        $de = morph_hebrew('H' . substr($code, 4));
        return $de === null ? null : 'Aramäisch · ' . str_replace(['Qal', 'Piel', 'Hifil', 'Nifal', 'Pual', 'Hofal', 'Hitpael'], ['Peal', 'Pael', 'Hafel', 'seltener Stamm', 'seltener Stamm', 'seltener Stamm', 'seltener Stamm'], $de);
    }
    return str_starts_with($code, 'H') && preg_match('/^H[A-Zc]/', $code) ? morph_hebrew($code) : morph_greek($code);
}
// Hebräisch: Hauptwort, danach mit + die Vor- und Nachsilben (Aufbau nach TEHMC)
function morph_hebrew(string $code): ?string {
    $parts = explode('+', substr($code, 1));
    $main = hebrew_part(array_shift($parts));
    $extra = array_map(fn($p) => explode(' · ', hebrew_part($p) ?? $p)[0], $parts);
    return $main === null ? null : $main . ($extra ? ' · mit ' . implode(', ', $extra) : '');
}
function hebrew_part(string $p): ?string {
    if ($p === '') return null;
    $g = ['m' => 'männlich', 'f' => 'weiblich', 'b' => 'beide Geschlechter', 'c' => 'gemeinsam'];
    $n = ['s' => 'Einzahl', 'p' => 'Mehrzahl', 'd' => 'Zweizahl'];
    $z = ['a' => 'absolut', 'c' => 'verbunden', 'd' => 'bestimmt'];
    $png = fn($x) => isset($x[0]) ? trim((ctype_digit($x[0]) ? $x[0] . '. Person ' : '') . ($g[$x[1] ?? ''] ?? '') . ' ' . ($n[$x[2] ?? ''] ?? '')) : '';
    $t = $p[0]; $sub = $p[1] ?? '';
    if ($t === 'V') {
        $stem = ['q' => 'Qal', 'N' => 'Nifal', 'p' => 'Piel', 'P' => 'Pual', 'h' => 'Hifil', 'H' => 'Hofal', 't' => 'Hitpael'][$sub] ?? 'seltener Stamm';
        $f = $p[2] ?? '';
        $form = ['p' => 'Perfekt', 'q' => 'Perfekt mit „und“', 'i' => 'Imperfekt', 'w' => 'Erzählform', 'u' => 'Imperfekt mit „und“', 'h' => 'Kohortativ', 'j' => 'Jussiv', 'v' => 'Imperativ', 'r' => 'Partizip aktiv', 's' => 'Partizip passiv', 'a' => 'Infinitiv absolut', 'c' => 'Infinitiv verbunden'][$f] ?? null;
        if ($form === null) return null;
        $r = substr($p, 3);
        $rest = $f === 'r' || $f === 's' ? [$g[$r[0] ?? ''] ?? '', $n[$r[1] ?? ''] ?? '', $z[$r[2] ?? ''] ?? ''] : [$png($r)];
        return implode(' · ', array_filter(['Verb', $stem, $form, ...$rest]));
    }
    if ($t === 'N' || $t === 'A') {
        $kind = $t === 'A' ? 'Eigenschaftswort' : (['p' => 'Eigenname', 'g' => 'Volksname'][$sub] ?? 'Nomen');
        if ($t === 'A' && ($sub === 'c' || $sub === 'o')) $kind = 'Zahlwort';
        return implode(' · ', array_filter([$kind, $g[$p[2] ?? ''] ?? '', $n[$p[3] ?? ''] ?? '', $z[$p[4] ?? ''] ?? '']));
    }
    if ($t === 'P' || $t === 'S') return trim(($t === 'P' ? 'Fürwort' : 'Endung') . ' · ' . $png(substr($p, 2)), ' ·');
    if ($t === 'T') return ['a' => 'Partikel', 'd' => 'Artikel', 'e' => 'Aufforderungspartikel', 'i' => 'Fragepartikel', 'j' => 'Ausruf', 'm' => 'Zeigepartikel', 'n' => 'Verneinung', 'o' => 'Objektzeichen', 'r' => 'Relativpartikel'][$sub] ?? 'Partikel';
    return ['C' => 'Bindewort', 'c' => 'Bindewort', 'D' => 'Adverb', 'R' => 'Verhältniswort'][$t] ?? null;
}
