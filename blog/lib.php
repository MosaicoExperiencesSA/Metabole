<?php
/*
 * Blog di metabole.eu — funzioni condivise da index.php e img.php.
 * Gli articoli si leggono DAL SERVER: il browser di chi legge non parla con SteadyPost,
 * quindi per il blog non serve consenso (istruzioni SteadyPost, punto 2).
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/* Per le prove: si può puntare un finto SteadyPost e una cartella di cache diversa. */
function sp_funzione(): string { return getenv('SP_FUNZIONE_PROVA') ?: SP_FUNZIONE; }
function sp_spazio(): string { return getenv('SP_SPAZIO_PROVA') !== false ? (string) getenv('SP_SPAZIO_PROVA') : SP_SPAZIO; }
function sp_cartella_cache(): string { return getenv('SP_CACHE_PROVA') ?: __DIR__ . '/cache'; }

function sp_log(string $msg): void { error_log('[blog steadypost] ' . $msg); }

/* Una chiamata alla funzione di SteadyPost. null = non ha risposto o ha risposto con un errore. */
function sp_chiama(array $dati, ?string &$errore = null): ?array
{
    $errore = null;
    if (sp_spazio() === '') { sp_log('SP_SPAZIO vuoto in blog/config.php'); return null; }
    $url = sp_funzione() . '?s=' . rawurlencode(sp_spazio());
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($dati, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Origin: ' . SP_DOMINIO,
            'Referer: ' . SP_DOMINIO . '/',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => SP_TIMEOUT_SECONDI,
        CURLOPT_TIMEOUT => SP_TIMEOUT_SECONDI,
    ]);
    $corpo = curl_exec($ch);
    $codice = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $errore = curl_error($ch);
    curl_close($ch);
    if ($corpo === false) { sp_log("azione {$dati['azione']}: nessuna risposta ($errore)"); return null; }
    $json = json_decode((string) $corpo, true);
    /* 404 è una risposta, non un guasto: l'articolo non c'è (o è stato ritirato). Si ricorda come tale. */
    if ($codice === 404) { return ['_assente' => true]; }
    if ($codice >= 400 || !is_array($json)) {
        $perche = is_array($json) && isset($json['errore']) ? $json['errore'] : substr((string) $corpo, 0, 200);
        if (is_array($json) && isset($json['errore']) && is_string($json['errore'])) { $errore = $json['errore']; }
        sp_log("azione {$dati['azione']}: HTTP $codice — $perche");
        return null;
    }
    return $json;
}

/*
 * Cache su file. Se SteadyPost non risponde si usa l'ultima copia buona (fino a un giorno):
 * meglio un elenco di dieci minuti fa che una pagina vuota. Senza copia, null.
 */
function sp_in_cache(string $chiave, callable $leggi): ?array
{
    $dir = sp_cartella_cache();
    if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
    $file = $dir . '/' . sha1($chiave) . '.json';
    $eta = is_file($file) ? time() - (int) filemtime($file) : PHP_INT_MAX;
    if ($eta < SP_CACHE_SECONDI) {
        $dati = json_decode((string) file_get_contents($file), true);
        if (is_array($dati)) { return $dati; }
    }
    /* Dopo un tentativo andato male non si richiama SteadyPost per 2 minuti: nessun visitatore aspetta 5 secondi a vuoto. */
    $attesa = $file . '.attesa';
    $inPausa = is_file($attesa) && time() - (int) filemtime($attesa) < 120;
    $nuovi = $inPausa ? null : $leggi();
    if ($nuovi !== null) {
        @file_put_contents($file . '.tmp', json_encode($nuovi, JSON_UNESCAPED_UNICODE));
        @rename($file . '.tmp', $file);
        @unlink($attesa);
        return $nuovi;
    }
    if (!$inPausa) { @touch($attesa); }
    if ($eta < 86400) {
        $vecchi = json_decode((string) file_get_contents($file), true);
        if (is_array($vecchi)) { sp_log("uso la copia in cache di $eta secondi fa per «$chiave»"); return $vecchi; }
    }
    return null;
}

/* Il primo campo presente fra quelli elencati: SteadyPost manda i nomi in inglese, la sua tabella li ha in italiano. */
function sp_campo(array $a, array $nomi)
{
    foreach ($nomi as $n) {
        if (array_key_exists($n, $a) && $a[$n] !== null && $a[$n] !== '') { return $a[$n]; }
    }
    return null;
}

/* {name,url} oppure {nome,url} oppure una stringa. */
function sp_persona($v): ?array
{
    if (is_string($v) && $v !== '') { return ['nome' => $v, 'url' => null]; }
    if (!is_array($v)) { return null; }
    $nome = sp_campo($v, ['name', 'nome']);
    return $nome === null ? null : ['nome' => (string) $nome, 'url' => sp_campo($v, ['url', 'link'])];
}

function sp_normalizza(array $a): array
{
    $tema = sp_campo($a, ['topic', 'argomento']);
    if (is_array($tema)) { $tema = sp_campo($tema, ['name', 'nome']); }
    return [
        'slug'      => (string) (sp_campo($a, ['slug']) ?? ''),
        'titolo'    => (string) (sp_campo($a, ['title', 'titolo']) ?? ''),
        'estratto'  => (string) (sp_campo($a, ['excerpt', 'estratto']) ?? ''),
        'testo'     => (string) (sp_campo($a, ['body', 'contenuto', 'content', 'testo']) ?? ''),
        'data'      => is_string($d = sp_campo($a, ['publishedAt', 'published_at', 'pubblicato_il', 'data_pubblicazione'])) ? $d : null,
        'tema'      => is_string($tema) ? $tema : null,
        'copertina' => sp_campo($a, ['coverImageUrl', 'cover_image_url', 'copertina', 'immagine_copertina']),
        'credito'   => sp_persona(sp_campo($a, ['coverCredit', 'cover_credit', 'credito_copertina']) ?? null),
        'archivio'  => sp_persona(sp_campo($a, ['coverSource', 'cover_source', 'fonte_copertina']) ?? null),
        'seo_titolo'=> sp_campo($a, ['seoTitle', 'seo_title', 'seo_titolo']),
        'seo_desc'  => sp_campo($a, ['seoDescription', 'seo_description', 'seo_descrizione']),
        'canonical' => sp_campo($a, ['canonical']),
    ];
}

function sp_slug_valido(string $s): bool { return (bool) preg_match('/^[a-z0-9][a-z0-9-]{0,150}$/i', $s); }

/* L'elenco degli articoli pubblicati, già normalizzati e con uno slug buono. [] se non ce ne sono o se SteadyPost tace. */
function sp_articoli(int $limite = 50): array
{
    $r = sp_in_cache('articoli:' . SP_LINGUA . ":$limite", fn () => sp_chiama(['azione' => 'articoli', 'lingua' => SP_LINGUA, 'limite' => $limite]));
    $grezzi = is_array($r) ? ($r['articoli'] ?? (array_is_list($r) ? $r : [])) : [];
    $out = [];
    foreach ($grezzi as $g) {
        if (!is_array($g)) { continue; }
        $n = sp_normalizza($g);
        if (sp_slug_valido($n['slug']) && $n['titolo'] !== '') { $out[] = $n; }
    }
    return $out;
}

/* Un articolo. null se non esiste (o se SteadyPost tace e non c'è copia). */
function sp_articolo(string $slug): ?array
{
    $r = sp_in_cache('articolo:' . SP_LINGUA . ":$slug", function () use ($slug) {
        $r = sp_chiama(['azione' => 'articolo', 'slug' => $slug, 'lingua' => SP_LINGUA]);
        return $r ?? null;
    });
    if (!is_array($r) || isset($r['_assente'])) { return null; }
    $g = isset($r['articolo']) && is_array($r['articolo']) ? $r['articolo'] : $r;
    $n = sp_normalizza($g);
    if ($n['titolo'] === '' || ($n['slug'] !== '' && strcasecmp($n['slug'], $slug) !== 0)) { return null; }
    $n['slug'] = $slug;
    return $n;
}

/* ---------- testo ---------- */

function h(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function sp_url_sicuro(?string $u): ?string
{
    if ($u === null) { return null; }
    $u = trim($u);
    return preg_match('#^(https?://|/|\#|mailto:)#i', $u) ? $u : null;
}

/* Una copertina o un'immagine del testo: si serve dal nostro dominio se l'host è fra quelli ammessi. */
function sp_immagine(?string $u): ?string
{
    if ($u === null || !preg_match('#^https://#i', $u)) { return null; }
    $host = strtolower((string) parse_url($u, PHP_URL_HOST));
    if (!in_array($host, SP_HOST_IMMAGINI, true)) { return null; }
    sp_registra_immagine($u);
    return '/blog/img.php?u=' . rawurlencode($u);
}

/*
 * img.php serve solo le immagini che il blog ha messo in pagina: chi chiede altri indirizzi
 * (anche dello stesso host) riceve 403, così nessuno può riempire il disco del server di copie.
 */
function sp_file_registro(string $u): string { return sp_cartella_cache() . '/img-ammesse/' . sha1($u); }
function sp_registra_immagine(string $u): void
{
    $f = sp_file_registro($u);
    if (is_file($f)) { return; }
    if (!is_dir(dirname($f))) { @mkdir(dirname($f), 0755, true); }
    @touch($f);
}
function sp_immagine_ammessa(string $u): bool { return is_file(sp_file_registro($u)); }

/* Testo in linea del Markdown: già passato per h(), qui si aggiungono grassetto, corsivo, codice e link. */
function sp_md_in_linea(string $t): string
{
    /* Codice, immagini e link si mettono da parte: grassetto e corsivo non devono entrare negli indirizzi. */
    $parte = [];
    $metti = function (string $html) use (&$parte): string { $parte[] = $html; return "\x01" . (count($parte) - 1) . "\x01"; };
    $t = str_replace("\x01", '', $t);
    $t = preg_replace_callback('/`([^`]+)`/', fn ($m) => $metti('<code>' . $m[1] . '</code>'), $t);
    $t = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', function ($m) use ($metti) {
        $src = sp_immagine(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
        return $src ? $metti('<img src="' . h($src) . '" alt="' . $m[1] . '" loading="lazy">') : '';
    }, $t);
    $t = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) use ($metti) {
        $url = sp_url_sicuro(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
        return $url ? $metti('<a href="' . h($url) . '" rel="noopener">') . $m[1] . $metti('</a>') : $m[1];
    }, $t);
    $t = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $t);
    $t = preg_replace('/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?![*\w])/s', '<em>$1</em>', $t);
    $t = preg_replace('/(?<![\w])_(?!\s)(.+?)(?<!\s)_(?![\w])/s', '<em>$1</em>', $t);
    return preg_replace_callback("/\x01(\d+)\x01/", fn ($m) => $parte[(int) $m[1]] ?? '', $t);
}

/* Markdown semplice: titoli, elenchi, citazioni, paragrafi separati da righe vuote. Tutto passa da h() prima. */
function sp_markdown(string $md): string
{
    $md = str_replace(["\r\n", "\r"], "\n", $md);
    $blocchi = preg_split("/\n\s*\n/", trim($md));
    $out = [];
    foreach ($blocchi as $b) {
        $righe = explode("\n", $b);
        if (preg_match('/^(#{1,6})\s+(.*)$/', $righe[0], $m) && count($righe) === 1) {
            $liv = max(2, min(4, strlen($m[1])));
            $out[] = "<h$liv>" . sp_md_in_linea(h(trim($m[2], " #"))) . "</h$liv>";
        } elseif (preg_match('/^\s*[-*+]\s+/', $righe[0])) {
            $voci = array_map(fn ($r) => '<li>' . sp_md_in_linea(h(preg_replace('/^\s*[-*+]\s+/', '', $r))) . '</li>', array_filter($righe, fn ($r) => trim($r) !== ''));
            $out[] = '<ul>' . implode('', $voci) . '</ul>';
        } elseif (preg_match('/^\s*\d+[.)]\s+/', $righe[0])) {
            $voci = array_map(fn ($r) => '<li>' . sp_md_in_linea(h(preg_replace('/^\s*\d+[.)]\s+/', '', $r))) . '</li>', array_filter($righe, fn ($r) => trim($r) !== ''));
            $out[] = '<ol>' . implode('', $voci) . '</ol>';
        } elseif (preg_match('/^\s*>/', $righe[0])) {
            $out[] = '<blockquote><p>' . sp_md_in_linea(h(implode(' ', array_map(fn ($r) => preg_replace('/^\s*>\s?/', '', $r), $righe)))) . '</p></blockquote>';
        } else {
            $out[] = '<p>' . implode('<br>', array_map(fn ($r) => sp_md_in_linea(h($r)), $righe)) . '</p>';
        }
    }
    return implode("\n", $out);
}

/*
 * HTML che arriva da un altro sistema: si tolgono script, style, iframe, object, embed (e moduli),
 * gli attributi on…=, style, e i link javascript:/data:. Le immagini passano dal proxy o spariscono.
 */
function sp_pulisci_html(string $html): string
{
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="sp-radice">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    $vietati = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'frame', 'frameset', 'applet', 'svg', 'math', 'noscript', 'template'];
    $xp = new DOMXPath($doc);
    foreach ($vietati as $t) {
        foreach (iterator_to_array($doc->getElementsByTagName($t)) as $n) { $n->parentNode?->removeChild($n); }
    }
    foreach (iterator_to_array($xp->query('//*')) as $el) {
        /** @var DOMElement $el */
        foreach (iterator_to_array($el->attributes) as $att) {
            $nome = strtolower($att->name);
            $val = trim($att->value);
            if (str_starts_with($nome, 'on') || $nome === 'style' || $nome === 'srcset' || str_contains($nome, ':')) { $el->removeAttribute($att->name); continue; }
            if (in_array($nome, ['href', 'src', 'action', 'formaction', 'poster', 'background', 'cite'], true)) {
                $pulito = preg_replace('/[\x00-\x20]+/', '', html_entity_decode($val, ENT_QUOTES, 'UTF-8'));
                if (preg_match('/^(javascript|vbscript|data):/i', $pulito)) { $el->removeAttribute($att->name); }
            }
        }
        if (strtolower($el->tagName) === 'img') {
            $src = sp_immagine($el->getAttribute('src'));
            if ($src === null) { $el->parentNode?->removeChild($el); continue; }
            $el->setAttribute('src', $src);
            $el->setAttribute('loading', 'lazy');
        }
        if (strtolower($el->tagName) === 'a' && $el->hasAttribute('href')) { $el->setAttribute('rel', 'noopener'); }
    }
    $radice = $doc->getElementById('sp-radice');
    $out = '';
    foreach ($radice->childNodes as $c) { $out .= $doc->saveHTML($c); }
    return $out;
}

/* Il testo dell'articolo: HTML se ne ha l'aria, altrimenti Markdown. */
function sp_testo(string $t): string
{
    return preg_match('/<(p|h[1-6]|ul|ol|div|br|blockquote|figure|img|strong|em|a)\b/i', $t) ? sp_pulisci_html($t) : sp_markdown($t);
}

function sp_data_it(?string $iso): string
{
    if (!$iso) { return ''; }
    $ts = strtotime($iso);
    if ($ts === false) { return ''; }
    $mesi = ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
    $d = new DateTime('@' . $ts);
    $d->setTimezone(new DateTimeZone('Europe/Zurich'));
    return (int) $d->format('j') . ' ' . $mesi[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
}

function sp_riassunto(string $t, int $max = 160): string
{
    $t = trim(preg_replace('/\s+/', ' ', strip_tags(sp_testo($t))));
    return mb_strlen($t) > $max ? rtrim(mb_substr($t, 0, $max - 1)) . '…' : $t;
}
