<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path)) return false;
// Adresse, unter der die App liegt, z. B. "/" oder "/Urtext/"
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
if (!str_starts_with($path, $base . '/public')) $base = preg_replace('~/public$~', '', $base);
$base = htmlspecialchars($base . '/');
?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<base href="<?= $base ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#F2F2F7">
<title>Urtext</title>
<link rel="manifest" href="manifest.json">
<link rel="apple-touch-icon" href="assets/icon-192.png">
<script>const t=localStorage.getItem('theme');if(t&&t!=='system')document.documentElement.dataset.theme=t</script>
<link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>">
</head>
<body>
<header>
  <button class="glass icon" id="back" aria-label="Zurück"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4l-8 8 8 8"/></svg></button>
  <button class="glass" id="title">Johannes</button>
  <button class="glass icon" id="look" aria-label="Darstellung">Aa</button>
</header>
<main id="main" aria-live="polite"></main>
<nav class="glass" aria-label="Bereiche">
  <button data-tab="lesen">Lesen</button><button data-tab="studieren">Studieren</button><button data-tab="gemerkt">Gemerkt</button><button data-tab="suche">Suchen</button>
</nav>
<dialog id="sheet" class="glass"></dialog>
<script type="module" src="assets/app.js?v=<?= filemtime(__DIR__ . '/assets/app.js') ?>"></script>
</body>
</html>
