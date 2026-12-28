const $ = s => document.querySelector(s);
const main = $('#main'), sheet = $('#sheet');
const el = (tag, props = {}, ...kids) => { const e = Object.assign(document.createElement(tag), props); e.append(...kids.filter(k => k != null)); return e; };
const api = async q => { const r = await fetch('api.php?' + new URLSearchParams(q)); const d = await r.json(); if (!r.ok) throw new Error(d.error); return d; };
const go = url => { history.pushState(null, '', url); render(); };
const base = new URL(document.baseURI).pathname;
const where = () => { const m = location.pathname.slice(base.length).match(/^([0-9a-z]+)\/(\d+)(?:\/(\d+))?\/?$/); const book = books.find(b => b.code === m?.[1]) ?? books.find(b => b.code === 'joh'); return { book, ch: m ? +m[2] : 3, v: m?.[3] }; };
let books = [];
const load = (k, d) => { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch { return d; } };
const save = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} };
const TR = { lut1912: 'Luther 1912', elb1905: 'Elberfelder 1905', menge: 'Menge 1939', textbibel: 'Textbibel 1906' };
const tr = () => TR[load('tr')] ? load('tr') : 'lut1912';
const path = () => location.pathname.slice(base.length);
const isBook = () => /^[0-9a-z]+\/\d/.test(path());
const trSelect = () => el('select', { ariaLabel: 'Übersetzung', onchange: e => { save('tr', e.target.value); render(); } }, ...Object.entries(TR).map(([value, n]) => el('option', { value, textContent: n, selected: value === tr() })));
const bookmark = (item, key = 'verses', what = 'Vers') => {
  const has = () => load(key, []).some(x => x.url === item.url);
  const b = el('button', { className: 'icon mark', innerHTML: icon('M7 4h10v16l-5-4-5 4z'), onclick: () => { save(key, has() ? load(key, []).filter(x => x.url !== item.url) : [...load(key, []), item]); label(); } });
  const label = () => { b.ariaLabel = has() ? `${what} nicht mehr merken` : `${what} merken`; b.setAttribute('aria-pressed', has()); };
  label();
  return b;
};
const lang = strong => strong[0] === 'H' ? 'he' : 'el';
// Sprache der Wortbedeutungen: Deutsch (KI) oder Englisch (Wörterbuch)
const en = () => load('meaning') === 'en';
const gloss = w => (en() ? w.gloss_en : w.gloss_de) || '';
const wordItem = (strong, lemma, w) => ({ url: `wort/${strong}`, name: lemma, note: w?.gloss_de ?? '', noteEn: w?.gloss_en ?? '' });
// Wörterbuchtext gliedern ("__1." und "__(a)" sind Gliederungszeichen der Quelle)
const layout = t => t.replace(/[ \n]*__(\()/g, '\n    $1').replace(/[ \n]*__/g, '\n').replace(/\n[ ]+(?=\d|[IV]+\.)/g, '\n').trim();
// Englische Angaben: Wörterbuch und Wörter mit derselben Grundbedeutung
const english = d => [
  d.similar?.length ? el('p', { textContent: 'Wörter mit derselben englischen Grundbedeutung:' }) : null,
  d.similar?.length ? el('div', { className: 'grid' }, ...d.similar.map(s => el('button', { onclick: () => go(`wort/${s.strong}`) }, el('span', { className: 'gr', lang: lang(s.strong), textContent: s.lemma }), ' ', s.translit))) : null,
  el('p', { className: 'def', lang: 'en', textContent: d.lexicon?.def_en ? layout(d.lexicon.def_en) : 'Kein Eintrag.' })];
const link = x => el('button', { textContent: x.name, onclick: () => go(x.url) });

function grouped(buttons) {
  const head = old => el('h3', { className: 'testament', textContent: old ? 'Altes Testament' : 'Neues Testament' });
  return buttons.flatMap((b, i) => !i || (books[i].id > 100) !== (books[i - 1].id > 100) ? [head(books[i].id > 100), b] : [b]);
}

function home() {
  const last = load('last');
  main.replaceChildren(el('h1', { textContent: 'Urtext' }),
    last ? el('div', { className: 'grid' }, link({ name: `Weiterlesen: ${last.name}`, url: last.url })) : '',
    el('div', { className: 'grid' }, ...grouped(books.map(b => el('button', { textContent: b.name_de, onclick: e => { e.stopPropagation(); chooseChapter(b); } })))),
    el('p', {}, link({ name: 'Quellen und Lizenzen', url: 'quellen' })));
}

function sources() {
  const a = (textContent, href) => el('a', { textContent, href, target: '_blank', rel: 'noopener' });
  const part = (title, ...kids) => [el('h3', { textContent: title }), el('p', {}, ...kids)];
  main.replaceChildren(el('h1', { textContent: 'Quellen' }),
    ...part('Urtext und Wörterbücher', 'Daten von ', a('STEPBible.org', 'https://github.com/STEPBible/STEPBible-Data'), ', Lizenz ', a('CC BY 4.0', 'https://creativecommons.org/licenses/by/4.0/'), '. Neues Testament: TAGNT und TBESG. 1.–5. Mose: TAHOT. Josua bis Maleachi: TOTHT (Vorgänger von TAHOT). Hebräisches Wörterbuch: TBESH.'),
    ...part('Änderungen an diesen Daten', 'Neues Testament: nur Wörter nach Nestle-Aland (NA27/28). Altes Testament: ohne Zusätze der griechischen Übersetzung (LXX) und ohne Wörter, die im Codex Leningradensis fehlen. Formatierungen wurden aus den Wörterbuchtexten entfernt, die Daten in ein eigenes Format übertragen und deutsche Grundbedeutungen ergänzt.'),
    ...part('Luther 1912', 'Gemeinfrei. Textdatei von ', a('open-bibles', 'https://github.com/seven1m/open-bibles'), '.'),
    ...part('Elberfelder 1905, Menge 1939, Textbibel 1906', 'Textdateien von ', a('bible_databases', 'https://github.com/scrollmapper/bible_databases'), ', dort als gemeinfrei („Public Domain“) angegeben.'),
    ...part('Querverweise', a('OpenBible.info', 'https://www.openbible.info/labs/cross-references/'), ', Lizenz ', a('CC BY 4.0', 'https://creativecommons.org/licenses/by/4.0/'), '. Gezeigt werden je Vers höchstens 15, nach Stimmen sortiert, an die hebräische Verszählung angepasst.'),
    ...part('Schriften', 'Literata, Gentium Plus und Noto Serif Hebrew, SIL Open Font License.'),
    ...part('Versnummern', 'Im Alten Testament folgt die Zählung dem hebräischen Text. Die Übersetzungen wurden daran angepasst, an einzelnen Stellen kann die Zuordnung abweichen.'),
    ...part('Künstliche Intelligenz', 'Die deutschen Grundbedeutungen sind mit KI übersetzt und ungeprüft. Sie nennen die Grundbedeutung eines Wortes, nicht die Übersetzung an dieser Stelle. Die Wörterbuchtexte sind noch englisch.'));
}

function saved() {
  const part = (title, key) => [el('h3', { textContent: title }), ...load(key, []).map(x => el('p', {}, link(x), ' ', (en() && x.noteEn) || x.note))];
  const empty = !load('verses', []).length && !load('words', []).length && !Object.keys(load('marks', {})).length;
  main.replaceChildren(el('h1', { textContent: 'Gemerkt' }), ...(empty ? [el('p', { textContent: 'Noch nichts gemerkt. Im Vers-Studium und im Wort-Fenster gibt es dafür einen Knopf.' })] : [...part('Verse', 'verses'), ...part('Wörter', 'words')]));
  savedMarks();
}
let turn = 0;
let stepWord = null, start = null, pull = 0;
const icon = path => `<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${path}"/></svg>`;
const LEFT = 'M15 4l-8 8 8 8', RIGHT = 'M9 4l8 8-8 8', CLOSE = 'M6 6l12 12M18 6L6 18';
sheet.tabIndex = -1;

async function render() {
  const mine = ++turn, { book, ch, v } = where();
  sheet.close();
  const [page, id] = path().split('/');
  $('header').classList.toggle('home', !page);
  for (const a of document.querySelectorAll('nav button')) a.toggleAttribute('aria-current', a.dataset.tab === (page === 'suche' || page === 'gemerkt' ? page : isBook() ? (v ? 'studieren' : 'lesen') : ''));
  if (page === 'quellen') {
    $('#back').hidden = false;
    $('#title').textContent = 'Bücher';
    sources();
    return scrollTo(0, 0);
  }
  if (!page || page === 'gemerkt') {
    $('#back').hidden = !page;
    $('#title').textContent = 'Bücher';
    page ? saved() : home();
    return scrollTo(0, 0);
  }
  if (page === 'suche' || page === 'wort') {
    $('#back').hidden = false;
    $('#title').textContent = 'Bücher';
    try { await (page === 'suche' ? searchPage(mine) : wordPage(mine, id)); }
    catch (e) { if (mine === turn) main.replaceChildren(el('h1', { textContent: 'Nicht gefunden' }), el('p', { textContent: e.message })); }
    return;
  }
  if (isBook() && book.code !== page) {
    $('#back').hidden = false;
    $('#title').textContent = 'Bücher';
    main.replaceChildren(el('h1', { textContent: 'Buch nicht gefunden' }), el('p', {}, link({ name: 'Zur Buchübersicht', url: './' })));
    return scrollTo(0, 0);
  }
  $('#back').hidden = !v && ch === 1;
  $('#title').textContent = v ? `${book.name_de} ${ch},${v}` : `${book.name_de} ${ch}`;
  try {
    const data = await api(v ? { r: 'verse', book: book.code, ch, v, tr: tr() } : { r: 'chapter', book: book.code, ch, tr: tr() });
    if (mine !== turn) return;
    const name = v ? `${book.name_de} ${ch},${v}` : `${book.name_de} ${ch}`;
    save('last', { name, url: path() });
    if (v) save('study', path());
    if (mine !== turn) return;
    v ? study(data) : read(book, ch, data);
  } catch (e) { if (mine === turn) main.replaceChildren(el('p', { textContent: e.message.startsWith('Ungültiger Wert') ? (v ? 'Vers nicht gefunden' : 'Kapitel nicht gefunden') : 'Konnte nicht laden: ' + e.message })); }
  scrollTo(0, 0);
}

function read(book, ch, verses) {
  const text = el('p', { className: 'read' });
  for (const x of verses) {
    const s = el('span', { tabIndex: 0 }, el('sup', { textContent: x.verse }), x.text);
    s.setAttribute('role', 'link');
    s.onclick = () => go(`${book.code}/${ch}/${x.verse}`);
    s.onkeydown = e => { if (e.key === 'Enter') s.click(); };
    marked(s, `${book.code}/${ch}/${x.verse}`, `${book.name_de} ${ch},${x.verse}`);
    text.append(s, ' ');
  }
  const nav = el('div', { className: 'grid' });
  if (ch > 1) nav.append(el('button', { textContent: 'Kapitel ' + (ch - 1), onclick: () => go(`${book.code}/${ch - 1}`) }));
  if (ch < book.chapters) nav.append(el('button', { textContent: 'Kapitel ' + (ch + 1), onclick: () => go(`${book.code}/${ch + 1}`) }));
  main.replaceChildren(el('h1', { textContent: `${book.name_de} ${ch}` }), trSelect(), text, nav, offlineButton(book) ?? '');
}

// Schalter im Vers-Studium; die Wahl bleibt gespeichert
function switches(grid) {
  const state = { translit: true, gloss: true, pos: true, discover: false, ...load('view', {}) };
  const apply = () => { for (const k in state) grid.classList.toggle(k === 'discover' ? 'discover' : 'no-' + k, k === 'discover' ? state[k] : !state[k]); };
  apply();
  const tray = el('div', { className: 'tray' }, ...[['translit', 'Umschrift'], ['gloss', 'Bedeutung'], ['pos', 'Wortart'], ['discover', 'Entdecken']].map(([k, n]) => {
    const b = el('button', { textContent: n, onclick: () => {
      state[k] = !state[k];
      b.setAttribute('aria-pressed', state[k]);
      for (const t of grid.children) t.classList.remove('shown');
      save('view', state);
      apply();
    } });
    b.setAttribute('aria-pressed', state[k]);
    return b;
  }));
  const more = el('button', { className: 'icon quiet', ariaLabel: 'Ansicht anpassen', innerHTML: icon('M4 7h16M4 17h16M9 4v6M15 14v6'), onclick: () => more.setAttribute('aria-expanded', tray.classList.toggle('out')) });
  more.setAttribute('aria-expanded', 'false');
  return el('div', { className: 'viewbar' }, more, tray);
}

function study({ text, words }) {
  const grid = el('div', { className: 'grid' });
  const select = i => {
    [...grid.children].forEach((x, n) => x.setAttribute('aria-pressed', n === i));
    grid.children[i].classList.add('shown');
    panel(words[i]);
    const step = (d, label, sign) => el('button', { className: 'icon', innerHTML: icon(sign), ariaLabel: label, disabled: !words[i + d], onclick: () => { select(i + d); sheet.querySelector(`[aria-label="${label}"]:enabled`)?.focus(); } });
    sheet.firstChild.replaceWith(el('div', { className: 'steps' }, step(-1, 'Vorheriges Wort', LEFT), el('span', { className: 'muted', textContent: `Wort ${i + 1} von ${words.length}` }), step(1, 'Nächstes Wort', RIGHT), el('button', { className: 'icon', innerHTML: icon(CLOSE), ariaLabel: 'Schließen', onclick: () => sheet.close() })));
    sheet.scrollTop = 0;
    stepWord = d => words[i + d] && select(i + d);
  };
  for (const [i, w] of words.entries()) {
    const b = el('button', { className: 'tile' },
      el('span', { className: 'gr', lang: lang(w.strong), textContent: w.surface }),
      el('small', { className: 'translit', textContent: w.translit }),
      el('span', { className: 'gloss', textContent: gloss(w) || '–' }),
      el('small', { className: 'pos', textContent: w.grammar.split(' · ')[0] }));
    b.setAttribute('aria-pressed', 'false');
    b.onclick = () => grid.classList.contains('discover') && !grid.classList.contains('no-gloss') && !b.classList.contains('shown') && !sheet.open ? b.classList.add('shown') : select(i);
    grid.append(b);
  }
  const url = path(), here = where();
  main.replaceChildren(el('div', { className: 'bar' }, trSelect(), bookmark({ url, name: `${here.book.name_de} ${here.ch},${here.v}`, note: '' })), el('p', { className: 'verse', textContent: text ?? 'Dieser Vers fehlt in der Übersetzung.' }), words.length ? switches(grid) : '', grid,
    el('p', { className: 'muted', textContent: words.length ? (en() ? 'Englische Grundbedeutungen aus dem Wörterbuch von STEPBible.org.' : 'Deutsche Grundbedeutungen sind KI-übersetzt und ungeprüft.') : 'Dieser Vers steht nicht im Text nach Nestle-Aland.' }));
  verseTools(url, `${here.book.name_de} ${here.ch},${here.v}`);
}

async function panel(w) {
  const info = el('div'), dictionary = el('div');
  sheet.replaceChildren(
    el('div'),
    el('div', { className: 'bar' }, el('div', {}, el('span', { className: 'big', lang: lang(w.strong), textContent: w.surface }), ' ', el('span', { className: 'muted', textContent: w.translit })), bookmark(wordItem(w.strong, w.lemma, w), 'words', 'Wort')),
    el('h3', en() ? { lang: 'en' } : {}, gloss(w) || 'Noch nicht übersetzt', !en() && w.gloss_de ? el('span', { className: 'badge', title: 'KI-übersetzt, ungeprüft', textContent: 'KI' }) : null),
    en() && w.here_en ? el('p', {}, 'An dieser Stelle: ', el('span', { lang: 'en', textContent: w.here_en.replaceAll('/ ', ' ') })) : '',
    el('div', { className: 'chips' }, ...w.grammar.split(' · ').map(t => el('span', { textContent: t }))),
    dictionary,
    el('details', { className: 'more' }, el('summary', { textContent: 'Mehr anzeigen' }), info));
  info.before(wordTools(w.strong, w.surface, w.translit, gloss(w)));
  sheet.show();
  sheet.focus();
  try {
    const d = await api({ r: 'word', strong: w.strong });
    // Auf Englisch steht das Wörterbuch direkt im Fenster, nicht erst unter „Mehr anzeigen“
    if (en()) dictionary.append(...english(d).filter(Boolean));
    info.append(
      el('p', {}, 'Grundform: ', el('span', { className: 'gr', lang: lang(w.strong), textContent: w.lemma })),
      el('p', { textContent: `${d.count}-mal ${lang(w.strong) === 'he' ? 'im Alten Testament' : 'im Neuen Testament'}` }),
      el('p', { textContent: 'Erste Stellen:' }),
      el('div', { className: 'grid' }, ...d.refs.slice(0, 20).map(r => el('button', { textContent: `${r.name} ${r.chapter},${r.verse}`, onclick: () => go(`${r.book}/${r.chapter}/${r.verse}`) }))),
      el('button', { textContent: 'Alles zu diesem Wort', onclick: () => go(`wort/${w.strong}`) }),
      ...(en() ? [] : [el('details', {}, el('summary', { textContent: 'Lexikon (nur auf Englisch)' }), el('p', { className: 'def', lang: 'en', textContent: d.lexicon?.def_en ?? 'Kein Eintrag.' }))]),
      el('p', { className: 'muted', textContent: `Strong ${w.strong}. Daten: STEPBible.org, CC BY 4.0` }));
  } catch (e) { info.append(el('p', { textContent: e.message })); }
}

const refButton = r => el('button', { textContent: `${r.name} ${r.chapter},${r.verse}`, onclick: () => go(`${r.book}/${r.chapter}/${r.verse}`) });
const pager = (n, size, total, url) => el('div', { className: 'grid' },
  n > 1 ? el('button', { textContent: 'Zurückblättern', onclick: () => go(url(n - 1)) }) : null,
  n * size < total ? el('button', { textContent: 'Weiter', onclick: () => go(url(n + 1)) }) : null);
const pageNo = () => Math.max(1, parseInt(new URLSearchParams(location.search).get('page')) || 1);

async function searchPage(mine) {
  const q = new URLSearchParams(location.search).get('q') ?? '', n = pageNo();
  const input = el('input', { type: 'search', value: q, ariaLabel: 'Suchen', enterKeyHint: 'search' });
  const out = el('div');
  input.onkeydown = e => { if (e.key === 'Enter') go('suche?' + new URLSearchParams({ q: input.value.trim() })); };
  main.replaceChildren(el('h1', { textContent: 'Suche' }), input, out);
  if (!q) return input.focus();
  const d = await api({ r: 'search', q, page: n });
  if (mine !== turn) return;
  if (d.go) { history.replaceState(null, '', d.go); return render(); }
  if (d.words.length) out.append(el('h3', { textContent: 'Wörter im Urtext' }), el('div', { className: 'grid' }, ...d.words.map(w =>
    el('button', { className: 'tile', onclick: () => go(`wort/${w.strong}`) }, el('span', { className: 'gr', lang: lang(w.strong), textContent: w.lemma }), el('small', { textContent: w.translit }), el('span', { textContent: gloss(w) || '–' })))));
  if (d.total) out.append(el('h3', { textContent: `${d.total} ${d.total === 1 ? 'Vers' : 'Verse'} in Luther 1912` }),
    ...d.verses.map(v => el('p', {}, refButton(v), ' ', v.text)), pager(n, 30, d.total, p => 'suche?' + new URLSearchParams({ q, page: p })));
  if (!d.words.length && !d.total) out.append(el('p', { textContent: 'Keine Treffer. Versuche eine Stelle, ein deutsches Wort, die Umschrift oder eine Strong-Nummer.' }));
}

async function wordPage(mine, strong) {
  const n = pageNo(), d = await api({ r: 'word', strong, page: n });
  if (mine !== turn) return;
  const x = d.lexicon ?? {};
  main.replaceChildren(
    el('div', { className: 'bar' }, el('h1', { className: 'gr', lang: lang(strong), textContent: x.lemma ?? strong }), bookmark(wordItem(strong, x.lemma ?? strong, x), 'words', 'Wort')),
    el('p', { className: 'muted', textContent: x.translit ?? '' }),
    wordTools(strong, x.lemma ?? strong, x.translit ?? '', gloss(x)),
    el('h3', { textContent: en() ? x.gloss_en || '–' : x.gloss_de ? `${x.gloss_de} (KI-übersetzt, ungeprüft)` : 'Noch nicht übersetzt' }),
    el('p', { textContent: `${d.count}-mal ${lang(strong) === 'he' ? 'im Alten Testament' : 'im Neuen Testament'}` }),
    ...(en() ? english(d).filter(Boolean) : [el('details', {}, el('summary', { textContent: 'Lexikon (nur auf Englisch)' }), el('p', { className: 'def', lang: 'en', textContent: x.def_en ?? 'Kein Eintrag.' }))]),
    el('h3', { textContent: 'Stellen' }),
    el('div', { className: 'grid' }, ...d.refs.map(refButton)),
    // Seiten zählen Verse, nicht Vorkommen: volle Seite heißt, es kann weitergehen
    pager(n, 50, d.refs.length === 50 ? n * 50 + 1 : 0, p => `wort/${strong}?page=${p}`),
    el('p', { className: 'muted', textContent: `Strong ${strong}. Daten: STEPBible.org, CC BY 4.0` }));
  scrollTo(0, 0);
}

function open(title, buttons, current) {
  stepWord = null;
  buttons[current]?.setAttribute('aria-current', 'true');
  sheet.replaceChildren(el('div', { className: 'head' }, el('h3', { textContent: title }), el('button', { textContent: 'Fertig', onclick: () => sheet.close() })), el('div', { className: 'grid' }, ...buttons));
  sheet.scrollTop = 0;
  sheet.show();
  (buttons[current] ?? sheet).focus();
}
function theme(t) {
  if (t === 'system') delete document.documentElement.dataset.theme; else document.documentElement.dataset.theme = t;
  localStorage.setItem('theme', t);
  barColor();
}
function barColor() { $('meta[name=theme-color]').content = getComputedStyle(document.body).backgroundColor; }
const themes = [['system', 'System'], ['light', 'Hell'], ['dark', 'Dunkel'], ['oled', 'OLED']];
const mark = button => { for (const b of button.parentNode.children) b.toggleAttribute('aria-current', b === button); };
$('#look').onclick = () => {
  open('Darstellung', themes.map(([k, n]) => el('button', { textContent: n, onclick: e => { theme(k); mark(e.target); } })), themes.findIndex(([k]) => k === (localStorage.getItem('theme') || 'system')));
  const before = en();
  const choice = el('div', { className: 'grid' }, ...[['de', 'Deutsch (KI)'], ['en', 'Englisch (Wörterbuch)']].map(([k, n]) => {
    const b = el('button', { textContent: n, onclick: () => { save('meaning', k); mark(b); } });
    b.toggleAttribute('aria-current', (k === 'en') === before);
    return b;
  }));
  sheet.append(el('h3', { textContent: 'Wortbedeutungen' }), choice);
  // Erst beim Schließen neu zeichnen, sonst ginge das Menü sofort zu
  sheet.onclose = () => { sheet.onclose = null; if (en() !== before) render(); };
};
const chooseChapter = b => open(b.name_de, Array.from({ length: b.chapters }, (_, i) => el('button', { textContent: i + 1, onclick: () => go(`${b.code}/${i + 1}`) })), b === where().book ? where().ch - 1 : -1);
// Buchwahl, danach Kapitelwahl. stopPropagation: der Knopf wird dabei ersetzt
$('#title').onclick = () => {
  const buttons = books.map(b => el('button', { textContent: b.name_de, onclick: e => { e.stopPropagation(); chooseChapter(b); } }));
  open('Buch wählen', buttons, books.indexOf(where().book));
  sheet.querySelector('.grid').replaceChildren(...grouped(buttons));
  (buttons[books.indexOf(where().book)] ?? sheet).focus();
};
for (const a of document.querySelectorAll('nav button')) a.onclick = () => {
  const t = a.dataset.tab, { book, ch } = where(), last = load('last');
  // Lesen: zuletzt gelesenes Kapitel. Studieren: zuletzt studierter Vers, sonst Vers 1 des Kapitels
  const chapter = isBook() ? `${book.code}/${ch}` : last?.url.split('/').slice(0, 2).join('/') ?? 'joh/1';
  go(t === 'lesen' ? chapter : t === 'studieren' ? load('study') ?? `${chapter}/1` : t);
};
$('#back').onclick = () => { if (!isBook()) return history.length > 1 ? history.back() : go('./'); const { book, ch, v } = where(); go(`${book.code}/${v ? ch : Math.max(1, ch - 1)}`); };
addEventListener('popstate', render);
addEventListener('keydown', e => {
  if (e.key === 'Escape') sheet.close();
  const d = { ArrowLeft: -1, ArrowRight: 1 }[e.key];
  if (!d || e.target.closest('input') || e.altKey || e.ctrlKey || e.metaKey) return;
  sheet.open ? stepWord?.(d) : turnChapter(d);
});
// Panel/Menü schließen: nach unten ziehen, wenn es ganz oben steht (sonst wird gescrollt)
sheet.addEventListener('touchstart', e => { start = e.touches.length === 1 && sheet.scrollTop <= 0 ? e.touches[0] : null; pull = 0; }, { passive: true });
sheet.addEventListener('touchmove', e => {
  if (!start) return;
  const dx = e.touches[0].clientX - start.clientX, dy = e.touches[0].clientY - start.clientY;
  if (dy <= 0 || Math.abs(dx) > dy) return;
  e.preventDefault();
  pull = dy;
  sheet.style.transform = `translateY(${dy}px)`;
}, { passive: false });
const release = () => { if (pull > 70) sheet.close(); sheet.style.transform = ''; start = null; pull = 0; };
sheet.addEventListener('touchend', release);
sheet.addEventListener('touchcancel', release);
sheet.addEventListener('close', () => { if (!sheet.open) for (const t of document.querySelectorAll('.tile')) t.setAttribute('aria-pressed', 'false'); });

// Tippen/Klicken außerhalb schließt das Fenster. Wortkacheln wechseln direkt das Wort.
document.addEventListener('click', e => {
  if (!sheet.open || sheet.contains(e.target) || e.target.closest('.tile')) return;
  e.preventDefault();
  e.stopPropagation();
  sheet.close();
}, true);
main.onclick = () => {}; // damit iOS auch auf leeren Flächen "click" meldet

// Kapitel wechseln: im Lesetext wischen oder Pfeiltasten
const turnChapter = d => { const { book, ch, v } = where(); if (isBook() && !v && !sheet.open && ch + d >= 1 && ch + d <= book.chapters) go(`${book.code}/${ch + d}`); };
let swipe = null;
main.addEventListener('touchstart', e => {
  const t = e.touches[0];
  // Der Bildschirmrand bleibt frei für die Zurück-Geste des Browsers
  swipe = e.touches.length === 1 && !sheet.open && t.clientX > 30 && t.clientX < innerWidth - 30 ? t : null;
}, { passive: true });
main.addEventListener('touchend', e => {
  if (!swipe) return;
  const dx = e.changedTouches[0].clientX - swipe.clientX, dy = e.changedTouches[0].clientY - swipe.clientY;
  if (Math.abs(dx) > 70 && Math.abs(dx) > 2 * Math.abs(dy)) turnChapter(dx < 0 ? 1 : -1);
  swipe = null;
}, { passive: true });
barColor();
api({ r: 'books' }).then(b => { books = b; render(); }).catch(e => main.replaceChildren(el('p', { textContent: 'Konnte nicht laden: ' + e.message })));

// ---- Weitere Funktionen (Plan 7.6) ----
const button = (textContent, onclick) => el('button', { textContent, onclick });
const marks = () => load('marks', {});
function paint(node, url) { const m = marks()[url]; node.dataset.mark = m?.color || ''; node.classList.toggle('noted', !!m?.note); }
function editMark(url, name, done) {
  const m = { color: '', note: '', ...marks()[url] };
  const store = () => { const all = marks(); if (m.color || m.note) all[url] = { ...m, name }; else delete all[url]; save('marks', all); done?.(); };
  const colors = [['', 'Ohne'], ['y', 'Gelb'], ['g', 'Grün'], ['b', 'Blau'], ['r', 'Rosa']].map(([k, n]) => el('button', { textContent: n, onclick: e => { m.color = k; mark(e.target); store(); } }));
  open(name, colors, ['', 'y', 'g', 'b', 'r'].indexOf(m.color));
  colors.forEach(c => c.addEventListener('click', e => e.stopPropagation()));
  sheet.append(el('textarea', { value: m.note, placeholder: 'Notiz', ariaLabel: 'Notiz', rows: 4, oninput: e => { m.note = e.target.value; store(); } }));
}
// Lange drücken (oder Rechtsklick) öffnet Farben und Notiz
function marked(node, url, name) {
  paint(node, url);
  let timer, long = false;
  const edit = () => { long = true; editMark(url, name, () => paint(node, url)); };
  const stop = () => clearTimeout(timer);
  node.addEventListener('pointerdown', () => { long = false; timer = setTimeout(edit, 500); });
  for (const t of ['pointerup', 'pointercancel', 'pointerleave']) node.addEventListener(t, stop);
  node.oncontextmenu = e => { e.preventDefault(); stop(); if (!long) edit(); };
  const click = node.onclick;
  node.onclick = e => { if (long) { e.stopPropagation(); long = false; } else click(e); };
}
async function share(title, url, file) {
  const data = { title, url: new URL(url, document.baseURI).href };
  try {
    if (file && navigator.canShare?.({ files: [file] })) await navigator.share({ ...data, files: [file] });
    else if (file) el('a', { href: URL.createObjectURL(file), download: file.name }).click();
    else if (navigator.share) await navigator.share(data);
    else { await navigator.clipboard.writeText(data.url); alert('Link kopiert'); }
  } catch {}
}
function card(strong, word, translit, meaning) {
  const c = el('canvas', { width: 1080, height: 1080 }), x = c.getContext('2d');
  x.fillStyle = '#F2F2F7'; x.fillRect(0, 0, 1080, 1080);
  x.fillStyle = '#1D1D1F'; x.textAlign = 'center';
  for (const [t, size, y] of [[word, 150, 430], [translit, 54, 540], [meaning, 70, 680], [`Grundbedeutung · Strong ${strong} · STEPBible.org, CC BY 4.0`, 28, 1000]]) { x.font = `${size}px Georgia, serif`; x.fillText(t, 540, y, 1000); }
  c.toBlob(b => share(word, `wort/${strong}`, new File([b], `${strong}.png`, { type: 'image/png' })));
}
function wordTools(strong, word, translit, meaning) {
  const tool = (label, sign, onclick) => el('button', { className: 'icon tool', ariaLabel: label, title: label, innerHTML: icon(sign), onclick });
  const box = el('div', { className: 'toolrow' },
    tool('Link teilen', 'M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1', () => share(word, `wort/${strong}`)),
    tool('Als Bild', 'M4 5h16v14H4zM4 16l5-5 4 4 2-2 5 5M15 9h.01', () => card(strong, word, translit, meaning)));
  if (meaning && !en()) box.append(tool('Fehler melden', 'M5 21V4h13l-2 4 2 4H5', () => report('wort', strong, box)));
  const voice = window.speechSynthesis?.getVoices().find(v => v.lang.startsWith(lang(strong)));
  if (voice) box.prepend(tool('Anhören (ungefähr)', 'M4 9h4l5-4v14l-5-4H4zM17 9a4 4 0 0 1 0 6M19.5 6.5a8 8 0 0 1 0 11', () => { speechSynthesis.cancel(); speechSynthesis.speak(Object.assign(new SpeechSynthesisUtterance(word), { voice, lang: voice.lang, rate: .8 })); }));
  return box;
}
window.speechSynthesis?.getVoices(); // Stimmen früh laden
// Eigenes Eingabefeld: prompt() und alert() zeigen manche Browser und installierte Web-Apps nicht an
function report(type, id, after) {
  const old = after.parentNode.querySelector('.report');
  if (old) return old.remove();
  const input = el('textarea', { rows: 3, maxLength: 1000, placeholder: 'Was stimmt nicht?', ariaLabel: 'Was stimmt nicht?' });
  const status = el('p', { className: 'muted' });
  status.setAttribute('role', 'status');
  const send = button('Meldung senden', async () => {
    const text = input.value.trim();
    if (!text) { status.textContent = 'Bitte schreib kurz, was nicht stimmt.'; return; }
    send.disabled = true;
    status.textContent = 'Wird gesendet …';
    try {
      const r = await fetch('api.php?r=report', { method: 'POST', body: new URLSearchParams({ type, id, text }) });
      if (!r.ok) throw new Error((await r.json().catch(() => ({}))).error || 'Senden nicht möglich.');
      input.remove(); send.remove();
      status.textContent = 'Danke, die Meldung ist gespeichert.';
    } catch (e) {
      send.disabled = false;
      status.textContent = e instanceof TypeError ? 'Keine Verbindung.' : e.message;
    }
  });
  after.after(el('div', { className: 'report' }, input, send, status));
  input.focus();
}
function verseTools(url, name) {
  const verse = $('.verse'), out = el('div');
  const [code, ch, v] = url.split('/');
  const other = el('select', { ariaLabel: 'Vergleichen mit', onchange: () => compare() }, ...Object.entries(TR).filter(([k]) => k !== tr()).map(([value, textContent]) => el('option', { value, textContent })));
  let diff = true;
  const keys = t => t.toLowerCase().replace(/[^\p{L}\s]/gu, '').split(/\s+/);
  const lit = (t, against) => { const has = new Set(keys(against)); return t.split(' ').flatMap(w => [diff && !has.has(keys(w)[0]) ? el('mark', { textContent: w }) : w, ' ']); };
  async function compare() {
    const base = verse.dataset.text ??= verse.textContent;
    try {
      const d = await api({ r: 'verse', book: code, ch, v, tr: other.value });
      if (cmp.getAttribute('aria-pressed') !== 'true') return;
      const t = d.text ?? 'Dieser Vers fehlt in der Übersetzung.';
      verse.replaceChildren(...lit(base, t));
      out.replaceChildren(other, el('p', { className: 'verse' }, ...lit(t, base)), button(diff ? 'Unterschiede ausblenden' : 'Unterschiede zeigen', () => { diff = !diff; compare(); }));
    } catch (e) { out.replaceChildren(el('p', { textContent: e.message })); }
  }
  const cmp = button('Vergleichen', () => {
    const on = cmp.getAttribute('aria-pressed') !== 'true';
    cmp.setAttribute('aria-pressed', on);
    if (on) return compare();
    out.replaceChildren();
    if (verse.dataset.text !== undefined) verse.textContent = verse.dataset.text;
  });
  cmp.setAttribute('aria-pressed', 'false');
  paint(verse, url);
  const tray = el('div', { className: 'tray' }, cmp, button('Markieren / Notiz', () => editMark(url, name, () => paint(verse, url))), button('Teilen', () => share(name, url)));
  const toggle = el('button', { className: 'icon quiet', ariaLabel: 'Werkzeuge', innerHTML: icon('M14.5 6.5a4 4 0 0 0-5.2 5.2L4 17a2.1 2.1 0 0 0 3 3l5.3-5.3a4 4 0 0 0 5.2-5.2L15 12l-3-3z'), onclick: () => toggle.setAttribute('aria-expanded', tray.classList.toggle('out')) });
  toggle.setAttribute('aria-expanded', 'false');
  verse.after(el('div', { className: 'viewbar' }, toggle, tray), out);
  // Querverweise stehen unter den Wortkarten
  $('#main > .grid').after(crossRefs(code, ch, v));
}
function crossRefs(book, ch, v) {
  const list = el('div');
  const box = el('details', {}, el('summary', { textContent: 'Querverweise' }), list);
  let loaded = false;
  box.ontoggle = async () => {
    if (!box.open || loaded) return;
    loaded = true;
    list.textContent = 'Wird geladen …';
    try {
      const d = await api({ r: 'refs', book, ch, v, tr: tr() });
      list.replaceChildren(...(d.length ? d.map(x => el('button', { className: 'xref', onclick: () => go(`${x.book}/${x.chapter}/${x.verse}`) }, el('b', { textContent: x.label }), el('span', { textContent: x.text }))) : [el('p', { textContent: 'Keine Querverweise zu diesem Vers.' })]),
        el('p', { className: 'muted', textContent: 'Querverweise: OpenBible.info, CC BY.' }));
    } catch (e) { loaded = false; list.textContent = e.message; }
  };
  return box;
}
function savedMarks() {
  const list = Object.entries(marks());
  const file = el('input', { type: 'file', accept: '.json', hidden: true, onchange: async e => {
    try {
      const d = JSON.parse(await e.target.files[0].text());
      // Nur bekannte Formen übernehmen; Vorhandenes bleibt, Gleiches wird ersetzt
      const ok = Object.entries(d.marks ?? {}).filter(([u, m]) => /^[0-9a-z]+\/\d+\/\d+$/.test(u) && typeof m?.note === 'string');
      save('marks', { ...marks(), ...Object.fromEntries(ok) });
      for (const k of ['verses', 'words']) save(k, [...new Map([...load(k, []), ...(d[k] ?? [])].filter(x => typeof x?.url === 'string').map(x => [x.url, x])).values()]);
      render();
    } catch { alert('Die Datei konnte nicht gelesen werden.'); }
  } });
  main.append(...(list.length ? [el('h3', { textContent: 'Markierungen und Notizen' })] : []),
    ...list.map(([url, m]) => el('p', {}, el('span', { className: 'dot' }), link({ url, name: m.name }), ' ', m.note)),
    el('div', { className: 'grid' }, button('Exportieren', () => el('a', { href: URL.createObjectURL(new Blob([JSON.stringify({ marks: marks(), verses: load('verses', []), words: load('words', []) })], { type: 'application/json' })), download: 'urtext-gemerkt.json' }).click()), button('Importieren', () => file.click())), file);
  main.querySelectorAll('.dot').forEach((d, i) => d.dataset.mark = list[i][1].color);
}
function offlineButton(book) {
  if (!('serviceWorker' in navigator)) return null;
  const b = button(`${book.name_de} offline speichern`, async () => {
    b.disabled = true;
    try {
      await navigator.serviceWorker.ready;
      for (let ch = 1; ch <= book.chapters; ch++) { b.textContent = `Speichere ${ch} von ${book.chapters}`; await api({ r: 'chapter', book: book.code, ch, tr: tr() }); }
      b.textContent = 'Zum Lesen gespeichert';
    } catch { b.textContent = 'Nicht gespeichert, nochmal versuchen'; b.disabled = false; }
  });
  return b;
}
navigator.serviceWorker?.register('sw.js').catch(() => {});
// Beim allerersten Besuch lädt die Seite, bevor der Service Worker aktiv ist: Geladenes nachträglich speichern
if (navigator.serviceWorker && !navigator.serviceWorker.controller) navigator.serviceWorker.ready.then(r => setTimeout(() =>
  r.active.postMessage(performance.getEntriesByType('resource').map(e => e.name)), 2000));
