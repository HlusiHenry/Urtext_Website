<?php
// Phase 0: einmal aufrufen, Ergebnis notieren, dann Datei vom Server löschen.
header('Content-Type: text/plain; charset=utf-8');
echo 'PHP ', PHP_VERSION, (PHP_VERSION_ID >= 80100 ? " OK\n" : " zu alt (mind. 8.1)\n");
foreach (['pdo_sqlite', 'dom', 'json'] as $e) echo "$e: ", extension_loaded($e) ? 'OK' : 'FEHLT', "\n";
try {
    (new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]))->exec('CREATE VIRTUAL TABLE t USING fts5(x)');
    echo "FTS5: OK\n";
} catch (Throwable $e) { echo "FTS5: FEHLT\n"; }
echo 'upload_max_filesize: ', ini_get('upload_max_filesize'), "\n";
$f = __DIR__ . '/../data/bible.sqlite';
echo 'Datenbank: ', is_readable($f) ? 'OK (' . round(filesize($f) / 1048576, 1) . ' MB)' : 'nicht gefunden', "\n";
